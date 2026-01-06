<?php
require_once 'config.php';

// بررسی لاگین
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$current_user = $db->get('users', $_SESSION['user_id']);

// فقط ادمین اصلی می‌تواند کاربران را مدیریت کند
if ($current_user['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// عملیات CRUD برای کاربران
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user'])) {
        // افزودن کاربر جدید
        $user_data = [
            'username' => $_POST['username'],
            'password' => password_hash($_POST['password'], PASSWORD_DEFAULT),
            'name' => $_POST['name'],
            'email' => $_POST['email'],
            'phone' => $_POST['phone'],
            'role' => $_POST['role'],
            'status' => $_POST['status'],
            'permissions' => json_encode($_POST['permissions'] ?? []),
            'created_at' => date('Y-m-d H:i:s'),
            'created_by' => $current_user['name']
        ];
        
        // بررسی تکراری نبودن نام کاربری
        $users = $db->getAll('users');
        $username_exists = false;
        foreach ($users as $user) {
            if ($user['username'] === $user_data['username']) {
                $username_exists = true;
                break;
            }
        }
        
        if ($username_exists) {
            $error_message = "نام کاربری قبلاً انتخاب شده است.";
        } else {
            $db->save('users', $user_data);
            $success_message = "کاربر جدید با موفقیت افزوده شد.";
        }
        
    } elseif (isset($_POST['edit_user'])) {
        // ویرایش کاربر
        $user_id = $_POST['user_id'];
        $user_data = [
            'name' => $_POST['name'],
            'email' => $_POST['email'],
            'phone' => $_POST['phone'],
            'role' => $_POST['role'],
            'status' => $_POST['status'],
            'permissions' => json_encode($_POST['permissions'] ?? []),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // اگر رمز عبور تغییر کرده
        if (!empty($_POST['password'])) {
            $user_data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }
        
        $db->save('users', $user_data, $user_id);
        $success_message = "اطلاعات کاربر با موفقیت ویرایش شد.";
        
    } elseif (isset($_GET['delete'])) {
        // حذف کاربر (به جز خود کاربر فعلی)
        $user_id = $_GET['delete'];
        if ($user_id != $_SESSION['user_id']) {
            $db->delete('users', $user_id);
            $success_message = "کاربر با موفقیت حذف شد.";
        } else {
            $error_message = "شما نمی‌توانید حساب خود را حذف کنید.";
        }
        
    } elseif (isset($_GET['toggle_status'])) {
        // تغییر وضعیت کاربر
        $user_id = $_GET['toggle_status'];
        $user = $db->get('users', $user_id);
        if ($user && $user_id != $_SESSION['user_id']) {
            $user['status'] = $user['status'] === 'active' ? 'inactive' : 'active';
            $db->save('users', $user, $user_id);
            $success_message = "وضعیت کاربر با موفقیت تغییر کرد.";
        }
    }
}

// دریافت همه کاربران
$users = $db->getAll('users');

// تعریف نقش‌ها و مجوزها
$roles = [
    'admin' => 'مدیر سیستم',
    'manager' => 'مدیر',
    'operator' => 'اپراتور',
    'viewer' => 'ناظر'
];

$permissions = [
    'trips_manage' => 'مدیریت تورها',
    'pilgrims_manage' => 'مدیریت زائران',
    'reservations_manage' => 'مدیریت رزرواسیون',
    'reports_view' => 'مشاهده گزارشات',
    'users_view' => 'مشاهده کاربران',
    'settings_manage' => 'مدیریت تنظیمات'
];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت کاربران - <?php echo SITE_NAME; ?></title>
    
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
        
        .badge-admin {
            background-color: #dc3545;
        }
        
        .badge-manager {
            background-color: #fd7e14;
        }
        
        .badge-operator {
            background-color: #20c997;
        }
        
        .badge-viewer {
            background-color: #6c757d;
        }
        
        .badge-active {
            background-color: #28a745;
        }
        
        .badge-inactive {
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
        
        .permissions-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 10px;
        }
        
        .permission-item {
            display: flex;
            align-items: center;
            gap: 5px;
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
            <a href="users.php" class="active">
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
            <h4>مدیریت کاربران سیستم</h4>
            <button class="btn btn-add" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fas fa-user-plus me-2"></i> افزودن کاربر جدید
            </button>
        </div>
        
        <!-- پیام‌های سیستم -->
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- جدول کاربران -->
        <div class="table-responsive">
            <table id="usersTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>کاربر</th>
                        <th>نام کاربری</th>
                        <th>ایمیل</th>
                        <th>نقش</th>
                        <th>وضعیت</th>
                        <th>تاریخ ایجاد</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php foreach($users as $id => $user): ?>
                            <tr>
                                <td><?php echo $id; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar me-2">
                                            <?php echo mb_substr($user['name'], 0, 1, 'UTF-8'); ?>
                                        </div>
                                        <div>
                                            <div><?php echo $user['name']; ?></div>
                                            <small class="text-muted"><?php echo $user['phone'] ?? ''; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo $user['username']; ?></td>
                                <td><?php echo $user['email']; ?></td>
                                <td>
                                    <?php 
                                    $role = $user['role'] ?? 'viewer';
                                    $role_text = $roles[$role] ?? $role;
                                    $badge_class = 'badge-' . $role;
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $role_text; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    $status = $user['status'] ?? 'active';
                                    $status_text = $status === 'active' ? 'فعال' : 'غیرفعال';
                                    $badge_class = $status === 'active' ? 'badge-active' : 'badge-inactive';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td><?php echo $user['created_at']; ?></td>
                                <td>
                                    <?php if ($id != $_SESSION['user_id']): ?>
                                        <a href="?toggle_status=<?php echo $id; ?>" 
                                           class="btn btn-sm <?php echo $status === 'active' ? 'btn-outline-warning' : 'btn-outline-success'; ?> mb-1"
                                           title="<?php echo $status === 'active' ? 'غیرفعال کردن' : 'فعال کردن'; ?>">
                                            <i class="fas <?php echo $status === 'active' ? 'fa-user-slash' : 'fa-user-check'; ?>"></i>
                                        </a>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-outline-primary mb-1" 
                                            onclick="editUser(<?php echo $id; ?>)"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editUserModal">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-info mb-1" 
                                            onclick="viewUser(<?php echo $id; ?>)"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#viewUserModal">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($id != $_SESSION['user_id']): ?>
                                        <a href="?delete=<?php echo $id; ?>" 
                                           class="btn btn-sm btn-outline-danger mb-1"
                                           onclick="return confirm('آیا از حذف این کاربر مطمئن هستید؟')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                هیچ کاربری ثبت نشده است
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- مودال افزودن کاربر جدید -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">افزودن کاربر جدید</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">نام کامل *</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">نام کاربری *</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                                <small class="text-muted">برای ورود به سیستم استفاده می‌شود</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">رمز عبور *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <small class="text-muted">حداقل ۶ کاراکتر</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">تکرار رمز عبور *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">ایمیل *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">شماره تماس</label>
                                <input type="tel" class="form-control" id="phone" name="phone">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label">نقش کاربری *</label>
                                <select class="form-select" id="role" name="role" required>
                                    <?php foreach($roles as $key => $value): ?>
                                        <option value="<?php echo $key; ?>"><?php echo $value; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">وضعیت *</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="active" selected>فعال</option>
                                    <option value="inactive">غیرفعال</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">مجوزهای دسترسی</label>
                                <div class="permissions-grid">
                                    <?php foreach($permissions as $key => $value): ?>
                                        <div class="permission-item">
                                            <input type="checkbox" id="perm_<?php echo $key; ?>" 
                                                   name="permissions[]" value="<?php echo $key; ?>">
                                            <label for="perm_<?php echo $key; ?>" class="form-check-label">
                                                <?php echo $value; ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">لغو</button>
                        <button type="submit" name="add_user" class="btn btn-primary">ذخیره کاربر</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- مودال ویرایش کاربر -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">ویرایش اطلاعات کاربر</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" id="edit_user_id" name="user_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_name" class="form-label">نام کامل *</label>
                                <input type="text" class="form-control" id="edit_name" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_email" class="form-label">ایمیل *</label>
                                <input type="email" class="form-control" id="edit_email" name="email" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_phone" class="form-label">شماره تماس</label>
                                <input type="tel" class="form-control" id="edit_phone" name="phone">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_password" class="form-label">رمز عبور جدید</label>
                                <input type="password" class="form-control" id="edit_password" name="password">
                                <small class="text-muted">در صورت عدم تغییر خالی بگذارید</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_role" class="form-label">نقش کاربری *</label>
                                <select class="form-select" id="edit_role" name="role" required>
                                    <?php foreach($roles as $key => $value): ?>
                                        <option value="<?php echo $key; ?>"><?php echo $value; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_status" class="form-label">وضعیت *</label>
                                <select class="form-select" id="edit_status" name="status" required>
                                    <option value="active">فعال</option>
                                    <option value="inactive">غیرفعال</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">مجوزهای دسترسی</label>
                                <div class="permissions-grid" id="edit_permissions">
                                    <?php foreach($permissions as $key => $value): ?>
                                        <div class="permission-item">
                                            <input type="checkbox" id="edit_perm_<?php echo $key; ?>" 
                                                   name="permissions[]" value="<?php echo $key; ?>">
                                            <label for="edit_perm_<?php echo $key; ?>" class="form-check-label">
                                                <?php echo $value; ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">لغو</button>
                        <button type="submit" name="edit_user" class="btn btn-primary">ذخیره تغییرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- مودال مشاهده کاربر -->
    <div class="modal fade" id="viewUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">مشاهده اطلاعات کاربر</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="userDetails"></div>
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
            $('#usersTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fa.json'
                },
                order: [[0, 'desc']]
            });
        });
        
        // تابع ویرایش کاربر
        function editUser(userId) {
            fetch('api.php?action=get_user&id=' + userId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const user = data.user;
                        
                        document.getElementById('edit_user_id').value = userId;
                        document.getElementById('edit_name').value = user.name;
                        document.getElementById('edit_email').value = user.email;
                        document.getElementById('edit_phone').value = user.phone || '';
                        document.getElementById('edit_role').value = user.role || 'viewer';
                        document.getElementById('edit_status').value = user.status || 'active';
                        
                        // تنظیم مجوزها
                        const permissions = user.permissions ? JSON.parse(user.permissions) : [];
                        document.querySelectorAll('#edit_permissions input[type="checkbox"]').forEach(checkbox => {
                            checkbox.checked = permissions.includes(checkbox.value);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    const users = <?php echo json_encode($users); ?>;
                    const user = users[userId];
                    
                    if (user) {
                        document.getElementById('edit_user_id').value = userId;
                        document.getElementById('edit_name').value = user.name;
                        document.getElementById('edit_email').value = user.email;
                        document.getElementById('edit_phone').value = user.phone || '';
                        document.getElementById('edit_role').value = user.role || 'viewer';
                        document.getElementById('edit_status').value = user.status || 'active';
                        
                        // تنظیم مجوزها
                        const permissions = user.permissions ? JSON.parse(user.permissions) : [];
                        document.querySelectorAll('#edit_permissions input[type="checkbox"]').forEach(checkbox => {
                            checkbox.checked = permissions.includes(checkbox.value);
                        });
                    }
                });
        }
        
        // تابع مشاهده کاربر
        function viewUser(userId) {
            const users = <?php echo json_encode($users); ?>;
            const roles = <?php echo json_encode($roles); ?>;
            const permissions = <?php echo json_encode($permissions); ?>;
            
            const user = users[userId];
            
            if (user) {
                const roleText = roles[user.role] || user.role;
                const statusText = user.status === 'active' ? 'فعال' : 'غیرفعال';
                const statusClass = user.status === 'active' ? 'badge-active' : 'badge-inactive';
                
                let permissionsHtml = '';
                if (user.permissions) {
                    const userPermissions = JSON.parse(user.permissions);
                    permissionsHtml = '<div class="permissions-grid">';
                    Object.keys(permissions).forEach(key => {
                        const hasPermission = userPermissions.includes(key);
                        permissionsHtml += `
                            <div class="permission-item">
                                <i class="fas ${hasPermission ? 'fa-check text-success' : 'fa-times text-danger'}"></i>
                                <span>${permissions[key]}</span>
                            </div>
                        `;
                    });
                    permissionsHtml += '</div>';
                }
                
                const html = `
                    <div class="row">
                        <div class="col-md-3 text-center">
                            <div class="avatar mx-auto mb-3" style="width: 100px; height: 100px; font-size: 2.5rem;">
                                ${user.name.charAt(0)}
                            </div>
                            <h5>${user.name}</h5>
                            <div class="mt-2">
                                <span class="badge ${statusClass}">${statusText}</span>
                                <span class="badge badge-${user.role}">${roleText}</span>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <strong>نام کاربری:</strong> ${user.username}
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>ایمیل:</strong> ${user.email}
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>شماره تماس:</strong> ${user.phone || 'ثبت نشده'}
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>تاریخ ایجاد:</strong> ${user.created_at}
                                </div>
                                ${user.created_by ? `
                                    <div class="col-md-6 mb-2">
                                        <strong>ایجاد شده توسط:</strong> ${user.created_by}
                                    </div>
                                ` : ''}
                                ${user.updated_at ? `
                                    <div class="col-md-6 mb-2">
                                        <strong>آخرین ویرایش:</strong> ${user.updated_at}
                                    </div>
                                ` : ''}
                                <div class="col-12 mt-3">
                                    <strong>مجوزهای دسترسی:</strong>
                                    ${permissionsHtml || '<p class="text-muted">بدون مجوز خاص</p>'}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                document.getElementById('userDetails').innerHTML = html;
            }
        }
        
        // اعتبارسنجی رمز عبور در فرم افزودن کاربر
        document.getElementById('addUserModal').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password.length < 6) {
                alert('رمز عبور باید حداقل ۶ کاراکتر باشد.');
                e.preventDefault();
                return false;
            }
            
            if (password !== confirmPassword) {
                alert('رمز عبور و تکرار آن مطابقت ندارند.');
                e.preventDefault();
                return false;
            }
            
            return true;
        });
        
        // اعتبارسنجی رمز عبور در فرم ویرایش کاربر
        document.getElementById('editUserModal').addEventListener('submit', function(e) {
            const password = document.getElementById('edit_password').value;
            
            if (password && password.length < 6) {
                alert('رمز عبور باید حداقل ۶ کاراکتر باشد.');
                e.preventDefault();
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>