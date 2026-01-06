<?php
// index.php - صفحه اصلی سایت با ساختار جدید

require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

// مقداردهی اولیه دیتابیس
$db = new Database();

// دریافت تنظیمات
$settings = $db->getAll('settings');
$settings_array = [];
foreach ($settings as $setting) {
    $settings_array[$setting['key']] = $setting['value'];
}

// دریافت تورهای فعال ویژه
$featured_trips = $db->getAll('trips', ['status' => 'active', 'is_featured' => '1'], ['created_at' => 'DESC'], 3);

// اگر تور ویژه نداریم، آخرین تورهای فعال را نمایش می‌دهیم
if (empty($featured_trips)) {
    $featured_trips = $db->getLatest('trips', 3, ['status' => 'active']);
}

// دریافت آمار سایت
$stats = [
    'total_trips' => $db->count('trips', ['status' => 'active']),
    'happy_pilgrims' => $db->count('reservations', ['status' => 'confirmed']),
    'years_experience' => 15,
    'satisfaction_rate' => 98
];

// تنظیمات صفحه
$page_title = $settings_array['site_title'] ?? SITE_NAME;
$page_description = $settings_array['site_description'] ?? 'دفتر زیارتی نور - خدمات زیارتی به اماکن مقدس';
$page_keywords = $settings_array['site_keywords'] ?? 'زیارت, مشهد, کربلا, نجف, شام, تور زیارتی';

// بارگذاری هدر
require_once 'templates/frontend/header.php';
?>

<!-- هیرو سکشن -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="hero-content">
                    <h1 class="hero-title">سفر معنوی با تجربه‌ای به یاد ماندنی</h1>
                    <p class="hero-subtitle">با بیش از <?php echo $stats['years_experience']; ?> سال تجربه در برگزاری تورهای زیارتی به اماکن مقدس</p>
                    
                    <div class="hero-features">
                        <div class="feature-item">
                            <i class="fas fa-shield-alt"></i>
                            <span>ضمانت کیفیت خدمات</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-headset"></i>
                            <span>پشتیبانی ۲۴ ساعته</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-award"></i>
                            <span>مجوز رسمی گردشگری</span>
                        </div>
                    </div>
                    
                    <div class="hero-buttons mt-4">
                        <a href="#featured-trips" class="btn btn-primary btn-lg">
                            <i class="fas fa-plane me-2"></i> مشاهده تورها
                        </a>
                        <a href="#reservation" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-calendar-check me-2"></i> رزرو آنلاین
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="hero-image">
                    <img src="<?php echo STATIC_PATH; ?>images/hero-image.png" alt="زیارت" class="img-fluid">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- آمار سایت -->
<section class="stats-section">
    <div class="container">
        <div class="row">
            <div class="col-md-3 col-sm-6 mb-4">
                <div class="stat-box text-center">
                    <div class="stat-icon">
                        <i class="fas fa-plane"></i>
                    </div>
                    <h3 class="stat-number"><?php echo persianNumber($stats['total_trips']); ?>+</h3>
                    <p class="stat-label">تور برگزار شده</p>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6 mb-4">
                <div class="stat-box text-center">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 class="stat-number"><?php echo persianNumber($stats['happy_pilgrims']); ?>+</h3>
                    <p class="stat-label">زائر راضی</p>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6 mb-4">
                <div class="stat-box text-center">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <h3 class="stat-number"><?php echo persianNumber($stats['years_experience']); ?>+</h3>
                    <p class="stat-label">سال تجربه</p>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6 mb-4">
                <div class="stat-box text-center">
                    <div class="stat-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3 class="stat-number"><?php echo persianNumber($stats['satisfaction_rate']); ?>%</h3>
                    <p class="stat-label">رضایت مشتریان</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- تورهای ویژه -->
