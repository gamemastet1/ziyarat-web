<?php
require_once 'config.php';

header('Content-Type: application/json');

// بررسی لاگین برای APIهای مدیریتی
function require_auth() {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'دسترسی غیرمجاز']);
        exit;
    }
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_trip':
        require_auth();
        $id = $_GET['id'] ?? 0;
        $trip = $db->get('trips', $id);
        
        if ($trip) {
            echo json_encode([
                'success' => true,
                'trip' => $trip
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'تور یافت نشد'
            ]);
        }
        break;
        
    case 'get_pilgrim':
        require_auth();
        $id = $_GET['id'] ?? 0;
        $pilgrim = $db->get('pilgrims', $id);
        
        if ($pilgrim) {
            echo json_encode([
                'success' => true,
                'pilgrim' => $pilgrim
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'زائر یافت نشد'
            ]);
        }
        break;
        
    case 'get_reservation':
        require_auth();
        $id = $_GET['id'] ?? 0;
        $reservation = $db->get('reservations', $id);
        
        if ($reservation) {
            echo json_encode([
                'success' => true,
                'reservation' => $reservation
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'رزرو یافت نشد'
            ]);
        }
        break;
        
    case 'get_trips':
        // عمومی - نیاز به لاگین ندارد
        $trips = $db->getAll('trips');
        $active_trips = array_filter($trips, function($trip) {
            return ($trip['status'] ?? 'active') === 'active';
        });
        
        echo json_encode([
            'success' => true,
            'trips' => array_values($active_trips)
        ]);
        break;
        
    case 'submit_reservation':
        // ثبت رزرو از صفحه اصلی
        $data = [
            'full_name' => $_POST['full_name'] ?? '',
            'phone' => $_POST['phone'] ?? '',
            'trip_type' => $_POST['trip_type'] ?? '',
            'participants' => $_POST['participants'] ?? 1,
            'message' => $_POST['message'] ?? '',
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        if (empty($data['full_name']) || empty($data['phone'])) {
            echo json_encode([
                'success' => false,
                'error' => 'لطفا اطلاعات ضروری را وارد کنید'
            ]);
            exit;
        }
        
        $id = $db->save('reservations', $data);
        
        echo json_encode([
            'success' => true,
            'message' => 'درخواست رزرو با موفقیت ثبت شد',
            'reservation_id' => $id
        ]);
        break;
        
    case 'update_reservation_status':
        require_auth();
        $id = $_POST['id'] ?? 0;
        $status = $_POST['status'] ?? '';
        
        if (!in_array($status, ['pending', 'confirmed', 'cancelled'])) {
            echo json_encode([
                'success' => false,
                'error' => 'وضعیت نامعتبر'
            ]);
            exit;
        }
        
        $reservation = $db->get('reservations', $id);
        if (!$reservation) {
            echo json_encode([
                'success' => false,
                'error' => 'رزرو یافت نشد'
            ]);
            exit;
        }
        
        $reservation['status'] = $status;
        $reservation['updated_at'] = date('Y-m-d H:i:s');
        
        $db->save('reservations', $reservation, $id);
        
        echo json_encode([
            'success' => true,
            'message' => 'وضعیت رزرو به روز شد'
        ]);
        break;
        
    case 'get_stats':
        require_auth();
        $pilgrims = $db->getAll('pilgrims');
        $trips = $db->getAll('trips');
        $reservations = $db->getAll('reservations');
        
        $confirmed_reservations = 0;
        foreach ($reservations as $res) {
            if (($res['status'] ?? '') === 'confirmed') {
                $confirmed_reservations++;
            }
        }
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'pilgrims' => count($pilgrims),
                'trips' => count($trips),
                'reservations' => count($reservations),
                'confirmed' => $confirmed_reservations
            ]
        ]);
        break;
        
    default:
        echo json_encode([
            'success' => false,
            'error' => 'عمل درخواستی معتبر نیست'
        ]);
        break;
}
?>