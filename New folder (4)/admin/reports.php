<?php
require_once 'config.php';

// بررسی لاگین
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$current_user = $db->get('users', $_SESSION['user_id']);

// دریافت داده‌ها برای گزارشات
$pilgrims = $db->getAll('pilgrims');
$trips = $db->getAll('trips');
$reservations = $db->getAll('reservations');
$users = $db->getAll('users');

// محاسبه آمار
$stats = [
    'total_pilgrims' => count($pilgrims),
    'total_trips' => count($trips),
    'total_reservations' => count($reservations),
    'total_users' => count($users),
    'confirmed_reservations' => 0,
    'pending_reservations' => 0,
    'cancelled_reservations' => 0,
    'total_revenue' => 0,
    'total_deposit' => 0
];

foreach ($reservations as $res) {
    $status = $res['status'] ?? 'pending';
    if ($status == 'confirmed') {
        $stats['confirmed_reservations']++;
        $stats['total_revenue'] += ($res['total_price'] ?? 0);
        $stats['total_deposit'] += ($res['deposit'] ?? 0);
    } elseif ($status == 'pending') {
        $stats['pending_reservations']++;
    } elseif ($status == 'cancelled') {
        $stats['cancelled_reservations']++;
    }
}

// آمار تورها
$trip_stats = [];
foreach ($trips as $id => $trip) {
    $trip_reservations = 0;
    foreach ($reservations as $res) {
        if (($res['trip_id'] ?? 0) == $id && ($res['status'] ?? '') == 'confirmed') {
            $trip_reservations++;
        }
    }
    
    $trip_stats[$id] = [
        'title' => $trip['title'],
        'destination' => $trip['destination'],
        'capacity' => $trip['capacity'],
        'reservations' => $trip_reservations,
        'occupancy_rate' => $trip['capacity'] > 0 ? round(($trip_reservations / $trip['capacity']) * 100, 1) : 0
    ];
}

// آمار ماهانه
$monthly_stats = [];
for ($i = 1; $i <= 12; $i++) {
    $monthly_stats[$i] = [
        'reservations' => 0,
        'revenue' => 0
    ];
}

foreach ($reservations as $res) {
    if (isset($res['created_at'])) {
        $month = date('n', strtotime($res['created_at']));
        if ($res['status'] == 'confirmed') {
            $monthly_stats[$month]['reservations']++;
            $monthly_stats[$month]['revenue'] += ($res['total_price'] ?? 0);
        }
    }
}