<section id="featured-trips" class="featured-trips-section py-5">
    <div class="container">
        <div class="section-header text-center mb-5">
            <h2 class="section-title">تورهای ویژه</h2>
            <p class="section-subtitle">برگزیده‌ترین تورهای زیارتی با بهترین خدمات</p>
        </div>
        
        <div class="row">
            <?php if (!empty($featured_trips)): ?>
                <?php foreach ($featured_trips as $id => $trip): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="trip-card">
                            <div class="trip-card-image">
                                <img src="<?php echo $trip['image'] ?? STATIC_PATH . 'images/default-trip.jpg'; ?>" 
                                     alt="<?php echo $trip['title']; ?>">
                                <?php if ($trip['is_featured'] ?? false): ?>
                                    <span class="trip-badge">ویژه</span>
                                <?php endif; ?>
                            </div>
                            <div class="trip-card-body">
                                <h3 class="trip-title"><?php echo $trip['title']; ?></h3>
                                <p class="trip-description"><?php echo excerpt($trip['description'] ?? '', 100); ?></p>
                                
                                <div class="trip-details">
                                    <div class="trip-detail">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span>
                                            <?php 
                                            $destinations = [
                                                'mashhad' => 'مشهد مقدس',
                                                'karbala' => 'کربلا و نجف',
                                                'sham' => 'سوریه (شام)',
                                                'other' => 'سایر مقاصد'
                                            ];
                                            echo $destinations[$trip['destination']] ?? $trip['destination'];
                                            ?>
                                        </span>
                                    </div>
                                    <div class="trip-detail">
                                        <i class="fas fa-calendar-alt"></i>
                                        <span><?php echo jalaliDate('Y/m/d', strtotime($trip['date'])); ?></span>
                                    </div>
                                    <div class="trip-detail">
                                        <i class="fas fa-clock"></i>
                                        <span><?php echo $trip['duration']; ?> روز</span>
                                    </div>
                                </div>
                                
                                <div class="trip-price">
                                    <span class="price"><?php echo formatPrice($trip['price']); ?></span>
                                    <span class="price-note">به ازای هر نفر</span>
                                </div>
                            </div>
                            <div class="trip-card-footer">
                                <a href="trip-details.php?id=<?php echo $id; ?>" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-info-circle me-2"></i> جزئیات تور
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <div class="empty-state">
                        <i class="fas fa-plane-slash fa-3x text-muted mb-3"></i>
                        <h4>هیچ توری در حال حاضر موجود نیست</h4>
                        <p class="text-muted">به زودی تورهای جدید اعلام خواهد شد</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="trips.php" class="btn btn-primary btn-lg">
                <i class="fas fa-plane me-2"></i> مشاهده همه تورها
            </a>
        </div>
    </div>
</section>

<!-- چرا ما؟ -->
<section class="why-us-section py-5 bg-light">
    <div class="container">
        <div class="section-header text-center mb-5">
            <h2 class="section-title">چرا دفتر زیارتی نور؟</h2>
            <p class="section-subtitle">مزایای انتخاب ما برای سفر معنوی شما</p>
        </div>
        
        <div class="row">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="feature-box">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h4 class="feature-title">امنیت و آرامش</h4>
                    <p class="feature-description">
                        سلامت و امنیت زائران اولویت اصلی ماست. کلیه تورهای ما تحت پوشش بیمه مسافرتی قرار دارند.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="feature-box">
                    <div class="feature-icon">
                        <i class="fas fa-hotel"></i>
                    </div>
                    <h4 class="feature-title">اسکان مناسب</h4>
                    <p class="feature-description">
                        هتل‌های مناسب و نزدیک به حرم با استانداردهای بین‌المللی برای اسکان زائران.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="feature-box">
                    <div class="feature-icon">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <h4 class="feature-title">غذای سالم</h4>
                    <p class="feature-description">
                        تهیه غذای سالم و بهداشتی در رستوران‌های معتبر و مورد تأیید سازمان بهداشت.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="feature-box">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h4 class="feature-title">پشتیبانی ۲۴ ساعته</h4>
                    <p class="feature-description">
                        تیم پشتیبانی ما در طول سفر در کنار شماست تا آرامش و راحتی شما را تضمین کند.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- فرم رزرواسیون -->
