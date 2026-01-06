<?php
require_once 'config.php';

// بررسی لاگین
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$current_user = $db->get('users', $_SESSION['user_id']);

// عملیات CRUD برای زائران
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_pilgrim'])) {
        // افزودن زائر جدید
        $pilgrim_data = [
            'full_name' => $_POST['full_name'],
            'national_code' => $_POST['national_code'],
            'phone' => $_POST['phone'],
            'email' => $_POST['email'],
            'address' => $_POST['address'],
            'birth_date' => $_POST['birth_date'],
            'gender' => $_POST['gender'],
            'emergency_contact' => $_POST['emergency_contact'],
            'medical_notes' => $_POST['medical_notes'],
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $db->save('pilgrims', $pilgrim_data);
        $success_message = "زائر جدید با موفقیت افزوده شد.";
        
    } elseif (isset($_POST['edit_pilgrim'])) {
        // ویرایش زائر
        $pilgrim_id = $_POST['pilgrim_id'];
        $pilgrim_data = [
            'full_name' => $_POST['full_name'],
            'national_code' => $_POST['national_code'],
            'phone' => $_POST['phone'],
            'email' => $_POST['email'],
            'address' => $_POST['address'],
            'birth_date' => $_POST['birth_date'],
            'gender' => $_POST['gender'],
            'emergency_contact' => $_POST['emergency_contact'],
            'medical_notes' => $_POST['medical_notes'],
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $db->save('pilgrims', $pilgrim_data, $pilgrim_id);
        $success_message = "اطلاعات زائر با موفقیت ویرایش شد.";
        
    } elseif (isset($_GET['delete'])) {
        // حذف زائر
        $pilgrim_id = $_GET['delete'];
        $db->delete('pilgrims', $pilgrim_id);
        $success_message = "زائر با موفقیت حذف شد.";
    }
}

