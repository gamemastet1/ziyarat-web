// frontend.js - توابع بخش کاربری

document.addEventListener('DOMContentLoaded', function() {
    initFrontend();
});

function initFrontend() {
    // مدیریت فرم رزرواسیون
    initReservationForm();
    
    // مدیریت گالری تصاویر
    initGallery();
    
    // مدیریت اسلایدرها
    initSliders();
    
    // مدیریت نقشه
    initMap();
    
    // مدیریت FAQ
    initFAQ();
    
    // مدیریت منوی موبایل
    initMobileMenu();
}

function initReservationForm() {
    const form = document.getElementById('reservationForm');
    if (form) {
        form.addEventListener('submit', handleReservationSubmit);
        initFormValidation(form);
    }
}

function handleReservationSubmit(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData.entries());
    
    // اعتبارسنجی
    if (!validateReservationForm(data)) {
        return;
    }
    
    // ارسال درخواست
    submitReservation(data)
        .then(response => {
            showNotification('درخواست رزرو با موفقیت ثبت شد.', 'success');
            e.target.reset();
        })
        .catch(error => {
            showNotification('خطا در ثبت رزرو. لطفاً مجدداً تلاش کنید.', 'error');
        });
}

function validateReservationForm(data) {
    // اعتبارسنجی‌های مختلف
    return true;
}

async function submitReservation(data) {
    // ارسال به سرور
    const response = await fetch('/api/reservation', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    return response.json();
}