<section id="reservation" class="reservation-section py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="section-header text-center mb-5">
                    <h2 class="section-title">رزرو آنلاین تور زیارتی</h2>
                    <p class="section-subtitle">فرم زیر را پر کنید تا همکاران ما در اسرع وقت با شما تماس بگیرند</p>
                </div>
                
                <div class="reservation-form">
                    <form id="quickReservationForm" method="POST" action="<?php echo SITE_URL; ?>api/reservation.php">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">نام کامل *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">شماره تماس *</label>
                                <input type="tel" class="form-control" id="phone" name="phone" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">ایمیل</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="trip_type" class="form-label">نوع تور *</label>
                                <select class="form-select" id="trip_type" name="trip_type" required>
                                    <option value="" selected disabled>انتخاب کنید</option>
                                    <option value="mashhad">مشهد مقدس</option>
                                    <option value="karbala">کربلا و نجف</option>
                                    <option value="sham">سوریه (شام)</option>
                                    <option value="other">سایر مقاصد</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="participants" class="form-label">تعداد نفرات *</label>
                                <select class="form-select" id="participants" name="participants" required>
                                    <option value="1">1 نفر</option>
                                    <option value="2">2 نفر</option>
                                    <option value="3">3 نفر</option>
                                    <option value="4">4 نفر</option>
                                    <option value="5">5 نفر یا بیشتر</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="travel_date" class="form-label">تاریخ سفر مورد نظر</label>
                                <input type="date" class="form-control" id="travel_date" name="travel_date">
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label for="notes" class="form-label">توضیحات اضافی</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3" 
                                          placeholder="درخواست‌های خاص یا توضیحات اضافی..."></textarea>
                            </div>
                            
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-paper-plane me-2"></i> ارسال درخواست رزرو
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- مقاصد محبوب -->
<section class="destinations-section py-5">
    <div class="container">
        <div class="section-header text-center mb-5">
            <h2 class="section-title">مقاصد محبوب زیارتی</h2>
            <p class="section-subtitle">بهترین تجربه زیارتی در مهم‌ترین اماکن مقدس</p>
        </div>
        
        <div class="row">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="destination-card">
                    <div class="destination-image">
                        <img src="<?php echo STATIC_PATH; ?>images/mashhad.jpg" alt="مشهد مقدس">
                    </div>
                    <div class="destination-content">
                        <h3 class="destination-title">مشهد مقدس</h3>
                        <p class="destination-description">
                            زیارت حرم مطهر امام رضا (ع) و بازدید از اماکن مقدس شهر مشهد
                        </p>
                        <a href="trips.php?destination=mashhad" class="destination-link">
                            مشاهده تورها <i class="fas fa-arrow-left"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="destination-card">
                    <div class="destination-image">
                        <img src="<?php echo STATIC_PATH; ?>images/karbala.jpg" alt="کربلا">
                    </div>
                    <div class="destination-content">
                        <h3 class="destination-title">کربلا و نجف</h3>
                        <p class="destination-description">
                            زیارت حرم امام حسین (ع) و حضرت عباس (ع) در کربلا و حرم امام علی (ع) در نجف
                        </p>
                        <a href="trips.php?destination=karbala" class="destination-link">
                            مشاهده تورها <i class="fas fa-arrow-left"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="destination-card">
                    <div class="destination-image">
                        <img src="<?php echo STATIC_PATH; ?>images/sham.jpg" alt="سوریه">
                    </div>
                    <div class="destination-content">
                        <h3 class="destination-title">سوریه (شام)</h3>
                        <p class="destination-description">
                            زیارت حرم حضرت زینب (س) و اماکن مقدس دیگر در دمشق
                        </p>
                        <a href="trips.php?destination=sham" class="destination-link">
                            مشاهده تورها <i class="fas fa-arrow-left"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="destination-card">
                    <div class="destination-image">
                        <img src="<?php echo STATIC_PATH; ?>images/other.jpg" alt="سایر مقاصد">
                    </div>
                    <div class="destination-content">
                        <h3 class="destination-title">سایر مقاصد</h3>
                        <p class="destination-description">
                            تورهای زیارتی به سایر اماکن مقدس در ایران و کشورهای همسایه
                        </p>
                        <a href="trips.php" class="destination-link">
                            مشاهده تورها <i class="fas fa-arrow-left"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- نظرات زائران -->
