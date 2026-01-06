<?php
require_once 'config.php';

// بررسی لاگین
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$current_user = $db->get('users', $_SESSION['user_id']);

// عملیات CRUD برای تورها
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_trip'])) {
        // افزودن تور جدید
        $trip_data = [
            'title' => $_POST['title'],
            'destination' => $_POST['destination'],
            'date' => $_POST['date'],
            'duration' => $_POST['duration'],
            'price' => $_POST['price'],
            'capacity' => $_POST['capacity'],
            'description' => $_POST['description'],
            'image' => $_POST['image'],
            'status' => $_POST['status'],
            'created_by' => $current_user['name'],
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $db->save('trips', $trip_data);
        $success_message = "تور جدید با موفقیت افزوده شد.";
        
    } elseif (isset($_POST['edit_trip'])) {
        // ویرایش تور
        $trip_id = $_POST['trip_id'];
        $trip_data = [
            'title' => $_POST['title'],
            'destination' => $_POST['destination'],
            'date' => $_POST['date'],
            'duration' => $_POST['duration'],
            'price' => $_POST['price'],
            'capacity' => $_POST['capacity'],
            'description' => $_POST['description'],
            'image' => $_POST['image'],
            'status' => $_POST['status'],
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $db->save('trips', $trip_data, $trip_id);
        $success_message = "تور با موفقیت ویرایش شد.";
        
    } elseif (isset($_GET['delete'])) {
        // حذف تور
        $trip_id = $_GET['delete'];
        $db->delete('trips', $trip_id);
        $success_message = "تور با موفقیت حذف شد.";
    }
}

