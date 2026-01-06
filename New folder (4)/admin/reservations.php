<?php
require_once 'config.php';

// بررسی لاگین
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$current_user = $db->get('users', $_SESSION['user_id']);

// عملیات CRUD برای رزرواسیون
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_reservation'])) {
        // افزودن رزرو جدید
        $reservation_data = [
            'pilgrim_id' => $_POST['pilgrim_id'],
            'trip_id' => $_POST['trip_id'],
            'participants' => $_POST['participants'],
            'total_price' => $_POST['total_price'],
            'deposit' => $_POST['deposit'],
            'payment_status' => $_POST['payment_status'],
            'notes' => $_POST['notes'],
            'status' => $_POST['status'],
            'created_by' => $current_user['name'],
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $db->save('reservations', $reservation_data);
        $success_message = "رزرو جدید با موفقیت ثبت شد.";
        
    } elseif (isset($_POST['edit_reservation'])) {
        // ویرایش رزرو
        $reservation_id = $_POST['reservation_id'];
        $reservation_data = [
            'pilgrim_id' => $_POST['pilgrim_id'],
            'trip_id' => $_POST['trip_id'],
            'participants' => $_POST['participants'],
            'total_price' => $_POST['total_price'],
            'deposit' => $_POST['deposit'],
            'payment_status' => $_POST['payment_status'],
            'notes' => $_POST['notes'],
            'status' => $_POST['status'],
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $db->save('reservations', $reservation_data, $reservation_id);
        $success_message = "رزرو با موفقیت ویرایش شد.";
        
    } elseif (isset($_GET['delete'])) {
        // حذف رزرو
        $reservation_id = $_GET['delete'];
        $db->delete('reservations', $reservation_id);
        $success_message = "رزرو با موفقیت حذف شد.";
        
    } elseif (isset($_GET['confirm'])) {
        // تأیید رزرو
        $reservation_id = $_GET['confirm'];
        $reservation = $db->get('reservations', $reservation_id);
        if ($reservation) {
            $reservation['status'] = 'confirmed';
            $reservation['confirmed_by'] = $current_user['name'];
            $reservation['confirmed_at'] = date('Y-m-d H:i:s');
            $db->save('reservations', $reservation, $reservation_id);
            $success_message = "رزرو با موفقیت تأیید شد.";
        }
    }
}

// دریافت همه رزروها
$reservations = $db->getAll('reservations');
$pilgrims = $db->getAll('pilgrims');
$trips = $db->getAll('trips');