<section class="testimonials-section py-5 bg-light">
    <div class="container">
        <div class="section-header text-center mb-5">
            <h2 class="section-title">نظرات زائران</h2>
            <p class="section-subtitle">تجربه زیارتی همراه با دفتر زیارتی نور</p>
        </div>
        
        <div class="row">
            <div class="col-lg-4 mb-4">
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        <div class="quote-icon">
                            <i class="fas fa-quote-right"></i>
                        </div>
                        <p class="testimonial-text">
                            سفر زیارتی به مشهد با دفتر زیارتی نور یکی از بهترین تجربیات زندگی‌ام بود. خدمات عالی و پشتیبانی ۲۴ ساعته واقعاً قابل تقدیر است.
                        </p>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">
                            <img src="<?php echo STATIC_PATH; ?>images/avatar1.jpg" alt="احمد محمدی">
                        </div>
                        <div class="author-info">
                            <h5 class="author-name">احمد محمدی</h5>
                            <p class="author-trip">تور مشهد مقدس - فروردین ۱۴۰۲</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 mb-4">
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        <div class="quote-icon">
                            <i class="fas fa-quote-right"></i>
                        </div>
                        <p class="testimonial-text">
                            تور کربلا و نجف بسیار عالی و سازمان‌یافته بود. راهنمایان مجرب و متعهد واقعاً به زیارت معنویت خاصی بخشیدند.
                        </p>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">
                            <img src="<?php echo STATIC_PATH; ?>images/avatar2.jpg" alt="فاطمه کریمی">
                        </div>
                        <div class="author-info">
                            <h5 class="author-name">فاطمه کریمی</h5>
                            <p class="author-trip">تور کربلا و نجف - اسفند ۱۴۰۱</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 mb-4">
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        <div class="quote-icon">
                            <i class="fas fa-quote-right"></i>
                        </div>
                        <p class="testimonial-text">
                            از خدمات این دفتر بسیار راضی هستم. از مرحله ثبت نام تا پایان سفر، همه چیز به بهترین شکل ممکن انجام شد.
                        </p>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">
                            <img src="<?php echo STATIC_PATH; ?>images/avatar3.jpg" alt="مهدی رضایی">
                        </div>
                        <div class="author-info">
                            <h5 class="author-name">مهدی رضایی</h5>
                            <p class="author-trip">تور سوریه - بهمن ۱۴۰۱</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA آخر -->
<section class="cta-section py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h2 class="cta-title">آماده شروع سفر معنوی خود هستید؟</h2>
                <p class="cta-description">
                    همین حالا تور مورد نظر خود را انتخاب کنید یا با کارشناسان ما تماس بگیرید.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end text-center">
                <a href="tel:<?php echo $settings_array['contact_phone'] ?? '02112345678'; ?>" class="btn btn-light btn-lg me-3">
                    <i class="fas fa-phone me-2"></i> تماس با ما
                </a>
                <a href="#reservation" class="btn btn-outline-light btn-lg">
                    <i class="fas fa-calendar-check me-2"></i> رزرو آنلاین
                </a>
            </div>
        </div>
    </div>
</section>

<?php
// بارگذاری فوتر
require_once 'templates/frontend/footer.php';
?>