// دریافت همه زائران
$pilgrims = $db->getAll('pilgrims');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت زائران - <?php echo SITE_NAME; ?></title>
    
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
        
        .badge-male {
            background-color: #0d6efd;
        }
        
        .badge-female {
            background-color: #fd7e14;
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
        
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #2c5f2d;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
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
            <a href="pilgrims.php" class="active">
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
            <h4>مدیریت زائران</h4>
            <button class="btn btn-add" data-bs-toggle="modal" data-bs-target="#addPilgrimModal">
                <i class="fas fa-user-plus me-2"></i> افزودن زائر جدید
            </button>
        </div>
        
        <!-- پیام‌های سیستم -->
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- جدول زائران -->
        <div class="table-responsive">
            <table id="pilgrimsTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>زائر</th>
                        <th>کدملی</th>
                        <th>تماس</th>
                        <th>تاریخ تولد</th>
                        <th>جنسیت</th>
                        <th>تاریخ ثبت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($pilgrims)): ?>
                        <?php foreach($pilgrims as $id => $pilgrim): ?>
                            <tr>
                                <td><?php echo $id; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar me-2">
                                            <?php echo mb_substr($pilgrim['full_name'], 0, 1, 'UTF-8'); ?>
                                        </div>
                                        <div>
                                            <div><?php echo $pilgrim['full_name']; ?></div>
                                            <small class="text-muted"><?php echo $pilgrim['email'] ?? ''; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo $pilgrim['national_code']; ?></td>
                                <td>
                                    <div><?php echo $pilgrim['phone']; ?></div>
                                    <small class="text-muted"><?php echo $pilgrim['emergency_contact'] ?? ''; ?></small>
                                </td>
                                <td><?php echo $pilgrim['birth_date'] ?? 'نامشخص'; ?></td>
                                <td>
                                    <?php 
                                    $gender = $pilgrim['gender'] ?? 'male';
                                    $gender_text = $gender === 'male' ? 'آقا' : 'خانم';
                                    $badge_class = $gender === 'male' ? 'badge-male' : 'badge-female';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $gender_text; ?>
                                    </span>
                                </td>
                                <td><?php echo $pilgrim['created_at']; ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="editPilgrim(<?php echo $id; ?>)"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editPilgrimModal">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-info" 
                                            onclick="viewPilgrim(<?php echo $id; ?>)"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#viewPilgrimModal">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="?delete=<?php echo $id; ?>" 
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('آیا از حذف این زائر مطمئن هستید؟')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                هیچ زائری ثبت نشده است
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- مودال افزودن زائر جدید -->
    <div class="modal fade" id="addPilgrimModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">افزودن زائر جدید</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">نام کامل *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="national_code" class="form-label">کد ملی *</label>
                                <input type="text" class="form-control" id="national_code" name="national_code" 
                                       pattern="\d{10}" title="کد ملی باید 10 رقم باشد" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">شماره تماس *</label>
                                <input type="tel" class="form-control" id="phone" name="phone" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">ایمیل</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="birth_date" class="form-label">تاریخ تولد</label>
                                <input type="date" class="form-control" id="birth_date" name="birth_date">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="gender" class="form-label">جنسیت</label>
                                <select class="form-select" id="gender" name="gender">
                                    <option value="male">آقا</option>
                                    <option value="female">خانم</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="address" class="form-label">آدرس</label>
                                <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="emergency_contact" class="form-label">تماس اضطراری</label>
                                <input type="text" class="form-control" id="emergency_contact" name="emergency_contact">
                            </div>
                            <div class="col-12 mb-3">
                                <label for="medical_notes" class="form-label">توضیحات پزشکی</label>
                                <textarea class="form-control" id="medical_notes" name="medical_notes" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">لغو</button>
                        <button type="submit" name="add_pilgrim" class="btn btn-primary">ذخیره زائر</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- مودال ویرایش زائر -->
    <div class="modal fade" id="editPilgrimModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">ویرایش اطلاعات زائر</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" id="edit_pilgrim_id" name="pilgrim_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_full_name" class="form-label">نام کامل *</label>
                                <input type="text" class="form-control" id="edit_full_name" name="full_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_national_code" class="form-label">کد ملی *</label>
                                <input type="text" class="form-control" id="edit_national_code" name="national_code" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_phone" class="form-label">شماره تماس *</label>
                                <input type="tel" class="form-control" id="edit_phone" name="phone" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_email" class="form-label">ایمیل</label>
                                <input type="email" class="form-control" id="edit_email" name="email">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_birth_date" class="form-label">تاریخ تولد</label>
                                <input type="date" class="form-control" id="edit_birth_date" name="birth_date">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_gender" class="form-label">جنسیت</label>
                                <select class="form-select" id="edit_gender" name="gender">
                                    <option value="male">آقا</option>
                                    <option value="female">خانم</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="edit_address" class="form-label">آدرس</label>
                                <textarea class="form-control" id="edit_address" name="address" rows="2"></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_emergency_contact" class="form-label">تماس اضطراری</label>
                                <input type="text" class="form-control" id="edit_emergency_contact" name="emergency_contact">
                            </div>
                            <div class="col-12 mb-3">
                                <label for="edit_medical_notes" class="form-label">توضیحات پزشکی</label>
                                <textarea class="form-control" id="edit_medical_notes" name="medical_notes" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">لغو</button>
                        <button type="submit" name="edit_pilgrim" class="btn btn-primary">ذخیره تغییرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- مودال مشاهده زائر -->
    <div class="modal fade" id="viewPilgrimModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">مشاهده اطلاعات زائر</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="pilgrimDetails"></div>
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
            $('#pilgrimsTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fa.json'
                },
                order: [[0, 'desc']]
            });
        });
        
        // تابع ویرایش زائر
        function editPilgrim(pilgrimId) {
            const pilgrims = <?php echo json_encode($pilgrims); ?>;
            const pilgrim = pilgrims[pilgrimId];
            
            if (pilgrim) {
                document.getElementById('edit_pilgrim_id').value = pilgrimId;
                document.getElementById('edit_full_name').value = pilgrim.full_name;
                document.getElementById('edit_national_code').value = pilgrim.national_code;
                document.getElementById('edit_phone').value = pilgrim.phone;
                document.getElementById('edit_email').value = pilgrim.email || '';
                document.getElementById('edit_birth_date').value = pilgrim.birth_date || '';
                document.getElementById('edit_gender').value = pilgrim.gender || 'male';
                document.getElementById('edit_address').value = pilgrim.address || '';
                document.getElementById('edit_emergency_contact').value = pilgrim.emergency_contact || '';
                document.getElementById('edit_medical_notes').value = pilgrim.medical_notes || '';
            }
        }
        
        // تابع مشاهده زائر
        function viewPilgrim(pilgrimId) {
            const pilgrims = <?php echo json_encode($pilgrims); ?>;
            const pilgrim = pilgrims[pilgrimId];
            
            if (pilgrim) {
                const genderText = pilgrim.gender === 'male' ? 'آقا' : 'خانم';
                const genderClass = pilgrim.gender === 'male' ? 'badge-male' : 'badge-female';
                
                const html = `
                    <div class="row">
                        <div class="col-md-3 text-center">
                            <div class="avatar mx-auto mb-3" style="width: 100px; height: 100px; font-size: 2rem;">
                                ${pilgrim.full_name.charAt(0)}
                            </div>
                            <h5>${pilgrim.full_name}</h5>
                            <span class="badge ${genderClass}">${genderText}</span>
                        </div>
                        <div class="col-md-9">
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <strong>کد ملی:</strong> ${pilgrim.national_code}
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>تاریخ تولد:</strong> ${pilgrim.birth_date || 'نامشخص'}
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>شماره تماس:</strong> ${pilgrim.phone}
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>ایمیل:</strong> ${pilgrim.email || 'نامشخص'}
                                </div>
                                <div class="col-12 mb-2">
                                    <strong>آدرس:</strong><br>${pilgrim.address || 'ثبت نشده'}
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>تماس اضطراری:</strong><br>${pilgrim.emergency_contact || 'ثبت نشده'}
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>تاریخ ثبت:</strong><br>${pilgrim.created_at}
                                </div>
                                <div class="col-12 mb-2">
                                    <strong>توضیحات پزشکی:</strong><br>${pilgrim.medical_notes || 'ندارد'}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                document.getElementById('pilgrimDetails').innerHTML = html;
            }
        }
        
        // تنظیم تاریخ تولد پیش‌فرض (حداقل 18 سال قبل)
        const birthDateInput = document.getElementById('birth_date');
        const today = new Date();
        const minDate = new Date(today.getFullYear() - 18, today.getMonth(), today.getDate());
        birthDateInput.max = minDate.toISOString().split('T')[0];
    </script>
</body>
</html>