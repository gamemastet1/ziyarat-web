// main.js - توابع عمومی و اصلی

document.addEventListener('DOMContentLoaded', function() {
    // مقداردهی اولیه
    initApp();
});

function initApp() {
    // فعال‌سازی ابزارک‌ها
    initTooltips();
    initPopovers();
    
    // مدیریت فرم‌ها
    initForms();
    
    // مدیریت رویدادها
    initEvents();
    
    // مدیریت وضعیت آنلاین/آفلاین
    initOnlineStatus();
    
    // مدیریت تاریخ فارسی
    initPersianDate();
    
    // مدیریت اسکرول
    initScroll();
    
    // مدیریت تصاویر
    initImages();
}

// توابع کمکی
function formatNumber(number) {
    return new Intl.NumberFormat('fa-IR').format(number);
}

function toPersianDigits(number) {
    const persianDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    return number.toString().replace(/\d/g, digit => persianDigits[digit]);
}

function showNotification(message, type = 'info', duration = 5000) {
    const container = document.getElementById('notification-container') || createNotificationContainer();
    const notification = createNotificationElement(message, type);
    
    container.appendChild(notification);
    
    // حذف خودکار
    setTimeout(() => {
        notification.classList.add('fade-out');
        setTimeout(() => notification.remove(), 300);
    }, duration);
}

function createNotificationContainer() {
    const container = document.createElement('div');
    container.id = 'notification-container';
    container.className = 'notification-container';
    document.body.appendChild(container);
    return container;
}

function createNotificationElement(message, type) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type} fade-in`;
    notification.innerHTML = `
        <div class="notification-content">
            ${message}
        </div>
        <button class="notification-close" onclick="this.parentElement.remove()">
            &times;
        </button>
    `;
    return notification;
}