<script>
// مدیریت فرم رزرو سریع
document.getElementById('quickReservationForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const form = e.target;
    const formData = new FormData(form);
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;
    
    // تغییر وضعیت دکمه
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> در حال ارسال...';
    
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            // نمایش پیام موفقیت
            showNotification(result.message, 'success');
            
            // ریست فرم
            form.reset();
            
            // نمایش جزئیات رزرو
            if (result.reservation_id) {
                const reservationDetails = `
                    <div class="alert alert-success mt-3">
                        <h5><i class="fas fa-check-circle me-2"></i> درخواست شما ثبت شد</h5>
                        <p class="mb-2">شماره پیگیری: <strong>${result.reservation_id}</strong></p>
                        <p class="mb-0">همکاران ما در اسرع وقت با شما تماس خواهند گرفت.</p>
                    </div>
                `;
                
                const reservationResult = document.createElement('div');
                reservationResult.innerHTML = reservationDetails;
                form.parentNode.insertBefore(reservationResult, form.nextSibling);
                
                // حذف پیام بعد از 10 ثانیه
                setTimeout(() => {
                    reservationResult.remove();
                }, 10000);
            }
        } else {
            showNotification(result.message, 'error');
        }
    } catch (error) {
        showNotification('خطا در ارسال فرم. لطفاً مجدداً تلاش کنید.', 'error');
        console.error('Form submission error:', error);
    } finally {
        // بازگرداندن وضعیت دکمه
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
    }
});

// اعتبارسنجی شماره تلفن
document.getElementById('phone').addEventListener('blur', function() {
    const phone = this.value.replace(/\s/g, '');
    const phoneRegex = /^(\+98|0)?9\d{9}$/;
    
    if (phone && !phoneRegex.test(phone)) {
        this.classList.add('is-invalid');
        const errorDiv = this.nextElementSibling || document.createElement('div');
        errorDiv.className = 'invalid-feedback';
        errorDiv.textContent = 'فرمت شماره تلفن نامعتبر است (مثال: 09123456789)';
        this.parentNode.appendChild(errorDiv);
    } else {
        this.classList.remove('is-invalid');
        const errorDiv = this.nextElementSibling;
        if (errorDiv && errorDiv.classList.contains('invalid-feedback')) {
            errorDiv.remove();
        }
    }
});

// تاریخ امروز را به عنوان حداقل تاریخ سفر تنظیم کن
const today = new Date().toISOString().split('T')[0];
document.getElementById('travel_date').min = today;

// تابع نمایش نوتیفیکیشن
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = `
        top: 20px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 9999;
        min-width: 300px;
        max-width: 90%;
    `;
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 5000);
}

// شمارش معکوس برای تورها (نمونه)
function updateTripCountdowns() {
    const tripDates = document.querySelectorAll('[data-trip-date]');
    
    tripDates.forEach(element => {
        const tripDate = new Date(element.dataset.tripDate);
        const now = new Date();
        const diff = tripDate - now;
        
        if (diff > 0) {
            const days = Math.floor(diff / (1000 * 60 * 60 * 24));
            const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            
            if (days > 0) {
                element.textContent = `${days} روز و ${hours} ساعت باقیمانده`;
            } else {
                element.textContent = `${hours} ساعت باقیمانده`;
            }
        } else {
            element.textContent = 'تاریخ شروع شده';
        }
    });
}

// به‌روزرسانی هر دقیقه
setInterval(updateTripCountdowns, 60000);
updateTripCountdowns();

// اسکرول نرم
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        const href = this.getAttribute('href');
        if (href === '#') return;
        
        e.preventDefault();
        
        const targetElement = document.querySelector(href);
        if (targetElement) {
            const headerHeight = document.querySelector('.navbar').offsetHeight;
            const targetPosition = targetElement.offsetTop - headerHeight - 20;
            
            window.scrollTo({
                top: targetPosition,
                behavior: 'smooth'
            });
        }
    });
});

// لودینگ لذیذ
window.addEventListener('load', () => {
    document.body.classList.add('loaded');
});

// انیمیشن اسکرول
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('animate-in');
        }
    });
}, observerOptions);

document.querySelectorAll('.trip-card, .feature-box, .destination-card, .testimonial-card').forEach(el => {
    observer.observe(el);
});
</script>