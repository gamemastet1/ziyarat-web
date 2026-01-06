// admin.js - توابع پنل مدیریت

class AdminPanel {
    constructor() {
        this.init();
    }
    
    init() {
        this.initSidebar();
        this.initDataTables();
        this.initForms();
        this.initModals();
        this.initFilters();
        this.initCharts();
        this.initNotifications();
    }
    
    // مدیریت سایدبار
    initSidebar() {
        const sidebar = document.querySelector('.admin-sidebar');
        const sidebarToggle = document.querySelector('.sidebar-toggle');
        
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', () => {
                sidebar.classList.toggle('active');
            });
        }
        
        // بستن سایدبار هنگام کلیک بیرون
        document.addEventListener('click', (e) => {
            if (!sidebar.contains(e.target) && 
                !sidebarToggle.contains(e.target) && 
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });
    }
    
    // مدیریت جدول‌های داده
    initDataTables() {
        const tables = document.querySelectorAll('.data-table');
        
        tables.forEach(table => {
            if (typeof $.fn.DataTable !== 'undefined') {
                $(table).DataTable({
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fa.json'
                    },
                    responsive: true,
                    order: [[0, 'desc']],
                    pageLength: 25
                });
            } else {
                this.addTableFeatures(table);
            }
        });
    }
    
    addTableFeatures(table) {
        // افزودن ویژگی‌های پایه به جدول
        const thead = table.querySelector('thead');
        const tbody = table.querySelector('tbody');
        const rows = tbody.querySelectorAll('tr');
        
        // قابلیت مرتب‌سازی
        const headers = thead.querySelectorAll('th');
        headers.forEach((header, index) => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                this.sortTable(table, index);
            });
        });
        
        // جستجو
        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.className = 'form-control mb-3';
        searchInput.placeholder = 'جستجو...';
        searchInput.addEventListener('keyup', () => {
            this.filterTable(table, searchInput.value);
        });
        
        table.parentNode.insertBefore(searchInput, table);
    }
    
    sortTable(table, columnIndex) {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        
        rows.sort((a, b) => {
            const aText = a.cells[columnIndex].textContent.trim();
            const bText = b.cells[columnIndex].textContent.trim();
            
            if (!isNaN(aText) && !isNaN(bText)) {
                return parseFloat(aText) - parseFloat(bText);
            }
            
            return aText.localeCompare(bText, 'fa');
        });
        
        // حذف ردیف‌های موجود
        rows.forEach(row => tbody.removeChild(row));
        
        // افزودن ردیف‌های مرتب شده
        rows.forEach(row => tbody.appendChild(row));
    }
    
    filterTable(table, query) {
        const rows = table.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const queryLower = query.toLowerCase();
            
            if (text.includes(queryLower)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    // مدیریت فرم‌ها
    initForms() {
        const forms = document.querySelectorAll('.admin-form');
        
        forms.forEach(form => {
            form.addEventListener('submit', this.handleFormSubmit.bind(this));
            
            // اعتبارسنجی لحظه‌ای
            const inputs = form.querySelectorAll('[required]');
            inputs.forEach(input => {
                input.addEventListener('blur', () => this.validateInput(input));
                input.addEventListener('input', () => this.clearValidation(input));
            });
        });
    }
    
    validateInput(input) {
        const value = input.value.trim();
        const type = input.type;
        const name = input.name;
        
        if (!value && input.required) {
            this.showInputError(input, 'این فیلد اجباری است');
            return false;
        }
        
        // اعتبارسنجی‌های خاص
        if (name === 'email' && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                this.showInputError(input, 'فرمت ایمیل نامعتبر است');
                return false;
            }
        }
        
        if (name === 'phone' && value) {
            const phoneRegex = /^(\+98|0)?9\d{9}$/;
            if (!phoneRegex.test(value.replace(/\s/g, ''))) {
                this.showInputError(input, 'فرمت شماره تلفن نامعتبر است');
                return false;
            }
        }
        
        if (name === 'national_code' && value) {
            if (value.length !== 10 || !/^\d{10}$/.test(value)) {
                this.showInputError(input, 'کد ملی باید ۱۰ رقم باشد');
                return false;
            }
        }
        
        if (type === 'number' && input.min) {
            if (parseFloat(value) < parseFloat(input.min)) {
                this.showInputError(input, `مقدار باید حداقل ${input.min} باشد`);
                return false;
            }
        }
        
        if (type === 'number' && input.max) {
            if (parseFloat(value) > parseFloat(input.max)) {
                this.showInputError(input, `مقدار باید حداکثر ${input.max} باشد`);
                return false;
            }
        }
        
        this.clearValidation(input);
        return true;
    }
    
    showInputError(input, message) {
        input.classList.add('is-invalid');
        
        let errorDiv = input.nextElementSibling;
        if (!errorDiv || !errorDiv.classList.contains('invalid-feedback')) {
            errorDiv = document.createElement('div');
            errorDiv.className = 'invalid-feedback';
            input.parentNode.appendChild(errorDiv);
        }
        
        errorDiv.textContent = message;
    }
    
    clearValidation(input) {
        input.classList.remove('is-invalid');
        
        const errorDiv = input.nextElementSibling;
        if (errorDiv && errorDiv.classList.contains('invalid-feedback')) {
            errorDiv.remove();
        }
    }
    
    async handleFormSubmit(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const url = form.action || window.location.href;
        const method = form.method || 'POST';
        
        // اعتبارسنجی کلی
        let isValid = true;
        const inputs = form.querySelectorAll('[required]');
        inputs.forEach(input => {
            if (!this.validateInput(input)) {
                isValid = false;
            }
        });
        
        if (!isValid) {
            this.showNotification('لطفاً خطاهای فرم را برطرف کنید.', 'error');
            return;
        }
        
        // نمایش لودینگ
        this.showLoading();
        
        try {
            const response = await fetch(url, {
                method: method,
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showNotification(result.message, 'success');
                
                // اگر ریدایرکت مشخص شده
                if (result.redirect) {
                    setTimeout(() => {
                        window.location.href = result.redirect;
                    }, 1500);
                }
                
                // اگر فرم باید ریست شود
                if (result.reset_form) {
                    form.reset();
                }
                
                // اگر صفحه باید رفرش شود
                if (result.refresh) {
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                }
            } else {
                this.showNotification(result.message, 'error');
            }
        } catch (error) {
            this.showNotification('خطا در ارتباط با سرور', 'error');
            console.error('Form submission error:', error);
        } finally {
            this.hideLoading();
        }
    }
    
    // مدیریت مودال‌ها
    initModals() {
        // مودال حذف
        document.querySelectorAll('[data-confirm-delete]').forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                
                const url = button.href || button.dataset.url;
                const message = button.dataset.message || 'آیا مطمئن هستید؟';
                
                this.showConfirmModal(message, () => {
                    window.location.href = url;
                });
            });
        });
        
        // مودال نمایش
        document.querySelectorAll('[data-modal-view]').forEach(button => {
            button.addEventListener('click', async (e) => {
                e.preventDefault();
                
                const url = button.href || button.dataset.url;
                const title = button.dataset.title || 'جزئیات';
                
                try {
                    const response = await fetch(url);
                    const html = await response.text();
                    
                    this.showModal(title, html);
                } catch (error) {
                    this.showNotification('خطا در بارگذاری اطلاعات', 'error');
                }
            });
        });
    }
    
    showConfirmModal(message, onConfirm) {
        const modalHtml = `
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تأیید حذف</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>${message}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">لغو</button>
                    <button type="button" class="btn btn-danger" id="confirmDelete">حذف</button>
                </div>
            </div>
        `;
        
        this.showModal('تأیید', modalHtml);
        
        document.getElementById('confirmDelete').addEventListener('click', () => {
            if (typeof onConfirm === 'function') {
                onConfirm();
            }
            this.hideModal();
        });
    }
    
    showModal(title, content) {
        const modalId = 'customModal';
        let modal = document.getElementById(modalId);
        
        if (!modal) {
            modal = document.createElement('div');
            modal.id = modalId;
            modal.className = 'modal-overlay active';
            modal.innerHTML = `
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">${title}</h5>
                            <button type="button" class="btn-close" onclick="adminPanel.hideModal()"></button>
                        </div>
                        <div class="modal-body">
                            ${content}
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        } else {
            modal.querySelector('.modal-title').textContent = title;
            modal.querySelector('.modal-body').innerHTML = content;
            modal.classList.add('active');
        }
        
        // بستن با کلیک بیرون
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                this.hideModal();
            }
        });
        
        // بستن با ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.hideModal();
            }
        });
    }
    
    hideModal() {
        const modal = document.getElementById('customModal');
        if (modal) {
            modal.classList.remove('active');
        }
    }
    
    // مدیریت فیلترها
    initFilters() {
        document.querySelectorAll('.filter-form').forEach(form => {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.applyFilters(form);
            });
            
            form.addEventListener('reset', () => {
                setTimeout(() => {
                    this.applyFilters(form);
                }, 0);
            });
        });
    }
    
    applyFilters(form) {
        const formData = new FormData(form);
        const params = new URLSearchParams(formData);
        
        // حذف پارامترهای خالی
        params.forEach((value, key) => {
            if (!value) {
                params.delete(key);
            }
        });
        
        // آپدیت URL
        const newUrl = window.location.pathname + '?' + params.toString();
        window.history.pushState({}, '', newUrl);
        
        // اعمال فیلترها
        this.filterTableData(params);
    }
    
    filterTableData(params) {
        const table = document.querySelector('.data-table');
        if (!table) return;
        
        const rows = table.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            let shouldShow = true;
            
            params.forEach((value, key) => {
                const cell = row.querySelector(`[data-filter="${key}"]`);
                if (cell) {
                    const cellValue = cell.textContent.trim().toLowerCase();
                    const filterValue = value.toLowerCase();
                    
                    if (!cellValue.includes(filterValue)) {
                        shouldShow = false;
                    }
                }
            });
            
            row.style.display = shouldShow ? '' : 'none';
        });
    }
    
    // مدیریت نمودارها
    initCharts() {
        // این بخش توسط Chart.js در صفحات جداگانه مدیریت می‌شود
    }
    
    // مدیریت نوتیفیکیشن‌ها
    initNotifications() {
        // نمایش پیام‌های فلش از سرور
        const flashMessage = document.querySelector('[data-flash-message]');
        if (flashMessage) {
            const message = flashMessage.dataset.flashMessage;
            const type = flashMessage.dataset.flashType || 'info';
            this.showNotification(message, type);
        }
    }
    
    showNotification(message, type = 'info', duration = 5000) {
        const container = document.getElementById('notificationContainer') || this.createNotificationContainer();
        const notification = this.createNotificationElement(message, type);
        
        container.appendChild(notification);
        
        // حذف خودکار
        setTimeout(() => {
            notification.classList.add('fade-out');
            setTimeout(() => notification.remove(), 300);
        }, duration);
    }
    
    createNotificationContainer() {
        const container = document.createElement('div');
        container.id = 'notificationContainer';
        container.className = 'notification-container';
        document.body.appendChild(container);
        return container;
    }
    
    createNotificationElement(message, type) {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type} fade-in`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${this.getNotificationIcon(type)} me-2"></i>
                ${message}
            </div>
            <button class="notification-close" onclick="this.parentElement.remove()">
                &times;
            </button>
        `;
        return notification;
    }
    
    getNotificationIcon(type) {
        const icons = {
            'success': 'check-circle',
            'error': 'exclamation-circle',
            'warning': 'exclamation-triangle',
            'info': 'info-circle'
        };
        return icons[type] || 'info-circle';
    }
    
    // مدیریت لودینگ
    showLoading() {
        let overlay = document.getElementById('loadingOverlay');
        
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'loadingOverlay';
            overlay.className = 'loading-overlay';
            overlay.innerHTML = '<div class="loading-spinner"></div>';
            document.body.appendChild(overlay);
        }
        
        overlay.classList.add('active');
    }
    
    hideLoading() {
        const overlay = document.getElementById('loadingOverlay');
        if (overlay) {
            overlay.classList.remove('active');
        }
    }
    
    // تابع کمکی برای ارسال درخواست AJAX
    async ajaxRequest(url, data = {}, method = 'POST') {
        this.showLoading();
        
        try {
            const response = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(data)
            });
            
            return await response.json();
        } catch (error) {
            console.error('AJAX request error:', error);
            throw error;
        } finally {
            this.hideLoading();
        }
    }
    
    // تابع کمکی برای دانلود فایل
    downloadFile(url, filename) {
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
    
    // تابع کمکی برای کپی به کلیپ‌بورد
    copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            this.showNotification('متن کپی شد', 'success');
        }).catch(() => {
            // Fallback برای مرورگرهای قدیمی
            const textArea = document.createElement('textarea');
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            this.showNotification('متن کپی شد', 'success');
        });
    }
}

// راه‌اندازی پنل مدیریت
document.addEventListener('DOMContentLoaded', () => {
    window.adminPanel = new AdminPanel();
});