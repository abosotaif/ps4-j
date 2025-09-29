<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة الطلب غير صحيحة']);
    exit;
}

requireLogin();

// Check admin access
if (!isset($_SESSION['admin_access']) || !$_SESSION['admin_access']) {
    echo json_encode(['success' => false, 'message' => 'ليس لديك صلاحية للوصول للإدارة']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$deviceName = trim($input['device_name'] ?? '');

if (empty($deviceName)) {
    echo json_encode(['success' => false, 'message' => 'اسم الجهاز مطلوب']);
    exit;
}

if (strlen($deviceName) > 100) {
    echo json_encode(['success' => false, 'message' => 'اسم الجهاز طويل جداً']);
    exit;
}

try {
    // Check if device name already exists
    $existingDevice = $db->fetch("SELECT id FROM devices WHERE name = ?", [$deviceName]);
    if ($existingDevice) {
        echo json_encode(['success' => false, 'message' => 'اسم الجهاز موجود بالفعل']);
        exit;
    }
    
    // Add new device
    $db->query("
        INSERT INTO devices (name, status) 
        VALUES (?, 'available')
    ", [$deviceName]);
    
    echo json_encode(['success' => true, 'message' => 'تم إضافة الجهاز بنجاح']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في إضافة الجهاز: ' . $e->getMessage()]);
}
?>
