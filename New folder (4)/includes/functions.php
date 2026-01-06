<?php
// functions.php - توابع کمکی و عمومی

/**
 * نمایش پیام
 */
function showMessage($message, $type = 'info') {
    $_SESSION['flash_message'] = [
        'text' => $message,
        'type' => $type
    ];
}

/**
 * دریافت پیام
 */
function getMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * ریدایرکت
 */
function redirect($url, $permanent = false) {
    if ($permanent) {
        header('HTTP/1.1 301 Moved Permanently');
    }
    header('Location: ' . $url);
    exit();
}

/**
 * بررسی درخواست AJAX
 */
function isAjaxRequest() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * فرمت تاریخ فارسی
 */
function jalaliDate($format = 'Y/m/d', $timestamp = null) {
    $timestamp = $timestamp ?: time();
    
    // تبدیل به تاریخ شمسی
    $date = new DateTime(date('Y-m-d H:i:s', $timestamp));
    $persian_date = new IntlDateFormatter(
        'fa_IR@calendar=persian',
        IntlDateFormatter::FULL,
        IntlDateFormatter::FULL,
        'Asia/Tehran',
        IntlDateFormatter::TRADITIONAL
    );
    
    $persian_date->setPattern($format);
    return $persian_date->format($date);
}

/**
 * فرمت عدد فارسی
 */
function persianNumber($number) {
    $persian_digits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $english_digits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    
    return str_replace($english_digits, $persian_digits, $number);
}

/**
 * فرمت قیمت
 */
function formatPrice($price) {
    return number_format($price) . ' تومان';
}

/**
 * خلاصه متن
 */
function excerpt($text, $length = 100, $suffix = '...') {
    if (mb_strlen($text, 'UTF-8') <= $length) {
        return $text;
    }
    
    $excerpt = mb_substr($text, 0, $length, 'UTF-8');
    $last_space = mb_strrpos($excerpt, ' ', 0, 'UTF-8');
    
    if ($last_space !== false) {
        $excerpt = mb_substr($excerpt, 0, $last_space, 'UTF-8');
    }
    
    return $excerpt . $suffix;
}

/**
 * تولید اسلاگ
 */
function createSlug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    
    if (empty($text)) {
        return 'n-a';
    }
    
    return $text;
}

/**
 * اعتبارسنجی ایمیل
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * اعتبارسنجی شماره تلفن
 */
function isValidPhone($phone) {
    $phone = preg_replace('/\s+/', '', $phone);
    return preg_match('/^(\+98|0)?9\d{9}$/', $phone);
}

/**
 * اعتبارسنجی کد ملی
 */
function isValidNationalCode($code) {
    if (!preg_match('/^\d{10}$/', $code)) {
        return false;
    }
    
    $check = (int) $code[9];
    $sum = array_sum(array_map(function ($i) use ($code) {
        return ((int) $code[$i]) * (10 - $i);
    }, range(0, 8)));
    
    $remainder = $sum % 11;
    
    return ($remainder < 2 && $check == $remainder) || 
           ($remainder >= 2 && $check == (11 - $remainder));
}

/**
 * آپلود فایل
 */
function uploadFile($file, $allowed_types = [], $max_size = 2097152) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'خطا در آپلود فایل'];
    }
    
    // بررسی سایز
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'حجم فایل بیش از حد مجاز است'];
    }
    
    // بررسی نوع فایل
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!empty($allowed_types) && !in_array($file_ext, $allowed_types)) {
        return ['success' => false, 'message' => 'نوع فایل مجاز نیست'];
    }
    
    // تولید نام فایل
    $filename = uniqid() . '_' . time() . '.' . $file_ext;
    $upload_path = UPLOADS_PATH . date('Y/m/d') . '/';
    
    if (!file_exists($upload_path)) {
        mkdir($upload_path, 0755, true);
    }
    
    $destination = $upload_path . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return [
            'success' => true,
            'filename' => $filename,
            'path' => str_replace(BASE_PATH, '', $destination),
            'full_path' => $destination,
            'size' => $file['size'],
            'type' => $file['type']
        ];
    }
    
    return ['success' => false, 'message' => 'خطا در ذخیره فایل'];
}

/**
 * حذف فایل
 */
function deleteFile($file_path) {
    $full_path = BASE_PATH . $file_path;
    
    if (file_exists($full_path)) {
        return unlink($full_path);
    }
    
    return false;
}

/**
 * ایجاد تصویر بندانگشتی
 */
