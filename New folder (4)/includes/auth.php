<?php
// auth.php - سیستم احراز هویت و مدیریت سشن

class Auth {
    private $db;
    private $session_timeout = 3600; // 1 ساعت
    
    public function __construct($database) {
        $this->db = $database;
        $this->initSession();
    }
    
    /**
     * مقداردهی اولیه سشن
     */
    private function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // بررسی انقضای سشن
        $this->checkSessionTimeout();
        
        // جلوگیری از Session Fixation
        if (empty($_SESSION['initiated'])) {
            session_regenerate_id(true);
            $_SESSION['initiated'] = true;
            $_SESSION['created'] = time();
        }
        
        // تولید توکن CSRF
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }
    
    /**
     * بررسی انقضای سشن
     */
    private function checkSessionTimeout() {
        if (isset($_SESSION['last_activity']) && 
            (time() - $_SESSION['last_activity'] > $this->session_timeout)) {
            $this->logout();
            header('Location: ' . SITE_URL . 'login.php?timeout=1');
            exit;
        }
        
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * ورود کاربر
     */
    public function login($username, $password, $remember = false) {
        // پیدا کردن کاربر
        $users = $this->db->getAll('users', ['username' => $username]);
        
        if (empty($users)) {
            $this->logLoginAttempt($username, 'FAILED', 'User not found');
            return ['success' => false, 'message' => 'نام کاربری یا رمز عبور اشتباه است'];
        }
        
        $user = reset($users);
        $user_id = key($users);
        
        // بررسی وضعیت کاربر
        if ($user['status'] !== 'active') {
            $this->logLoginAttempt($username, 'FAILED', 'User inactive');
            return ['success' => false, 'message' => 'حساب کاربری غیرفعال است'];
        }
        
        // بررسی رمز عبور
        if (!password_verify($password, $user['password'])) {
            $this->logLoginAttempt($username, 'FAILED', 'Wrong password');
            return ['success' => false, 'message' => 'نام کاربری یا رمز عبور اشتباه است'];
        }
        
        // تنظیم سشن
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        
        // به‌روزرسانی آخرین ورود
        $this->db->save('users', [
            'last_login' => date('Y-m-d H:i:s'),
            'last_login_ip' => $_SERVER['REMOTE_ADDR'] ?? ''
        ], $user_id);
        
        // کوکی یادآوری
        if ($remember) {
            $this->setRememberMeCookie($user_id);
        }
        
        // لاگ ورود موفق
        $this->logLoginAttempt($username, 'SUCCESS');
        
        return ['success' => true, 'user' => $user];
    }
    
    /**
     * خروج کاربر
     */
    public function logout() {
        // حذف کوکی یادآوری
        $this->clearRememberMeCookie();
        
        // تخریب سشن
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    /**
     * بررسی لاگین بودن کاربر
     */
    public function isLoggedIn() {
        if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
            return true;
        }
        
        // بررسی کوکی یادآوری
        return $this->checkRememberMeCookie();
    }
    
    /**
     * بررسی سطح دسترسی
     */
    public function hasPermission($required_role) {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        $user_role = $_SESSION['user_role'] ?? 'guest';
        
        // سطوح دسترسی
        $roles_hierarchy = [
            'admin' => 4,
            'manager' => 3,
            'operator' => 2,
            'viewer' => 1,
            'guest' => 0
        ];
        
        $user_level = $roles_hierarchy[$user_role] ?? 0;
        $required_level = $roles_hierarchy[$required_role] ?? 0;
        
        return $user_level >= $required_level;
    }
    
    /**
     * دریافت اطلاعات کاربر فعلی
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $user_id = $_SESSION['user_id'] ?? null;
        if ($user_id) {
            return $this->db->get('users', $user_id);
        }
        
        return null;
    }
    
    /**
     * ثبت کوکی یادآوری
     */
    private function setRememberMeCookie($user_id) {
        $token = bin2hex(random_bytes(32));
        $selector = bin2hex(random_bytes(16));
        
        $hashed_token = hash('sha256', $token);
        $expires = time() + (30 * 24 * 60 * 60); // 30 روز
        
        // ذخیره در دیتابیس
        $this->db->save('remember_tokens', [
            'user_id' => $user_id,
            'selector' => $selector,
            'hashed_token' => $hashed_token,
            'expires' => date('Y-m-d H:i:s', $expires)
        ]);
        
        // تنظیم کوکی
        $cookie_value = $selector . ':' . $token;
        setcookie('remember_me', $cookie_value, $expires, '/', '', true, true);
    }
    
    /**
     * بررسی کوکی یادآوری
     */
    private function checkRememberMeCookie() {
        if (!isset($_COOKIE['remember_me'])) {
            return false;
        }
        
        $cookie_parts = explode(':', $_COOKIE['remember_me']);
        if (count($cookie_parts) !== 2) {
            $this->clearRememberMeCookie();
            return false;
        }
        
        list($selector, $token) = $cookie_parts;
        $hashed_token = hash('sha256', $token);
        
        // پیدا کردن توکن در دیتابیس
        $tokens = $this->db->getAll('remember_tokens', [
            'selector' => $selector,
            'hashed_token' => $hashed_token
        ]);
        
        if (empty($tokens)) {
            $this->clearRememberMeCookie();
            return false;
        }
        
        $remember_token = reset($tokens);
        $token_id = key($tokens);
        
        // بررسی تاریخ انقضا
        if (strtotime($remember_token['expires']) < time()) {
            $this->db->delete('remember_tokens', $token_id);
            $this->clearRememberMeCookie();
            return false;
        }
        
        // ورود کاربر
        $user = $this->db->get('users', $remember_token['user_id']);
        if ($user && $user['status'] === 'active') {
            $_SESSION['user_id'] = $remember_token['user_id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            
            // تمدید توکن
            $new_expires = time() + (30 * 24 * 60 * 60);
            $this->db->save('remember_tokens', [
                'expires' => date('Y-m-d H:i:s', $new_expires)
            ], $token_id);
            
            return true;
        }
        
        return false;
    }
    
    /**
     * حذف کوکی یادآوری
     */
    private function clearRememberMeCookie() {
        if (isset($_COOKIE['remember_me'])) {
            $cookie_parts = explode(':', $_COOKIE['remember_me']);
            if (count($cookie_parts) === 2) {
                list($selector, ) = $cookie_parts;
                // حذف توکن از دیتابیس
                $tokens = $this->db->getAll('remember_tokens', ['selector' => $selector]);
                foreach ($tokens as $id => $token) {
                    $this->db->delete('remember_tokens', $id);
                }
            }
            
            setcookie('remember_me', '', time() - 3600, '/', '', true, true);
        }
    }
    
    /**
     * ثبت لاگ ورود
     */
    private function logLoginAttempt($username, $status, $details = '') {
        $log_data = [
            'username' => $username,
            'status' => $status,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'details' => $details,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $logs = $this->db->getAll('login_logs');
        $log_id = count($logs) + 1;
        $logs[$log_id] = $log_data;
        
        // محدود کردن لاگ‌ها
        if (count($logs) > 1000) {
            $logs = array_slice($logs, -1000, null, true);
        }
        
        $this->db->saveToFile('login_logs', $logs);
    }
    
    /**
     * تغییر رمز عبور
     */
    public function changePassword($user_id, $current_password, $new_password) {
        $user = $this->db->get('users', $user_id);
        
        if (!$user) {
            return ['success' => false, 'message' => 'کاربر یافت نشد'];
        }
        
        if (!password_verify($current_password, $user['password'])) {
            return ['success' => false, 'message' => 'رمز عبور فعلی اشتباه است'];
        }
        
        if (strlen($new_password) < 6) {
            return ['success' => false, 'message' => 'رمز عبور باید حداقل ۶ کاراکتر باشد'];
        }
        
        $this->db->save('users', [
            'password' => password_hash($new_password, PASSWORD_DEFAULT),
            'password_changed_at' => date('Y-m-d H:i:s')
        ], $user_id);
        
        // حذف تمام توکن‌های یادآوری
        $tokens = $this->db->getAll('remember_tokens', ['user_id' => $user_id]);
        foreach ($tokens as $id => $token) {
            $this->db->delete('remember_tokens', $id);
        }
        
        return ['success' => true, 'message' => 'رمز عبور با موفقیت تغییر کرد'];
    }
    
    /**
     * بررسی توکن CSRF
     */
    public function validateCsrfToken($token) {
        if (!isset($_SESSION['csrf_token'])) {
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * دریافت توکن CSRF
     */
    public function getCsrfToken() {
        return $_SESSION['csrf_token'] ?? '';
    }
    
    /**
     * محدود کردن تلاش‌های ورود
     */
    public function checkLoginAttempts($username, $max_attempts = 5, $lockout_time = 900) {
        $recent_logs = $this->db->getAll('login_logs', 
            ['username' => $username, 'status' => 'FAILED'],
            ['created_at' => 'DESC']
        );
        
        $failed_attempts = 0;
        foreach ($recent_logs as $log) {
            if (strtotime($log['created_at']) > time() - $lockout_time) {
                $failed_attempts++;
            } else {
                break;
            }
        }
        
        if ($failed_attempts >= $max_attempts) {
            $remaining_time = $lockout_time - (time() - strtotime($recent_logs[0]['created_at']));
            return [
                'locked' => true,
                'remaining_time' => $remaining_time,
                'message' => 'حساب کاربری به دلیل تلاش‌های ناموفق متعدد قفل شده است. لطفاً ' . 
                           ceil($remaining_time / 60) . ' دقیقه دیگر تلاش کنید.'
            ];
        }
        
        return ['locked' => false];
    }
}