// دریافت همه تورها
$trips = $db->getAll('trips');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت تورها - <?php echo SITE_NAME; ?></title>
    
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
        
        .badge-active {
            background-color: #28a745;
        }
        
        .badge-inactive {
            background-color: #6c757d;
        }
        
        .badge-full {
            background-color: #dc3545;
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
            <a href="trips.php" class="active">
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
            <h4>مدیریت تورهای زیارتی</h4>
            <button class="btn btn-add" data-bs-toggle="modal" data-bs-target="#addTripModal">
                <i class="fas fa-plus me-2"></i> افزودن تور جدید
            </button>
        </div>
        
        <!-- پیام‌های سیستم -->
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- جدول تورها -->
        <div class="table-responsive">
            <table id="tripsTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>عنوان تور</th>
                        <th>مقصد</th>
                        <th>تاریخ</th>
                        <th>مدت</th>
                        <th>قیمت</th>
                        <th>ظرفیت</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($trips)): ?>
                        <?php foreach($trips as $id => $trip): ?>
                            <tr>
                                <td><?php echo $id; ?></td>
                                <td><?php echo $trip['title']; ?></td>
                                <td>
                                    <?php 
                                    $destinations = [
                                        'mashhad' => 'مشهد مقدس',
                                        'karbala' => 'کربلا و نجف',
                                        'sham' => 'سوریه (شام)',
                                        'other' => 'سایر'
                                    ];
                                    echo $destinations[$trip['destination']] ?? $trip['destination'];
                                    ?>
                                </td>
                                <td><?php echo $trip['date']; ?></td>
                                <td><?php echo $trip['duration']; ?> روز</td>
                                <td><?php echo number_format($trip['price']); ?> تومان</td>
                                <td>
                                    <?php 
                                    // محاسبه تعداد رزروهای این تور
                                    $reservations = $db->getAll('reservations');
                                    $trip_reservations = 0;
                                    foreach($reservations as $res) {
                                        if(isset($res['trip_id']) && $res['trip_id'] == $id) {
                                            $trip_reservations++;
                                        }
                                    }
                                    echo $trip_reservations . ' / ' . $trip['capacity'];
                                    ?>
                                </td>
                                <td>
                                    <?php 
                                    $status = $trip['status'] ?? 'active';
                                    $badge_class = 'success';
                                    $status_text = 'فعال';
                                    
                                    if($status == 'inactive') {
                                        $badge_class = 'secondary';
                                        $status_text = 'غیرفعال';
                                    } elseif($trip_reservations >= $trip['capacity']) {
                                        $badge_class = 'danger';
                                        $status_text = 'تکمیل';
                                    }
                                    ?>
                                    <span class="badge bg-<?php echo $badge_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="editTrip(<?php echo $id; ?>)"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editTripModal">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-info" 
                                            onclick="viewTrip(<?php echo $id; ?>)"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#viewTripModal">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="?delete=<?php echo $id; ?>" 
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('آیا از حذف این تور مطمئن هستید؟')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4">
                                هیچ توری ثبت نشده است
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- مودال افزودن تور جدید -->
    <div class="modal fade" id="addTripModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">افزودن تور جدید</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="title" class="form-label">عنوان تور *</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="destination" class="form-label">مقصد *</label>
                                <select class="form-select" id="destination" name="destination" required>
                                    <option value="mashhad">مشهد مقدس</option>
                                    <option value="karbala">کربلا و نجف</option>
                                    <option value="sham">سوریه (شام)</option>
                                    <option value="other">سایر مقاصد</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="date" class="form-label">تاریخ حرکت *</label>
                                <input type="date" class="form-control" id="date" name="date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="duration" class="form-label">مدت تور (روز) *</label>
                                <input type="number" class="form-control" id="duration" name="duration" min="1" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="price" class="form-label">قیمت (تومان) *</label>
                                <input type="number" class="form-control" id="price" name="price" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="capacity" class="form-label">ظرفیت *</label>
                                <input type="number" class="form-control" id="capacity" name="capacity" min="1" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">وضعیت *</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="active" selected>فعال</option>
                                    <option value="inactive">غیرفعال</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="image" class="form-label">آدرس تصویر</label>
                                <input type="text" class="form-control" id="image" name="image" 
                                       placeholder="https://example.com/image.jpg">
                            </div>
                            <div class="col-12 mb-3">
                                <label for="description" class="form-label">توضیحات</label>
                                <textarea class="form-control" id="description" name="description" rows="4"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">لغو</button>
                        <button type="submit" name="add_trip" class="btn btn-primary">ذخیره تور</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- مودال ویرایش تور -->
    <div class="modal fade" id="editTripModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">ویرایش تور</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" id="edit_trip_id" name="trip_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_title" class="form-label">عنوان تور *</label>
                                <input type="text" class="form-control" id="edit_title" name="title" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_destination" class="form-label">مقصد *</label>
                                <select class="form-select" id="edit_destination" name="destination" required>
                                    <option value="mashhad">مشهد مقدس</option>
                                    <option value="karbala">کربلا و نجف</option>
                                    <option value="sham">سوریه (شام)</option>
                                    <option value="other">سایر مقاصد</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_date" class="form-label">تاریخ حرکت *</label>
                                <input type="date" class="form-control" id="edit_date" name="date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_duration" class="form-label">مدت تور (روز) *</label>
                                <input type="number" class="form-control" id="edit_duration" name="duration" min="1" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_price" class="form-label">قیمت (تومان) *</label>
                                <input type="number" class="form-control" id="edit_price" name="price" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_capacity" class="form-label">ظرفیت *</label>
                                <input type="number" class="form-control" id="edit_capacity" name="capacity" min="1" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_status" class="form-label">وضعیت *</label>
                                <select class="form-select" id="edit_status" name="status" required>
                                    <option value="active">فعال</option>
                                    <option value="inactive">غیرفعال</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_image" class="form-label">آدرس تصویر</label>
                                <input type="text" class="form-control" id="edit_image" name="image">
                            </div>
                            <div class="col-12 mb-3">
                                <label for="edit_description" class="form-label">توضیحات</label>
                                <textarea class="form-control" id="edit_description" name="description" rows="4"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">لغو</button>
                        <button type="submit" name="edit_trip" class="btn btn-primary">ذخیره تغییرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- مودال مشاهده تور -->
    <div class="modal fade" id="viewTripModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">مشاهده جزئیات تور</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="tripDetails"></div>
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
            $('#tripsTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fa.json'
                },
                order: [[0, 'desc']]
            });
        });
        
        // تابع ویرایش تور
        function editTrip(tripId) {
            // در اینجا باید اطلاعات تور از سرور دریافت شود
            // برای نمونه از AJAX استفاده می‌کنیم
            fetch('api.php?action=get_trip&id=' + tripId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const trip = data.trip;
                        document.getElementById('edit_trip_id').value = tripId;
                        document.getElementById('edit_title').value = trip.title;
                        document.getElementById('edit_destination').value = trip.destination;
                        document.getElementById('edit_date').value = trip.date;
                        document.getElementById('edit_duration').value = trip.duration;
                        document.getElementById('edit_price').value = trip.price;
                        document.getElementById('edit_capacity').value = trip.capacity;
                        document.getElementById('edit_status').value = trip.status;
                        document.getElementById('edit_image').value = trip.image || '';
                        document.getElementById('edit_description').value = trip.description || '';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    // برای نمونه، از داده‌های ثابت استفاده می‌کنیم
                    const trips = <?php echo json_encode($trips); ?>;
                    const trip = trips[tripId];
                    if (trip) {
                        document.getElementById('edit_trip_id').value = tripId;
                        document.getElementById('edit_title').value = trip.title;
                        document.getElementById('edit_destination').value = trip.destination;
                        document.getElementById('edit_date').value = trip.date;
                        document.getElementById('edit_duration').value = trip.duration;
                        document.getElementById('edit_price').value = trip.price;
                        document.getElementById('edit_capacity').value = trip.capacity;
                        document.getElementById('edit_status').value = trip.status || 'active';
                        document.getElementById('edit_image').value = trip.image || '';
                        document.getElementById('edit_description').value = trip.description || '';
                    }
                });
        }
        
        // تابع مشاهده تور
        function viewTrip(tripId) {
            // در اینجا باید اطلاعات تور از سرور دریافت شود
            const trips = <?php echo json_encode($trips); ?>;
            const trip = trips[tripId];
            
            if (trip) {
                const destinations = {
                    'mashhad': 'مشهد مقدس',
                    'karbala': 'کربلا و نجف',
                    'sham': 'سوریه (شام)',
                    'other': 'سایر مقاصد'
                };
                
                const statusText = trip.status === 'active' ? 'فعال' : 'غیرفعال';
                
                const html = `
                    <div class="row">
                        <div class="col-md-4">
                            <img src="${trip.image || 'https://via.placeholder.com/300x200?text=تور+زیارتی'}" 
                                 class="img-fluid rounded" alt="${trip.title}">
                        </div>
                        <div class="col-md-8">
                            <h4>${trip.title}</h4>
                            <hr>
                            <p><strong>مقصد:</strong> ${destinations[trip.destination] || trip.destination}</p>
                            <p><strong>تاریخ حرکت:</strong> ${trip.date}</p>
                            <p><strong>مدت تور:</strong> ${trip.duration} روز</p>
                            <p><strong>قیمت:</strong> ${new Intl.NumberFormat('fa-IR').format(trip.price)} تومان</p>
                            <p><strong>ظرفیت:</strong> ${trip.capacity} نفر</p>
                            <p><strong>وضعیت:</strong> <span class="badge ${trip.status === 'active' ? 'bg-success' : 'bg-secondary'}">${statusText}</span></p>
                            <p><strong>توضیحات:</strong></p>
                            <p>${trip.description || 'بدون توضیحات'}</p>
                            <p class="text-muted small">
                                <strong>ایجاد شده توسط:</strong> ${trip.created_by || 'نامشخص'} در تاریخ ${trip.created_at || 'نامشخص'}
                            </p>
                        </div>
                    </div>
                `;
                
                document.getElementById('tripDetails').innerHTML = html;
            }
        }
        
        // تنظیم تاریخ پیش‌فرض برای فرم افزودن
        document.getElementById('date').valueAsDate = new Date();
    </script>
</body>
</html>