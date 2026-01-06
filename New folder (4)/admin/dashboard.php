<?php
// dashboard.php - داشبورد مدیریت با ساختار جدید

require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// مقداردهی اولیه
$db = new Database();
$auth = new Auth($db);

// بررسی لاگین
if (!$auth->isLoggedIn()) {
    redirect(SITE_URL . 'login.php');
}

// بررسی دسترسی ادمین
if (!$auth->hasPermission('admin')) {
    showMessage('دسترسی غیرمجاز', 'error');
    redirect(SITE_URL);
}

// تنظیمات صفحه
$page_title = 'داشبورد مدیریت';
$current_page = 'dashboard';

// دریافت آمار
$stats = [
    'total_pilgrims' => $db->count('pilgrims'),
    'total_trips' => $db->count('trips', ['status' => 'active']),
    'total_reservations' => $db->count('reservations'),
    'pending_reservations' => $db->count('reservations', ['status' => 'pending']),
    'confirmed_reservations' => $db->count('reservations', ['status' => 'confirmed']),
    'total_revenue' => $db->sum('reservations', 'total_price', ['status' => 'confirmed']),
    'today_reservations' => $db->count('reservations', ['DATE(created_at)' => date('Y-m-d')]),
    'active_users' => $db->count('users', ['status' => 'active'])
];

// دریافت آخرین رزروها
$latest_reservations = $db->getLatest('reservations', 5);

// دریافت آخرین تورها
$latest_trips = $db->getLatest('trips', 5, ['status' => 'active']);

// دریافت آمار ماهانه
$monthly_stats = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i month"));
    $monthly_stats[$month] = [
        'reservations' => $db->count('reservations', ['DATE_FORMAT(created_at, "%Y-%m")' => $month]),
        'revenue' => $db->sum('reservations', 'total_price', 
            ['DATE_FORMAT(created_at, "%Y-%m")' => $month, 'status' => 'confirmed'])
    ];
}

// دریافت تورهای محبوب
$popular_trips = $db->getAll('trips', ['status' => 'active']);
foreach ($popular_trips as $id => $trip) {
    $popular_trips[$id]['reservation_count'] = $db->count('reservations', ['trip_id' => $id, 'status' => 'confirmed']);
}
usort($popular_trips, function($a, $b) {
    return $b['reservation_count'] <=> $a['reservation_count'];
});
$popular_trips = array_slice($popular_trips, 0, 5);

// بارگذاری هدر ادمین
require_once TEMPLATES_PATH . 'admin/header.php';
?>