// نام ماه‌ها
$persian_months = [
    1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
    5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
    9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>گزارشات و آمار - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .sidebar {
            min-height: 100vh;
            background-color: #2c5f2d;
            color: white;
            padding: 0;
            position: fixed;
            right: 0;
            top: 0;
            width: 250px;
        }
        
        .sidebar-header {
            padding: 20px;
            background-color: #1e3f1f;
            text-align: center;
        }
        
        .sidebar-menu {
            padding-top: 20px;
        }
        
        .sidebar-menu a {
            color: white;
            display: block;
            padding: 15px 20px;
            text-decoration: none;
            border-right: 4px solid transparent;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: #1e3f1f;
            border-right-color: #f4a261;
        }
        
        .main-content {
            margin-right: 250px;
            padding: 20px;
        }
        
        .stat-card {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            transition: transform 0.3s;
            background-color: white;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card-header {
            background-color: #2c5f2d;
            color: white;
            padding: 15px;
            font-weight: bold;
        }
        
        .stat-card-body {
            padding: 20px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #2c5f2d;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .chart-container {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .chart-title {
            color: #2c5f2d;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .table-report {
            background-color: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .table-report th {
            background-color: #2c5f2d;
            color: white;
            border: none;
        }
        
        .progress {
            height: 20px;
            border-radius: 10px;
        }
        
        .progress-bar {
            background-color: #2c5f2d;
        }
        
        .btn-export {
            background-color: #2c5f2d;
            color: white;
        }
        
        .btn-export:hover {
            background-color: #1e3f1f;
            color: white;
        }
    </style>
</head>
<body>
    <!-- سایدبار -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-kaaba"></i> مدیریت زیارتی</h4>
            <p class="mb-0 small"><?php echo $current_user['name']; ?></p>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php">
                <i class="fas fa-tachometer-alt me-2"></i> داشبورد
            </a>
            <a href="trips.php">
                <i class="fas fa-plane me-2"></i> مدیریت تورها
            </a>
            <a href="pilgrims.php">
                <i class="fas fa-users me-2"></i> مدیریت زائران
            </a>
            <a href="reservations.php">
                <i class="fas fa-calendar-check me-2"></i> رزرواسیون
            </a>
            <a href="users.php">
                <i class="fas fa-user-cog me-2"></i> مدیریت کاربران
            </a>
            <a href="reports.php" class="active">
                <i class="fas fa-chart-bar me-2"></i> گزارشات
            </a>
            <a href="settings.php">
                <i class="fas fa-cog me-2"></i> تنظیمات
            </a>
            <a href="logout.php" class="text-warning">
                <i class="fas fa-sign-out-alt me-2"></i> خروج
            </a>
        </div>
    </div>
    
    <!-- محتوای اصلی -->
    <div class="main-content">
        <!-- هدر -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>گزارشات و آمار سیستم</h4>
            <div>
                <button class="btn btn-export me-2" onclick="exportToPDF()">
                    <i class="fas fa-file-pdf me-2"></i> خروجی PDF
                </button>
                <button class="btn btn-outline-secondary" onclick="printReport()">
                    <i class="fas fa-print me-2"></i> چاپ گزارش
                </button>
            </div>
        </div>
        
        <!-- کارت‌های آماری -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-card-header">
                        <i class="fas fa-users me-2"></i> کل زائران
                    </div>
                    <div class="stat-card-body">
                        <div class="stat-number"><?php echo $stats['total_pilgrims']; ?></div>
                        <div class="stat-label">نفر</div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-card-header">
                        <i class="fas fa-plane me-2"></i> کل تورها
                    </div>
                    <div class="stat-card-body">
                        <div class="stat-number"><?php echo $stats['total_trips']; ?></div>
                        <div class="stat-label">تور</div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-card-header">
                        <i class="fas fa-calendar-check me-2"></i> کل رزروها
                    </div>
                    <div class="stat-card-body">
                        <div class="stat-number"><?php echo $stats['total_reservations']; ?></div>
                        <div class="stat-label">رزرو</div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-card-header">
                        <i class="fas fa-money-bill-wave me-2"></i> درآمد کل
                    </div>
                    <div class="stat-card-body">
                        <div class="stat-number"><?php echo number_format($stats['total_revenue']); ?></div>
                        <div class="stat-label">تومان</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- نمودارها -->
        <div class="row">
            <div class="col-md-6">
                <div class="chart-container">
                    <h5 class="chart-title">وضعیت رزروها</h5>
                    <canvas id="reservationsChart"></canvas>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="chart-container">
                    <h5 class="chart-title">درآمد ماهانه</h5>
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- جدول گزارش تورها -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="chart-container">
                    <h5 class="chart-title">گزارش تورها</h5>
                    <div class="table-responsive">
                        <table class="table table-hover table-report">
                            <thead>
                                <tr>
                                    <th>تور</th>
                                    <th>مقصد</th>
                                    <th>ظرفیت</th>
                                    <th>رزرو شده</th>
                                    <th>نرخ اشغال</th>
                                    <th>وضعیت</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($trip_stats as $id => $trip_stat): ?>
                                    <tr>
                                        <td><?php echo $trip_stat['title']; ?></td>
                                        <td>
                                            <?php 
                                            $destinations = [
                                                'mashhad' => 'مشهد',
                                                'karbala' => 'کربلا',
                                                'sham' => 'شام',
                                                'other' => 'سایر'
                                            ];
                                            echo $destinations[$trip_stat['destination']] ?? $trip_stat['destination'];
                                            ?>
                                        </td>
                                        <td><?php echo $trip_stat['capacity']; ?> نفر</td>
                                        <td><?php echo $trip_stat['reservations']; ?> نفر</td>
                                        <td>
                                            <div class="progress">
                                                <div class="progress-bar" style="width: <?php echo $trip_stat['occupancy_rate']; ?>%">
                                                    <?php echo $trip_stat['occupancy_rate']; ?>%
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php 
                                            $trip = $trips[$id];
                                            $status = $trip['status'] ?? 'active';
                                            $badge_class = $status == 'active' ? 'bg-success' : 'bg-secondary';
                                            $status_text = $status == 'active' ? 'فعال' : 'غیرفعال';
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- گزارش ماهانه -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="chart-container">
                    <h5 class="chart-title">گزارش ماهانه</h5>
                    <div class="table-responsive">
                        <table class="table table-hover table-report">
                            <thead>
                                <tr>
                                    <th>ماه</th>
                                    <th>تعداد رزرو</th>
                                    <th>درآمد (تومان)</th>
                                    <th>میانگین درآمد هر رزرو</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($monthly_stats as $month_num => $month_stat): ?>
                                    <?php if ($month_stat['reservations'] > 0 || $month_stat['revenue'] > 0): ?>
                                        <tr>
                                            <td><?php echo $persian_months[$month_num]; ?></td>
                                            <td><?php echo $month_stat['reservations']; ?></td>
                                            <td><?php echo number_format($month_stat['revenue']); ?></td>
                                            <td>
                                                <?php 
                                                $avg = $month_stat['reservations'] > 0 ? 
                                                    round($month_stat['revenue'] / $month_stat['reservations']) : 0;
                                                echo number_format($avg);
                                                ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-info">
                                    <th>جمع کل</th>
                                    <th><?php echo $stats['confirmed_reservations']; ?></th>
                                    <th><?php echo number_format($stats['total_revenue']); ?></th>
                                    <th>
                                        <?php 
                                        $total_avg = $stats['confirmed_reservations'] > 0 ? 
                                            round($stats['total_revenue'] / $stats['confirmed_reservations']) : 0;
                                        echo number_format($total_avg);
                                        ?>
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS و وابستگی‌ها -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // نمودار وضعیت رزروها
        const reservationsCtx = document.getElementById('reservationsChart').getContext('2d');
        const reservationsChart = new Chart(reservationsCtx, {
            type: 'doughnut',
            data: {
                labels: ['تأیید شده', 'در انتظار', 'لغو شده'],
                datasets: [{
                    data: [
                        <?php echo $stats['confirmed_reservations']; ?>,
                        <?php echo $stats['pending_reservations']; ?>,
                        <?php echo $stats['cancelled_reservations']; ?>
                    ],
                    backgroundColor: [
                        'rgba(40, 167, 69, 0.8)',
                        'rgba(255, 193, 7, 0.8)',
                        'rgba(220, 53, 69, 0.8)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        rtl: true,
                        labels: {
                            font: {
                                family: 'Segoe UI'
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += context.raw + ' مورد';
                                return label;
                            }
                        }
                    }
                }
            }
        });
        
        // نمودار درآمد ماهانه
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'bar',
            data: {
                labels: [
                    <?php 
                    $months = [];
                    for ($i = 1; $i <= 12; $i++) {
                        if ($monthly_stats[$i]['revenue'] > 0) {
                            echo "'" . $persian_months[$i] . "', ";
                        }
                    }
                    ?>
                ],
                datasets: [{
                    label: 'درآمد (تومان)',
                    data: [
                        <?php 
                        for ($i = 1; $i <= 12; $i++) {
                            if ($monthly_stats[$i]['revenue'] > 0) {
                                echo $monthly_stats[$i]['revenue'] . ', ';
                            }
                        }
                        ?>
                    ],
                    backgroundColor: 'rgba(44, 95, 45, 0.7)',
                    borderColor: 'rgba(44, 95, 45, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        rtl: true,
                        labels: {
                            font: {
                                family: 'Segoe UI'
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
                            }
                        }
                    }
                }
            }
        });
        
        // تابع چاپ گزارش
        function printReport() {
            window.print();
        }
        
        // تابع خروجی PDF (ساده)
        function exportToPDF() {
            const content = document.querySelector('.main-content').innerHTML;
            const printWindow = window.open('', '_blank');
            
            printWindow.document.write(`
                <!DOCTYPE html>
                <html dir="rtl">
                <head>
                    <title>گزارش دفتر زیارتی نور</title>
                    <style>
                        body {
                            font-family: 'B Nazanin', Tahoma, Arial, sans-serif;
                            direction: rtl;
                            padding: 20px;
                        }
                        h1 {
                            color: #2c5f2d;
                            text-align: center;
                            margin-bottom: 30px;
                        }
                        .stat-grid {
                            display: grid;
                            grid-template-columns: repeat(4, 1fr);
                            gap: 15px;
                            margin-bottom: 30px;
                        }
                        .stat-item {
                            border: 1px solid #2c5f2d;
                            border-radius: 5px;
                            padding: 15px;
                            text-align: center;
                        }
                        .stat-number {
                            font-size: 24px;
                            font-weight: bold;
                            color: #2c5f2d;
                        }
                        table {
                            width: 100%;
                            border-collapse: collapse;
                            margin-bottom: 20px;
                        }
                        th, td {
                            border: 1px solid #ddd;
                            padding: 8px;
                            text-align: center;
                        }
                        th {
                            background-color: #2c5f2d;
                            color: white;
                        }
                        .footer {
                            text-align: center;
                            margin-top: 30px;
                            color: #666;
                            font-size: 12px;
                        }
                        @media print {
                            .no-print { display: none; }
                        }
                    </style>
                </head>
                <body>
                    <h1>گزارش سیستم دفتر زیارتی نور</h1>
                    <div class="footer">تاریخ تولید: ${new Date().toLocaleDateString('fa-IR')}</div>
                    ${content}
                    <div class="footer">
                        <p>این گزارش توسط سیستم مدیریت دفتر زیارتی نور تولید شده است.</p>
                    </div>
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.focus();
            
            setTimeout(() => {
                printWindow.print();
            }, 500);
        }
    </script>
</body>
</html>