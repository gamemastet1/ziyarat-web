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
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>درباره ما - <?php echo $settings_array['site_title'] ?? SITE_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
            background: linear-gradient(rgba(44, 95, 45, 0.9), rgba(44, 95, 45, 0.8)), url('https://images.unsplash.com/photo-1518548419970-58e3b4079ab2?ixlib=rb-4.0.3&auto=format&fit=crop&w=1470&q=80');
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
        
        .team-member {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .team-member img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }
        
        .feature-box {
            background-color: white;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            height: 100%;
            transition: transform 0.3s;
        }
        
        .feature-box:hover {
            transform: translateY(-10px);
        }
        
        .feature-icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 20px;
        }
        
        .timeline {
            position: relative;
            padding: 20px 0;
        }
        
        .timeline:before {
            content: '';
            position: absolute;
            right: 50%;
            top: 0;
            bottom: 0;
            width: 3px;
            background-color: var(--primary-color);
            transform: translateX(50%);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 40px;
        }
        
        .timeline-content {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            position: relative;
            width: 45%;
        }
        
        .timeline-item:nth-child(odd) .timeline-content {
            margin-right: 55%;
        }
        
        .timeline-item:nth-child(even) .timeline-content {
            margin-left: 55%;
        }
        
        .timeline-content:before {
            content: '';
            position: absolute;
            top: 20px;
            width: 20px;
            height: 20px;
            background-color: var(--primary-color);
            border-radius: 50%;
        }
        
        .timeline-item:nth-child(odd) .timeline-content:before {
            left: -10px;
            transform: translateX(-50%);
        }
        
        .timeline-item:nth-child(even) .timeline-content:before {
            right: -10px;
            transform: translateX(50%);
        }
        
        .footer {
            background-color: var(--primary-color);
            color: white;
            margin-top: 50px;
        }
        
        .contact-info {
            background-color: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .contact-info i {
            color: var(--primary-color);
            font-size: 1.2rem;
            margin-left: 10px;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #1e3f1f;
            border-color: #1e3f1f;
        }
        
        @media (max-width: 768px) {
            .timeline:before {
                right: 30px;
            }
            
            .timeline-content {
                width: calc(100% - 60px);
            }
            
            .timeline-item:nth-child(odd) .timeline-content,
            .timeline-item:nth-child(even) .timeline-content {
                margin-right: 30px;
                margin-left: 0;
            }
            
            .timeline-content:before {
                right: -10px !important;
                left: auto !important;
                transform: translateX(50%) !important;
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
                        <a class="nav-link active" href="about.php">درباره ما</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="trips.php">تورهای زیارتی</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">تماس با ما</a>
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
            <h1 class="display-4 mb-3">درباره دفتر زیارتی نور</h1>
            <p class="lead mb-0">با بیش از ۱۵ سال تجربه در برگزاری تورهای زیارتی</p>
        </div>
    </section>
    
    <!-- درباره ما -->
    <section class="py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4">
                    <h2 class="section-title">درباره ما</h2>
                    <div class="about-content">
                        <?php echo $settings_array['about_us'] ?? '
                        <p>دفتر زیارتی نور در سال ۱۳۸۵ با هدف ارائه خدمات مطلوب و با کیفیت به زائران اماکن مقدس تأسیس شد. از ابتدای فعالیت، ارائه خدمات ویژه و منحصر به فرد به زائران سرلوحه کار ما بوده است.</p>
                        <p>با بیش از ۱۵ سال تجربه در برگزاری تورهای زیارتی به مشهد مقدس، کربلا، نجف، سوریه و سایر اماکن متبرکه، مفتخریم که تاکنون میزبان هزاران زائر عزیز بوده‌ایم.</p>
                        <p>تیم ما متشکل از راهنمایان مجرب، کارشناسان امور زیارتی و پرسنل متعهد است که همگی با عشق و علاقه به خدمت‌گزاری زائران اهل بیت (ع) مشغول به کار هستند.</p>
                        '; ?>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> مجوز رسمی از سازمان گردشگری</li>
                                <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> بیمه مسافرتی برای همه زائران</li>
                                <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> راهنمایان مجرب و متعهد</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> هتل‌های مناسب و نزدیک به حرم</li>
                                <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> حمل و نقل مطمئن و راحت</li>
                                <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> پشتیبانی ۲۴ ساعته</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6 mb-4">
                    <img src="https://images.unsplash.com/photo-1548013146-72479768bada?ixlib=rb-4.0.3&auto=format&fit=crop&w=1470&q=80" 
                         class="img-fluid rounded shadow" alt="درباره دفتر زیارتی نور">
                </div>
            </div>
        </div>
    </section>
    
    <!-- ویژگی‌ها -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center">چرا ما را انتخاب کنید؟</h2>
            
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="fas fa-award"></i>
                        </div>
                        <h4>تجربه و تخصص</h4>
                        <p>با بیش از ۱۵ سال سابقه درخشان در برگزاری تورهای زیارتی، تجربه لازم برای ارائه بهترین خدمات را داریم.</p>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <h4>امنیت و آرامش</h4>
                        <p>سلامت و امنیت زائران اولویت اصلی ماست. کلیه تورهای ما تحت پوشش بیمه مسافرتی قرار دارند.</p>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h4>پشتیبانی ۲۴ ساعته</h4>
                        <p>تیم پشتیبانی ما در طول سفر در کنار شماست تا آرامش و راحتی شما را تضمین کند.</p>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="fas fa-hotel"></i>
                        </div>
                        <h4>اسکان مناسب</h4>
                        <p>هتل‌های مناسب و نزدیک به حرم با استانداردهای بین‌المللی برای اسکان زائران.</p>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <h4>غذای سالم</h4>
                        <p>تهیه غذای سالم و بهداشتی در رستوران‌های معتبر و مورد تأیید سازمان بهداشت.</p>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="fas fa-handshake"></i>
                        </div>
                        <h4>تضمین کیفیت</h4>
                        <p>تضمین کیفیت خدمات ارائه شده و بازگشت وجه در صورت عدم رضایت از خدمات.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- خط زمانی -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title text-center">تاریخچه ما</h2>
            
            <div class="timeline">
                <div class="timeline-item">
                    <div class="timeline-content">
                        <h5>تأسیس دفتر</h5>
                        <p class="text-muted">۱۳۸۵</p>
                        <p>تأسیس دفتر زیارتی نور با هدف ارائه خدمات متمایز به زائران اماکن مقدس</p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-content">
                        <h5>اولین تور خارجی</h5>
                        <p class="text-muted">۱۳۸۷</p>
                        <p>برگزاری اولین تور زیارتی به عراق (کربلا و نجف) با استقبال بی‌نظیر زائران</p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-content">
                        <h5>اخذ مجوز بین‌المللی</h5>
                        <p class="text-muted">۱۳۹۰</p>
                        <p>دریافت مجوز بین‌المللی از سازمان جهانی گردشگری و عضویت در IATA</p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-content">
                        <h5>توسعه خدمات</h5>
                        <p class="text-muted">۱۳۹۵</p>
                        <p>گسترش خدمات به سایر کشورها از جمله سوریه، عربستان و ترکیه</p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-content">
                        <h5>سیستم آنلاین</h5>
                        <p class="text-muted">۱۴۰۰</p>
                        <p>راه‌اندازی سیستم رزرواسیون آنلاین و پنل مدیریت پیشرفته</p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-content">
                        <h5>۲۵۰۰+ زائر</h5>
                        <p class="text-muted">۱۴۰۲</p>
                        <p>اعزام بیش از ۲۵۰۰ زائر به اماکن مقدس با رضایت‌مندی ۹۸٪</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- تیم ما -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center">تیم ما</h2>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="team-member">
                        <img src="https://randomuser.me/api/portraits/men/32.jpg" alt="مدیر عامل">
                        <h5>محمد رضایی</h5>
                        <p class="text-muted">مدیر عامل</p>
                        <p>با ۲۰ سال سابقه در صنعت گردشگری و زیارت</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="team-member">
                        <img src="https://randomuser.me/api/portraits/women/44.jpg" alt="مدیر فنی">
                        <h5>فاطمه محمدی</h5>
                        <p class="text-muted">مدیر فنی</p>
                        <p>کارشناس ارشد مدیریت جهانگردی و زیارت</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="team-member">
                        <img src="https://randomuser.me/api/portraits/men/65.jpg" alt="مسئول روابط عمومی">
                        <h5>حسین کریمی</h5>
                        <p class="text-muted">مسئول روابط عمومی</p>
                        <p>با ۱۵ سال تجربه در مدیریت تورهای زیارتی</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- آمار -->
    <section class="py-5">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3 col-sm-6 mb-4">
                    <div class="display-4 text-primary fw-bold">۱۵+</div>
                    <div class="text-muted">سال تجربه</div>
                </div>
                <div class="col-md-3 col-sm-6 mb-4">
                    <div class="display-4 text-primary fw-bold">۲۵۰۰+</div>
                    <div class="text-muted">زائر اعزامی</div>
                </div>
                <div class="col-md-3 col-sm-6 mb-4">
                    <div class="display-4 text-primary fw-bold">۱۲۰+</div>
                    <div class="text-muted">تور برگزار شده</div>
                </div>
                <div class="col-md-3 col-sm-6 mb-4">
                    <div class="display-4 text-primary fw-bold">۹۸%</div>
                    <div class="text-muted">رضایت زائران</div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- تماس با ما -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <h2 class="section-title">تماس با ما</h2>
                    <div class="contact-info">
                        <div class="mb-3">
                            <i class="fas fa-map-marker-alt"></i>
                            <strong>آدرس:</strong>
                            <p class="mt-1"><?php echo $settings_array['contact_address'] ?? 'تهران، خیابان ولیعصر، پلاک ۱۲۳'; ?></p>
                        </div>
                        <div class="mb-3">
                            <i class="fas fa-phone"></i>
                            <strong>تلفن:</strong>
                            <p class="mt-1"><?php echo $settings_array['contact_phone'] ?? '۰۲۱-۱۲۳۴۵۶۷۸'; ?></p>
                        </div>
                        <div class="mb-3">
                            <i class="fas fa-envelope"></i>
                            <strong>ایمیل:</strong>
                            <p class="mt-1"><?php echo $settings_array['contact_email'] ?? 'info@ziyarat-noor.ir'; ?></p>
                        </div>
                        <div class="mb-3">
                            <i class="fas fa-clock"></i>
                            <strong>ساعات کاری:</strong>
                            <p class="mt-1">شنبه تا چهارشنبه: ۸:۰۰ تا ۱۷:۰۰<br>پنجشنبه: ۸:۰۰ تا ۱۳:۰۰</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6 mb-4">
                    <h2 class="section-title">پیام به ما</h2>
                    <form id="contactForm">
                        <div class="mb-3">
                            <label for="contactName" class="form-label">نام کامل</label>
                            <input type="text" class="form-control" id="contactName" required>
                        </div>
                        <div class="mb-3">
                            <label for="contactEmail" class="form-label">ایمیل</label>
                            <input type="email" class="form-control" id="contactEmail" required>
                        </div>
                        <div class="mb-3">
                            <label for="contactPhone" class="form-label">شماره تماس</label>
                            <input type="tel" class="form-control" id="contactPhone" required>
                        </div>
                        <div class="mb-3">
                            <label for="contactSubject" class="form-label">موضوع</label>
                            <input type="text" class="form-control" id="contactSubject" required>
                        </div>
                        <div class="mb-3">
                            <label for="contactMessage" class="form-label">پیام</label>
                            <textarea class="form-control" id="contactMessage" rows="4" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-paper-plane me-2"></i> ارسال پیام
                        </button>
                    </form>
                </div>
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
                    
                    <?php if (!empty($settings_array['facebook_url']) || !empty($settings_array['instagram_url']) || !empty($settings_array['telegram_url'])): ?>
                        <div class="social-links mt-3">
                            <?php if (!empty($settings_array['facebook_url'])): ?>
                                <a href="<?php echo $settings_array['facebook_url']; ?>" class="text-light me-3">
                                    <i class="fab fa-facebook fa-lg"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($settings_array['instagram_url'])): ?>
                                <a href="<?php echo $settings_array['instagram_url']; ?>" class="text-light me-3">
                                    <i class="fab fa-instagram fa-lg"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($settings_array['telegram_url'])): ?>
                                <a href="<?php echo $settings_array['telegram_url']; ?>" class="text-light">
                                    <i class="fab fa-telegram fa-lg"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-4 mb-4">
                    <h4 class="mb-4">لینک‌های مفید</h4>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php" class="text-light text-decoration-none">صفحه اصلی</a></li>
                        <li class="mb-2"><a href="about.php" class="text-light text-decoration-none">درباره ما</a></li>
                        <li class="mb-2"><a href="trips.php" class="text-light text-decoration-none">تورهای زیارتی</a></li>
                        <li class="mb-2"><a href="contact.php" class="text-light text-decoration-none">تماس با ما</a></li>
                        <li><a href="terms.php" class="text-light text-decoration-none">قوانین و مقررات</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 mb-4">
                    <h4 class="mb-4">تورهای ویژه</h4>
                    <?php if (!empty($active_trips)): ?>
                        <ul class="list-unstyled">
                            <?php 
                            $counter = 0;
                            foreach($active_trips as $trip): 
                                if ($counter >= 3) break;
                            ?>
                                <li class="mb-2">
                                    <a href="trips.php#trip-<?php echo $trip['id']; ?>" class="text-light text-decoration-none">
                                        <i class="fas fa-plane me-2"></i> <?php echo $trip['title']; ?>
                                    </a>
                                </li>
                            <?php 
                                $counter++;
                            endforeach; 
                            ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-light">هیچ تور فعالی در حال حاضر موجود نیست.</p>
                    <?php endif; ?>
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
    
    <script>
        // مدیریت فرم تماس
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // در اینجا می‌توان داده‌ها را به سرور ارسال کرد
            const formData = {
                name: document.getElementById('contactName').value,
                email: document.getElementById('contactEmail').value,
                phone: document.getElementById('contactPhone').value,
                subject: document.getElementById('contactSubject').value,
                message: document.getElementById('contactMessage').value
            };
            
            // نمایش پیام موفقیت
            alert('پیام شما با موفقیت ارسال شد. در اسرع وقت با شما تماس خواهیم گرفت.');
            
            // بازنشانی فرم
            document.getElementById('contactForm').reset();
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