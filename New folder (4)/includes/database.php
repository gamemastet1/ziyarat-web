<?php
// database.php - کلاس پیشرفته مدیریت دیتابیس فایل‌محور

class Database {
    private $data_dir;
    private $cache = [];
    private $cache_ttl = 300; // 5 دقیقه کش
    
    public function __construct($data_dir = null) {
        $this->data_dir = $data_dir ?? DATA_PATH;
        
        // اطمینان از وجود پوشه دیتابیس
        if (!file_exists($this->data_dir)) {
            mkdir($this->data_dir, 0755, true);
        }
        
        // ایجاد فایل‌های اولیه
        $this->initTables();
    }
    
    /**
     * ایجاد جداول اولیه
     */
    private function initTables() {
        $tables = [
            'users' => [
                ['id' => 1, 'username' => 'admin', 'password' => password_hash('admin123', PASSWORD_DEFAULT), 
                 'name' => 'مدیر سیستم', 'email' => 'admin@ziyarat.ir', 'role' => 'admin', 'status' => 'active',
                 'created_at' => date('Y-m-d H:i:s')]
            ],
            'settings' => [
                ['key' => 'site_title', 'value' => 'دفتر زیارتی نور'],
                ['key' => 'site_description', 'value' => 'خدمات زیارتی به اماکن مقدس'],
                ['key' => 'primary_color', 'value' => '#2c5f2d'],
                ['key' => 'secondary_color', 'value' => '#97bc62']
            ],
            'trips' => [],
            'pilgrims' => [],
            'reservations' => [],
            'contacts' => [],
            'logs' => []
        ];
        
        foreach ($tables as $table => $default_data) {
            $file = $this->data_dir . $table . '.json';
            if (!file_exists($file)) {
                $this->saveToFile($table, $default_data);
            }
        }
    }
    
    /**
     * خواندن همه رکوردهای یک جدول
     */
    public function getAll($table, $conditions = [], $order_by = null, $limit = null) {
        $cache_key = $table . '_all_' . md5(serialize($conditions) . $order_by . $limit);
        
        // بررسی کش
        if (isset($this->cache[$cache_key]) && time() - $this->cache[$cache_key]['time'] < $this->cache_ttl) {
            return $this->cache[$cache_key]['data'];
        }
        
        $data = $this->loadFromFile($table);
        
        // فیلتر بر اساس شرایط
        if (!empty($conditions)) {
            $data = array_filter($data, function($item) use ($conditions) {
                foreach ($conditions as $key => $value) {
                    if (!isset($item[$key]) || $item[$key] != $value) {
                        return false;
                    }
                }
                return true;
            });
        }
        
        // مرتب‌سازی
        if ($order_by) {
            usort($data, function($a, $b) use ($order_by) {
                if (is_array($order_by)) {
                    foreach ($order_by as $field => $direction) {
                        $cmp = strcmp($a[$field] ?? '', $b[$field] ?? '');
                        if ($cmp !== 0) {
                            return $direction === 'DESC' ? -$cmp : $cmp;
                        }
                    }
                    return 0;
                }
                return strcmp($a[$order_by] ?? '', $b[$order_by] ?? '');
            });
        }
        
        // محدودیت تعداد
        if ($limit) {
            $data = array_slice($data, 0, $limit);
        }
        
        // ذخیره در کش
        $this->cache[$cache_key] = [
            'data' => $data,
            'time' => time()
        ];
        
        return $data;
    }
    
    /**
     * خواندن یک رکورد خاص
     */
    public function get($table, $id) {
        $cache_key = $table . '_' . $id;
        
        // بررسی کش
        if (isset($this->cache[$cache_key]) && time() - $this->cache[$cache_key]['time'] < $this->cache_ttl) {
            return $this->cache[$cache_key]['data'];
        }
        
        $data = $this->loadFromFile($table);
        $result = isset($data[$id]) ? $data[$id] : null;
        
        // ذخیره در کش
        if ($result) {
            $this->cache[$cache_key] = [
                'data' => $result,
                'time' => time()
            ];
        }
        
        return $result;
    }
    
    /**
     * ذخیره رکورد جدید یا ویرایش موجود
     */
    public function save($table, $data, $id = null) {
        $all_data = $this->loadFromFile($table);
        
        if ($id !== null && isset($all_data[$id])) {
            // ویرایش رکورد موجود
            $data['updated_at'] = date('Y-m-d H:i:s');
            $all_data[$id] = array_merge($all_data[$id], $data);
            $saved_id = $id;
        } else {
            // ایجاد رکورد جدید
            $new_id = $this->generateId($table, $all_data);
            $data['id'] = $new_id;
            $data['created_at'] = date('Y-m-d H:i:s');
            $all_data[$new_id] = $data;
            $saved_id = $new_id;
        }
        
        // ذخیره در فایل
        $this->saveToFile($table, $all_data);
        
        // پاک کردن کش مربوطه
        $this->clearTableCache($table);
        if (isset($id)) {
            unset($this->cache[$table . '_' . $id]);
        }
        
        // لاگ عملیات
        $this->log('SAVE', $table, $saved_id, $data);
        
        return $saved_id;
    }
    
    /**
     * حذف رکورد
     */
    public function delete($table, $id) {
        $all_data = $this->loadFromFile($table);
        
        if (isset($all_data[$id])) {
            $deleted_data = $all_data[$id];
            unset($all_data[$id]);
            
            $this->saveToFile($table, $all_data);
            
            // پاک کردن کش
            $this->clearTableCache($table);
            unset($this->cache[$table . '_' . $id]);
            
            // لاگ عملیات
            $this->log('DELETE', $table, $id, $deleted_data);
            
            return true;
        }
        
        return false;
    }
    