// ترکیب اطلاعات برای نمایش بهتر
$reservation_details = [];
foreach ($reservations as $id => $reservation) {
    $pilgrim = $db->get('pilgrims', $reservation['pilgrim_id']);
    $trip = $db->get('trips', $reservation['trip_id']);
    
    $reservation_details[$id] = [
        'reservation' => $reservation,
        'pilgrim' => $pilgrim,
        'trip' => $trip
    ];
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت رزرواسیون - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    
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
        
        .table-responsive {
            background-color: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .table th {
            background-color: #2c5f2d;
            color: white;
            border: none;
        }
        
        .badge-pending {
            background-color: #ffc107;
            color: #000;
        }
        
        .badge-confirmed {
            background-color: #28a745;
        }
        
        .badge-cancelled {
            background-color: #dc3545;
        }
        
        .badge-paid {
            background-color: #17a2b8;
        }
        
        .badge-partial {
            background-color: #fd7e14;
        }
        
        .badge-unpaid {
            background-color: #6c757d;
        }
        
        .modal-header {
            background-color: #2c5f2d;
            color: white;
        }
        
        .btn-add {
            background-color: #2c5f2d;
            color: white;
        }
        
        .btn-add:hover {
            background-color: #1e3f1f;
            color: white;
        }
        
        .filter-buttons .btn {
            margin-left: 5px;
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
            <a href="reservations.php" class="active">
                <i class="fas fa-calendar-check me-2"></i> رزرواسیون
            </a>
            <a href="users.php">
                <i class="fas fa-user-cog me-2"></i> مدیریت کاربران
            </a>
            <a href="reports.php">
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
            <h4>مدیریت رزرواسیون</h4>
            <button class="btn btn-add" data-bs-toggle="modal" data-bs-target="#addReservationModal">
                <i class="fas fa-plus me-2"></i> افزودن رزرو جدید
            </button>
        </div>
        
        <!-- فیلترها -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="filter-buttons">
                            <a href="?status=all" class="btn btn-sm btn-outline-secondary">همه</a>
                            <a href="?status=pending" class="btn btn-sm btn-outline-warning">در انتظار</a>
                            <a href="?status=confirmed" class="btn btn-sm btn-outline-success">تأیید شده</a>
                            <a href="?status=cancelled" class="btn btn-sm btn-outline-danger">لغو شده</a>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="input-group">
                            <input type="text" class="form-control" id="searchInput" placeholder="جستجو...">
                            <button class="btn btn-outline-secondary" type="button">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- پیام‌های سیستم -->
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- جدول رزروها -->
        <div class="table-responsive">
            <table id="reservationsTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>زائر</th>
                        <th>تور</th>
                        <th>تاریخ رزرو</th>
                        <th>تعداد</th>
                        <th>مبلغ کل</th>
                        <th>وضعیت</th>
                        <th>پرداخت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($reservation_details)): ?>
                        <?php foreach($reservation_details as $id => $detail): 
                            $reservation = $detail['reservation'];
                            $pilgrim = $detail['pilgrim'];
                            $trip = $detail['trip'];
                        ?>
                            <tr>
                                <td><?php echo $id; ?></td>
                                <td>
                                    <?php if ($pilgrim): ?>
                                        <div><?php echo $pilgrim['full_name']; ?></div>
                                        <small class="text-muted"><?php echo $pilgrim['phone']; ?></small>
                                    <?php else: ?>
                                        <span class="text-danger">زائر یافت نشد</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($trip): ?>
                                        <div><?php echo $trip['title']; ?></div>
                                        <small class="text-muted"><?php echo $trip['date']; ?></small>
                                    <?php else: ?>
                                        <span class="text-danger">تور یافت نشد</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $reservation['created_at']; ?></td>
                                <td><?php echo $reservation['participants']; ?> نفر</td>
                                <td><?php echo number_format($reservation['total_price'] ?? 0); ?> تومان</td>
                                <td>
                                    <?php 
                                    $status = $reservation['status'] ?? 'pending';
                                    $badge_class = 'badge-pending';
                                    $status_text = 'در انتظار';
                                    
                                    if($status == 'confirmed') {
                                        $badge_class = 'badge-confirmed';
                                        $status_text = 'تأیید شده';
                                    } elseif($status == 'cancelled') {
                                        $badge_class = 'badge-cancelled';
                                        $status_text = 'لغو شده';
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    $payment_status = $reservation['payment_status'] ?? 'unpaid';
                                    $payment_badge_class = 'badge-unpaid';
                                    $payment_text = 'پرداخت نشده';
                                    
                                    if($payment_status == 'paid') {
                                        $payment_badge_class = 'badge-paid';
                                        $payment_text = 'پرداخت کامل';
                                    } elseif($payment_status == 'partial') {
                                        $payment_badge_class = 'badge-partial';
                                        $payment_text = 'پرداخت جزئی';
                                    }
                                    ?>
                                    <span class="badge <?php echo $payment_badge_class; ?>">
                                        <?php echo $payment_text; ?>
                                    </span>
                                    <?php if ($reservation['deposit'] ?? 0 > 0): ?>
                                        <br><small>پیش پرداخت: <?php echo number_format($reservation['deposit']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($status == 'pending'): ?>
                                        <a href="?confirm=<?php echo $id; ?>" 
                                           class="btn btn-sm btn-outline-success mb-1"
                                           title="تأیید رزرو">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-outline-primary mb-1" 
                                            onclick="editReservation(<?php echo $id; ?>)"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editReservationModal">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-info mb-1" 
                                            onclick="viewReservation(<?php echo $id; ?>)"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#viewReservationModal">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="?delete=<?php echo $id; ?>" 
                                       class="btn btn-sm btn-outline-danger mb-1"
                                       onclick="return confirm('آیا از حذف این رزرو مطمئن هستید؟')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4">
                                هیچ رزروی ثبت نشده است
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- مودال افزودن رزرو جدید -->
    <div class="modal fade" id="addReservationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">ثبت رزرو جدید</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="pilgrim_id" class="form-label">زائر *</label>
                                <select class="form-select" id="pilgrim_id" name="pilgrim_id" required>
                                    <option value="" selected disabled>انتخاب زائر</option>
                                    <?php foreach($pilgrims as $id => $pilgrim): ?>
                                        <option value="<?php echo $id; ?>">
                                            <?php echo $pilgrim['full_name']; ?> - <?php echo $pilgrim['national_code']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="trip_id" class="form-label">تور *</label>
                                <select class="form-select" id="trip_id" name="trip_id" required>
                                    <option value="" selected disabled>انتخاب تور</option>
                                    <?php foreach($trips as $id => $trip): 
                                        if(($trip['status'] ?? 'active') == 'active'): ?>
                                            <option value="<?php echo $id; ?>">
                                                <?php echo $trip['title']; ?> - <?php echo $trip['date']; ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="participants" class="form-label">تعداد نفرات *</label>
                                <input type="number" class="form-control" id="participants" name="participants" min="1" value="1" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="total_price" class="form-label">مبلغ کل (تومان) *</label>
                                <input type="number" class="form-control" id="total_price" name="total_price" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="deposit" class="form-label">پیش پرداخت (تومان)</label>
                                <input type="number" class="form-control" id="deposit" name="deposit" value="0">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="payment_status" class="form-label">وضعیت پرداخت *</label>
                                <select class="form-select" id="payment_status" name="payment_status" required>
                                    <option value="unpaid">پرداخت نشده</option>
                                    <option value="partial">پرداخت جزئی</option>
                                    <option value="paid">پرداخت کامل</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">وضعیت رزرو *</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="pending">در انتظار</option>
                                    <option value="confirmed">تأیید شده</option>
                                    <option value="cancelled">لغو شده</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="notes" class="form-label">توضیحات</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">لغو</button>
                        <button type="submit" name="add_reservation" class="btn btn-primary">ثبت رزرو</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- مودال ویرایش رزرو -->
    <div class="modal fade" id="editReservationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">ویرایش رزرو</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" id="edit_reservation_id" name="reservation_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_pilgrim_id" class="form-label">زائر *</label>
                                <select class="form-select" id="edit_pilgrim_id" name="pilgrim_id" required>
                                    <option value="" disabled>انتخاب زائر</option>
                                    <?php foreach($pilgrims as $id => $pilgrim): ?>
                                        <option value="<?php echo $id; ?>">
                                            <?php echo $pilgrim['full_name']; ?> - <?php echo $pilgrim['national_code']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_trip_id" class="form-label">تور *</label>
                                <select class="form-select" id="edit_trip_id" name="trip_id" required>
                                    <option value="" disabled>انتخاب تور</option>
                                    <?php foreach($trips as $id => $trip): ?>
                                        <option value="<?php echo $id; ?>">
                                            <?php echo $trip['title']; ?> - <?php echo $trip['date']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_participants" class="form-label">تعداد نفرات *</label>
                                <input type="number" class="form-control" id="edit_participants" name="participants" min="1" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_total_price" class="form-label">مبلغ کل (تومان) *</label>
                                <input type="number" class="form-control" id="edit_total_price" name="total_price" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_deposit" class="form-label">پیش پرداخت (تومان)</label>
                                <input type="number" class="form-control" id="edit_deposit" name="deposit">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_payment_status" class="form-label">وضعیت پرداخت *</label>
                                <select class="form-select" id="edit_payment_status" name="payment_status" required>
                                    <option value="unpaid">پرداخت نشده</option>
                                    <option value="partial">پرداخت جزئی</option>
                                    <option value="paid">پرداخت کامل</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_status" class="form-label">وضعیت رزرو *</label>
                                <select class="form-select" id="edit_status" name="status" required>
                                    <option value="pending">در انتظار</option>
                                    <option value="confirmed">تأیید شده</option>
                                    <option value="cancelled">لغو شده</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="edit_notes" class="form-label">توضیحات</label>
                                <textarea class="form-control" id="edit_notes" name="notes" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">لغو</button>
                        <button type="submit" name="edit_reservation" class="btn btn-primary">ذخیره تغییرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- مودال مشاهده رزرو -->
    <div class="modal fade" id="viewReservationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">مشاهده جزئیات رزرو</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="reservationDetails"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">بستن</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS و وابستگی‌ها -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // فعال کردن DataTable
        $(document).ready(function() {
            $('#reservationsTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fa.json'
                },
                order: [[0, 'desc']],
                pageLength: 25
            });
            
            // جستجوی سریع
            $('#searchInput').on('keyup', function() {
                $('#reservationsTable').DataTable().search(this.value).draw();
            });
        });
        
        // تابع ویرایش رزرو
        function editReservation(reservationId) {
            const reservations = <?php echo json_encode($reservations); ?>;
            const reservation = reservations[reservationId];
            
            if (reservation) {
                document.getElementById('edit_reservation_id').value = reservationId;
                document.getElementById('edit_pilgrim_id').value = reservation.pilgrim_id || '';
                document.getElementById('edit_trip_id').value = reservation.trip_id || '';
                document.getElementById('edit_participants').value = reservation.participants || 1;
                document.getElementById('edit_total_price').value = reservation.total_price || 0;
                document.getElementById('edit_deposit').value = reservation.deposit || 0;
                document.getElementById('edit_payment_status').value = reservation.payment_status || 'unpaid';
                document.getElementById('edit_status').value = reservation.status || 'pending';
                document.getElementById('edit_notes').value = reservation.notes || '';
            }
        }
        
        // تابع مشاهده رزرو
        function viewReservation(reservationId) {
            fetch('api.php?action=get_reservation&id=' + reservationId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const reservation = data.reservation;
                        const pilgrims = <?php echo json_encode($pilgrims); ?>;
                        const trips = <?php echo json_encode($trips); ?>;
                        
                        const pilgrim = pilgrims[reservation.pilgrim_id];
                        const trip = trips[reservation.trip_id];
                        
                        // متن وضعیت
                        const statusTexts = {
                            'pending': 'در انتظار',
                            'confirmed': 'تأیید شده',
                            'cancelled': 'لغو شده'
                        };
                        
                        const paymentTexts = {
                            'unpaid': 'پرداخت نشده',
                            'partial': 'پرداخت جزئی',
                            'paid': 'پرداخت کامل'
                        };
                        
                        const html = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h5>اطلاعات زائر</h5>
                                    <hr>
                                    ${pilgrim ? `
                                        <p><strong>نام کامل:</strong> ${pilgrim.full_name}</p>
                                        <p><strong>کد ملی:</strong> ${pilgrim.national_code}</p>
                                        <p><strong>شماره تماس:</strong> ${pilgrim.phone}</p>
                                        <p><strong>ایمیل:</strong> ${pilgrim.email || 'نامشخص'}</p>
                                    ` : '<p class="text-danger">اطلاعات زائر یافت نشد</p>'}
                                </div>
                                <div class="col-md-6">
                                    <h5>اطلاعات تور</h5>
                                    <hr>
                                    ${trip ? `
                                        <p><strong>عنوان تور:</strong> ${trip.title}</p>
                                        <p><strong>مقصد:</strong> ${trip.destination}</p>
                                        <p><strong>تاریخ حرکت:</strong> ${trip.date}</p>
                                        <p><strong>مدت:</strong> ${trip.duration} روز</p>
                                        <p><strong>قیمت پایه:</strong> ${new Intl.NumberFormat('fa-IR').format(trip.price)} تومان</p>
                                    ` : '<p class="text-danger">اطلاعات تور یافت نشد</p>'}
                                </div>
                                <div class="col-12 mt-4">
                                    <h5>اطلاعات رزرو</h5>
                                    <hr>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <p><strong>تعداد نفرات:</strong> ${reservation.participants}</p>
                                        </div>
                                        <div class="col-md-4">
                                            <p><strong>مبلغ کل:</strong> ${new Intl.NumberFormat('fa-IR').format(reservation.total_price || 0)} تومان</p>
                                        </div>
                                        <div class="col-md-4">
                                            <p><strong>پیش پرداخت:</strong> ${new Intl.NumberFormat('fa-IR').format(reservation.deposit || 0)} تومان</p>
                                        </div>
                                        <div class="col-md-4">
                                            <p><strong>وضعیت رزرو:</strong> 
                                                <span class="badge ${reservation.status === 'confirmed' ? 'bg-success' : reservation.status === 'cancelled' ? 'bg-danger' : 'bg-warning'}">
                                                    ${statusTexts[reservation.status] || reservation.status}
                                                </span>
                                            </p>
                                        </div>
                                        <div class="col-md-4">
                                            <p><strong>وضعیت پرداخت:</strong> 
                                                <span class="badge ${reservation.payment_status === 'paid' ? 'bg-info' : reservation.payment_status === 'partial' ? 'bg-warning' : 'bg-secondary'}">
                                                    ${paymentTexts[reservation.payment_status] || reservation.payment_status}
                                                </span>
                                            </p>
                                        </div>
                                        <div class="col-md-4">
                                            <p><strong>تاریخ رزرو:</strong> ${reservation.created_at}</p>
                                        </div>
                                        ${reservation.confirmed_at ? `
                                            <div class="col-md-4">
                                                <p><strong>تأیید شده توسط:</strong> ${reservation.confirmed_by || 'نامشخص'}</p>
                                            </div>
                                            <div class="col-md-4">
                                                <p><strong>تاریخ تأیید:</strong> ${reservation.confirmed_at}</p>
                                            </div>
                                        ` : ''}
                                        <div class="col-12">
                                            <p><strong>توضیحات:</strong><br>${reservation.notes || 'ندارد'}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        
                        document.getElementById('reservationDetails').innerHTML = html;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('reservationDetails').innerHTML = 
                        '<div class="alert alert-danger">خطا در دریافت اطلاعات رزرو</div>';
                });
        }
        
        // محاسبه خودکار مبلغ کل بر اساس تور و تعداد نفرات
        document.getElementById('trip_id').addEventListener('change', function() {
            const tripId = this.value;
            const participants = document.getElementById('participants').value;
            
            if (tripId && participants) {
                const trips = <?php echo json_encode($trips); ?>;
                const trip = trips[tripId];
                
                if (trip && trip.price) {
                    const totalPrice = trip.price * participants;
                    document.getElementById('total_price').value = totalPrice;
                }
            }
        });
        
        document.getElementById('participants').addEventListener('input', function() {
            const tripId = document.getElementById('trip_id').value;
            const participants = this.value;
            
            if (tripId && participants) {
                const trips = <?php echo json_encode($trips); ?>;
                const trip = trips[tripId];
                
                if (trip && trip.price) {
                    const totalPrice = trip.price * participants;
                    document.getElementById('total_price').value = totalPrice;
                }
            }
        });
    </script>
</body>
</html>