<div class="admin-content">
    <div class="admin-header">
        <h1 class="page-title">داشبورد مدیریت</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active" aria-current="page">داشبورد</li>
            </ol>
        </nav>
    </div>
    
    <!-- کارت‌های آماری -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-card-icon primary">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-card-content">
                <h3><?php echo persianNumber($stats['total_pilgrims']); ?></h3>
                <p>کل زائران</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-card-icon success">
                <i class="fas fa-plane"></i>
            </div>
            <div class="stat-card-content">
                <h3><?php echo persianNumber($stats['total_trips']); ?></h3>
                <p>تورهای فعال</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-card-icon warning">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stat-card-content">
                <h3><?php echo persianNumber($stats['total_reservations']); ?></h3>
                <p>کل رزروها</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-card-icon info">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-card-content">
                <h3><?php echo formatPrice($stats['total_revenue']); ?></h3>
                <p>درآمد کل</p>
            </div>
        </div>
    </div>
    
    <!-- نمودارها و جداول -->
    <div class="dashboard-grid">
        <!-- نمودار ماهانه -->
        <div class="chart-card">
            <h3 class="chart-title">آمار ماهانه رزروها</h3>
            <div class="chart-container">
                <canvas id="monthlyChart" height="250"></canvas>
            </div>
        </div>
        
        <!-- تورهای محبوب -->
        <div class="chart-card">
            <h3 class="chart-title">تورهای محبوب</h3>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>تور</th>
                            <th>تعداد رزرو</th>
                            <th>درآمد</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($popular_trips as $trip): ?>
                            <tr>
                                <td><?php echo excerpt($trip['title'], 30); ?></td>
                                <td><?php echo persianNumber($trip['reservation_count']); ?></td>
                                <td><?php echo formatPrice($trip['reservation_count'] * $trip['price']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- آخرین رزروها -->
    <div class="table-container">
        <div class="table-header">
            <h3 class="table-title">آخرین رزروها</h3>
            <div class="table-actions">
                <a href="reservations.php" class="btn btn-primary btn-sm">
                    مشاهده همه
                </a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>زائر</th>
                        <th>تور</th>
                        <th>تاریخ</th>
                        <th>مبلغ</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latest_reservations as $id => $reservation): ?>
                        <?php
                        $pilgrim = $db->get('pilgrims', $reservation['pilgrim_id']);
                        $trip = $db->get('trips', $reservation['trip_id']);
                        ?>
                        <tr>
                            <td><?php echo $id; ?></td>
                            <td><?php echo $pilgrim['full_name'] ?? 'نامشخص'; ?></td>
                            <td><?php echo $trip['title'] ?? 'نامشخص'; ?></td>
                            <td><?php echo jalaliDate('Y/m/d', strtotime($reservation['created_at'])); ?></td>
                            <td><?php echo formatPrice($reservation['total_price'] ?? 0); ?></td>
                            <td>
                                <?php
                                $status_badge = [
                                    'pending' => 'warning',
                                    'confirmed' => 'success',
                                    'cancelled' => 'danger'
                                ];
                                $status_text = [
                                    'pending' => 'در انتظار',
                                    'confirmed' => 'تأیید شده',
                                    'cancelled' => 'لغو شده'
                                ];
                                ?>
                                <span class="badge badge-<?php echo $status_badge[$reservation['status']] ?? 'secondary'; ?>">
                                    <?php echo $status_text[$reservation['status']] ?? $reservation['status']; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="reservations.php?action=view&id=<?php echo $id; ?>" 
                                       class="btn-action btn-action-view" title="مشاهده">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($reservation['status'] === 'pending'): ?>
                                        <a href="reservations.php?action=confirm&id=<?php echo $id; ?>" 
                                           class="btn-action btn-action-success" title="تأیید">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- اعلان‌های سیستم -->
    <div class="row mt-4">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">اعلان‌های سیستم</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <?php echo persianNumber($stats['pending_reservations']); ?> رزرو در انتظار تأیید دارید.
                    </div>
                    
                    <?php if ($stats['today_reservations'] > 0): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-calendar-day me-2"></i>
                            امروز <?php echo persianNumber($stats['today_reservations']); ?> رزرو جدید ثبت شده است.
                        </div>
                    <?php endif; ?>
                    
                    <!-- بررسی پشتیبان -->
                    <?php
                    $backups = glob(BACKUP_PATH . 'backup_*');
                    if (empty($backups)): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-database me-2"></i>
                            هنوز از دیتابیس پشتیبان تهیه نکرده‌اید.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">عملکرد سریع</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <a href="reservations.php?action=add" class="btn btn-primary w-100">
                                <i class="fas fa-plus me-2"></i> رزرو جدید
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <a href="pilgrims.php?action=add" class="btn btn-success w-100">
                                <i class="fas fa-user-plus me-2"></i> زائر جدید
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <a href="trips.php?action=add" class="btn btn-info w-100">
                                <i class="fas fa-plane me-2"></i> تور جدید
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <a href="reports.php" class="btn btn-warning w-100">
                                <i class="fas fa-chart-bar me-2"></i> گزارشات
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// بارگذاری فوتر ادمین
require_once TEMPLATES_PATH . 'admin/footer.php';
?>

<script>
// نمودار ماهانه
const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
const monthlyChart = new Chart(monthlyCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_keys($monthly_stats)); ?>,
        datasets: [{
            label: 'تعداد رزرو',
            data: <?php echo json_encode(array_column($monthly_stats, 'reservations')); ?>,
            borderColor: 'rgba(44, 95, 45, 1)',
            backgroundColor: 'rgba(44, 95, 45, 0.1)',
            tension: 0.4,
            fill: true
        }, {
            label: 'درآمد (هزار تومان)',
            data: <?php echo json_encode(array_map(function($item) {
                return round($item['revenue'] / 1000);
            }, $monthly_stats)); ?>,
            borderColor: 'rgba(151, 188, 98, 1)',
            backgroundColor: 'rgba(151, 188, 98, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'top',
                rtl: true,
                labels: {
                    font: {
                        family: 'IRANSans'
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// رفرش خودکار داشبورد
setTimeout(() => {
    location.reload();
}, 300000); // هر 5 دقیقه
</script>