    /**
     * جستجوی پیشرفته
     */
    public function search($table, $query, $fields = [], $conditions = []) {
        $data = $this->getAll($table, $conditions);
        
        if (empty($query)) {
            return $data;
        }
        
        return array_filter($data, function($item) use ($query, $fields) {
            foreach ($fields as $field) {
                if (isset($item[$field]) && stripos($item[$field], $query) !== false) {
                    return true;
                }
            }
            return false;
        });
    }
    
    /**
     * شمارش رکوردها
     */
    public function count($table, $conditions = []) {
        return count($this->getAll($table, $conditions));
    }
    
    /**
     * مجموع یک فیلد
     */
    public function sum($table, $field, $conditions = []) {
        $data = $this->getAll($table, $conditions);
        return array_sum(array_column($data, $field));
    }
    
    /**
     * میانگین یک فیلد
     */
    public function avg($table, $field, $conditions = []) {
        $data = $this->getAll($table, $conditions);
        $values = array_column($data, $field);
        return count($values) > 0 ? array_sum($values) / count($values) : 0;
    }
    
    /**
     * دریافت آخرین رکوردها
     */
    public function getLatest($table, $limit = 10, $conditions = []) {
        return $this->getAll($table, $conditions, ['created_at' => 'DESC'], $limit);
    }
    
    /**
     * تولید ID جدید
     */
    private function generateId($table, $data) {
        if (empty($data)) {
            return 1;
        }
        
        $max_id = max(array_keys($data));
        return $max_id + 1;
    }
    
    /**
     * بارگذاری از فایل
     */
    private function loadFromFile($table) {
        $file = $this->data_dir . $table . '.json';
        
        if (!file_exists($file)) {
            return [];
        }
        
        $content = file_get_contents($file);
        $data = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->log('ERROR', 'database', 0, 'JSON decode error: ' . json_last_error_msg());
            return [];
        }
        
        return $data ?: [];
    }
    
    /**
     * ذخیره در فایل
     */
    private function saveToFile($table, $data) {
        $file = $this->data_dir . $table . '.json';
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        file_put_contents($file, $json, LOCK_EX);
    }
    
    /**
     * پاک کردن کش جدول
     */
    private function clearTableCache($table) {
        foreach (array_keys($this->cache) as $key) {
            if (strpos($key, $table . '_') === 0) {
                unset($this->cache[$key]);
            }
        }
    }
    
    /**
     * ثبت لاگ
     */
    private function log($action, $table, $id, $data = []) {
        $log_data = [
            'action' => $action,
            'table' => $table,
            'record_id' => $id,
            'data' => $data,
            'user_id' => $_SESSION['user_id'] ?? null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $logs = $this->loadFromFile('logs');
        $log_id = $this->generateId('logs', $logs);
        $logs[$log_id] = $log_data;
        
        // محدود کردن تعداد لاگ‌ها
        if (count($logs) > 1000) {
            $logs = array_slice($logs, -1000, null, true);
        }
        
        $this->saveToFile('logs', $logs);
    }
    
    /**
     * پشتیبان‌گیری از دیتابیس
     */
    public function backup($backup_name = null) {
        $backup_name = $backup_name ?? 'backup_' . date('Y-m-d_H-i-s');
        $backup_dir = BACKUP_PATH . $backup_name . '/';
        
        if (!file_exists($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }
        
        $files = glob($this->data_dir . '*.json');
        $backup_info = [
            'backup_date' => date('Y-m-d H:i:s'),
            'tables' => [],
            'total_size' => 0
        ];
        
        foreach ($files as $file) {
            $filename = basename($file);
            $backup_file = $backup_dir . $filename;
            
            if (copy($file, $backup_file)) {
                $backup_info['tables'][] = [
                    'name' => str_replace('.json', '', $filename),
                    'size' => filesize($file),
                    'backup_size' => filesize($backup_file)
                ];
                $backup_info['total_size'] += filesize($backup_file);
            }
        }
        
        // ذخیره اطلاعات پشتیبان
        file_put_contents($backup_dir . 'backup_info.json', 
            json_encode($backup_info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return $backup_dir;
    }
    
    /**
     * بازگردانی از پشتیبان
     */
    public function restore($backup_path) {
        if (!file_exists($backup_path)) {
            return false;
        }
        
        // ایجاد پشتیبان قبل از بازگردانی
        $this->backup('pre_restore_' . date('Y-m-d_H-i-s'));
        
        $files = glob($backup_path . '*.json');
        
        foreach ($files as $file) {
            $filename = basename($file);
            if ($filename === 'backup_info.json') {
                continue;
            }
            
            $destination = $this->data_dir . $filename;
            copy($file, $destination);
        }
        
        // پاک کردن کش
        $this->cache = [];
        
        return true;
    }
    
    /**
     * بهینه‌سازی دیتابیس
     */
    public function optimize() {
        $files = glob($this->data_dir . '*.json');
        $results = [];
        
        foreach ($files as $file) {
            $data = json_decode(file_get_contents($file), true);
            if ($data) {
                file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE));
                $results[basename($file)] = [
                    'size_before' => filesize($file),
                    'records' => count($data)
                ];
            }
        }
        
        return $results;
    }
}