function createThumbnail($source_path, $dest_path, $width = 200, $height = 200) {
    $source_info = getimagesize($source_path);
    
    if (!$source_info) {
        return false;
    }
    
    list($source_width, $source_height, $source_type) = $source_info;
    
    switch ($source_type) {
        case IMAGETYPE_JPEG:
            $source_image = imagecreatefromjpeg($source_path);
            break;
        case IMAGETYPE_PNG:
            $source_image = imagecreatefrompng($source_path);
            break;
        case IMAGETYPE_GIF:
            $source_image = imagecreatefromgif($source_path);
            break;
        default:
            return false;
    }
    
    $aspect_ratio = $source_width / $source_height;
    
    if ($width / $height > $aspect_ratio) {
        $new_width = $height * $aspect_ratio;
        $new_height = $height;
    } else {
        $new_width = $width;
        $new_height = $width / $aspect_ratio;
    }
    
    $thumbnail = imagecreatetruecolor($width, $height);
    
    // ایجاد پس‌زمینه سفید برای تصاویر با transparency
    $white = imagecolorallocate($thumbnail, 255, 255, 255);
    imagefill($thumbnail, 0, 0, $white);
    
    $x_offset = ($width - $new_width) / 2;
    $y_offset = ($height - $new_height) / 2;
    
    imagecopyresampled($thumbnail, $source_image, 
        $x_offset, $y_offset, 0, 0, 
        $new_width, $new_height, 
        $source_width, $source_height);
    
    switch ($source_type) {
        case IMAGETYPE_JPEG:
            imagejpeg($thumbnail, $dest_path, 90);
            break;
        case IMAGETYPE_PNG:
            imagepng($thumbnail, $dest_path, 9);
            break;
        case IMAGETYPE_GIF:
            imagegif($thumbnail, $dest_path);
            break;
    }
    
    imagedestroy($source_image);
    imagedestroy($thumbnail);
    
    return true;
}

/**
 * ارسال ایمیل
 */
function sendEmail($to, $subject, $body, $is_html = true) {
    $headers = "MIME-Version: 1.0\r\n";
    
    if ($is_html) {
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    } else {
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    }
    
    $headers .= "From: " . EMAIL_FROM . "\r\n";
    $headers .= "Reply-To: " . EMAIL_FROM . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    return mail($to, $subject, $body, $headers);
}

/**
 * تولید کد تصادفی
 */
function generateCode($length = 6) {
    $characters = '0123456789';
    $code = '';
    
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    
    return $code;
}

/**
 * دریافت آدرس IP کاربر
 */
function getClientIP() {
    $ip_keys = [
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR'
    ];
    
    foreach ($ip_keys as $key) {
        if (isset($_SERVER[$key])) {
            $ips = explode(',', $_SERVER[$key]);
            $ip = trim(end($ips));
            
            if (filter_var($ip, FILTER_VALIDATE_IP, 
                FILTER_FLAG_IPV4 | FILTER_FLAG_IPV6 | 
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

/**
 * امن‌سازی خروجی
 */
function escape($data) {
    if (is_array($data)) {
        return array_map('escape', $data);
    }
    
    return htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * فشرده‌سازی HTML
 */
function compressHtml($html) {
    $search = [
        '/\>[^\S ]+/s',     // حذف فضای خالی بعد از تگ‌ها
        '/[^\S ]+\</s',     // حذف فضای خالی قبل از تگ‌ها
        '/(\s)+/s',         // جایگزینی چند فضا با یک فضا
        '/<!--(.|\s)*?-->/' // حذف کامنت‌ها
    ];
    
    $replace = ['>', '<', '\\1', ''];
    return preg_replace($search, $replace, $html);
}

/**
 * گرفتن زمان نسبی (مثل "۵ دقیقه پیش")
 */
function relativeTime($timestamp) {
    $now = time();
    $diff = $now - $timestamp;
    
    if ($diff < 60) {
        return 'همین الان';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return persianNumber($minutes) . ' دقیقه پیش';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return persianNumber($hours) . ' ساعت پیش';
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        return persianNumber($days) . ' روز پیش';
    } elseif ($diff < 31536000) {
        $months = floor($diff / 2592000);
        return persianNumber($months) . ' ماه پیش';
    } else {
        $years = floor($diff / 31536000);
        return persianNumber($years) . ' سال پیش';
    }
}

/**
 * ایجاد توکن امنیتی
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * بررسی اعتبار توکن
 */
function verifyToken($token, $stored_token) {
    return hash_equals($stored_token, $token);
}

/**
 * رمزنگاری ساده
 */
function simpleEncrypt($data, $key) {
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);
    return base64_encode($encrypted . '::' . $iv);
}

/**
 * رمزگشایی
 */
function simpleDecrypt($data, $key) {
    list($encrypted_data, $iv) = explode('::', base64_decode($data), 2);
    return openssl_decrypt($encrypted_data, 'aes-256-cbc', $key, 0, $iv);
}