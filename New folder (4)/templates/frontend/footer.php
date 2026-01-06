<?php
// footer.php - فوتر بخش کاربری
?>
    </main>
    
    <footer class="main-footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <div class="footer-about">
                        <a href="<?php echo SITE_URL; ?>" class="footer-logo">
                            <i class="fas fa-kaaba"></i> <?php echo $settings['site_title'] ?? SITE_NAME; ?>
                        </a>
                        <p class="footer-about-text">
                            <?php echo excerpt($settings['site_description'] ?? 'دفتر زیارتی نور - خدمات زیارتی به اماکن مقدس', 150); ?>
                        </p>
                        
                        <div class="social-links">
                            <?php if (!empty($settings['facebook_url'])): ?>
                                <a href="<?php echo $settings['facebook_url']; ?>" target="_blank" class="social-link" 
                                   title="فیسبوک">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (!empty($settings['instagram_url'])): ?>
                                <a href="<?php echo $settings['instagram_url']; ?>" target="_blank" class="social-link" 
                                   title="اینستاگرام">
                                    <i class="fab fa-instagram"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (!empty($settings['telegram_url'])): ?>
                                <a href="<?php echo $settings['telegram_url']; ?>" target="_blank" class="social-link" 
                                   title="تلگرام">
                                    <i class="fab fa-telegram"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (!empty($settings['whatsapp_number'])): ?>
                                <a href="https://wa.me/<?php echo $settings['whatsapp_number']; ?>" target="_blank" 
                                   class="social-link" title="واتساپ">
                                    <i class="fab fa-whatsapp"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 mb-4">
                    <h5 class="footer-title">لینک‌های مفید</h5>
                    <ul class="footer-links">
                        <li><a href="<?php echo SITE_URL; ?>">صفحه اصلی</a></li>
                        <li><a href="<?php echo SITE_URL; ?>about.php">درباره ما</a></li>
                        <li><a href="<?php echo SITE_URL; ?>trips.php">تورهای زیارتی</a></li>
                        <li><a href="<?php echo SITE_URL; ?>contact.php">تماس با ما</a></li>
                        <li><a href="<?php echo SITE_URL; ?>terms.php">قوانین و مقررات</a></li>
                        <li><a href="<?php echo SITE_URL; ?>privacy.php">حریم خصوصی</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-4 mb-4">
                    <h5 class="footer-title">تماس با ما</h5>
                    <div class="footer-contact">
                        <p>
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo $settings['contact_address'] ?? 'تهران، خیابان ولیعصر'; ?></span>
                        </p>
                        <p>
                            <i class="fas fa-phone"></i>
                            <span><?php echo $settings['contact_phone'] ?? '۰۲۱-۱۲۳۴۵۶۷۸'; ?></span>
                        </p>
                        <p>
                            <i class="fas fa-envelope"></i>
                            <span><?php echo $settings['contact_email'] ?? 'info@ziyarat-noor.ir'; ?></span>
                        </p>
                        <p>
                            <i class="fas fa-clock"></i>
                            <span>شنبه تا چهارشنبه: ۸:۰۰ تا ۱۷:۰۰<br>پنجشنبه: ۸:۰۰ تا ۱۳:۰۰</span>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p class="copyright">
                    <?php echo $settings['copyright_text'] ?? 'کلیه حقوق این سایت محفوظ است © ' . date('Y'); ?>
                </p>
                <p class="design-credit">
                    طراحی و توسعه توسط <a href="<?php echo SITE_URL; ?>">دفتر زیارتی نور</a>
                </p>
            </div>
        </div>
    </footer>
    
    <!-- Back to Top Button -->
    <button id="backToTop" class="back-to-top">
        <i class="fas fa-chevron-up"></i>
    </button>
    
    <!-- JavaScript Files -->
    <script src="<?php echo STATIC_PATH; ?>js/main.js"></script>
    <script src="<?php echo STATIC_PATH; ?>js/frontend.js"></script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Additional JS for specific pages -->
    <?php if (isset($additional_js)): ?>
        <?php foreach ($additional_js as $js_file): ?>
            <script src="<?php echo STATIC_PATH . 'js/' . $js_file; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Google Analytics -->
    <?php if (!empty($settings['google_analytics'])): ?>
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo $settings['google_analytics']; ?>"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '<?php echo $settings['google_analytics']; ?>');
        </script>
    <?php endif; ?>
    
    <!-- Chat Widget -->
    <?php if (!empty($settings['chat_enabled'])): ?>
        <script>
            // کد چت ویجت
        </script>
    <?php endif; ?>
    
    <!-- Custom Scripts -->
    <script>
        // Back to Top
        const backToTop = document.getElementById('backToTop');
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                backToTop.style.display = 'block';
            } else {
                backToTop.style.display = 'none';
            }
        });
        
        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        
        // مدیریت کوکی
        if (!localStorage.getItem('cookies_accepted')) {
            showCookieConsent();
        }
        
        function showCookieConsent() {
            const consent = document.createElement('div');
            consent.className = 'cookie-consent';
            consent.innerHTML = `
                <div class="cookie-content">
                    <p>این سایت از کوکی‌ها برای بهبود تجربه کاربری استفاده می‌کند.</p>
                    <div class="cookie-buttons">
                        <button class="btn btn-sm btn-primary" onclick="acceptCookies()">قبول</button>
                        <button class="btn btn-sm btn-outline-secondary" onclick="declineCookies()">رد</button>
                    </div>
                </div>
            `;
            document.body.appendChild(consent);
        }
        
        function acceptCookies() {
            localStorage.setItem('cookies_accepted', 'true');
            document.querySelector('.cookie-consent').remove();
        }
        
        function declineCookies() {
            document.querySelector('.cookie-consent').remove();
        }
        
        // مدیریت پیام‌های فلش
        <?php if ($message = getMessage()): ?>
            showNotification('<?php echo addslashes($message['text']); ?>', '<?php echo $message['type']; ?>');
        <?php endif; ?>
    </script>
    
</body>
</html>