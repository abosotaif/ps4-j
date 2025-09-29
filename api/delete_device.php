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
$deviceId = $input['device_id'] ?? null;

if (!$deviceId) {
    echo json_encode(['success' => false, 'message' => 'معرف الجهاز مطلوب']);
    exit;
}

try {
    // Check if device exists and is not busy
    $device = $db->fetch("SELECT * FROM devices WHERE id = ?", [$deviceId]);
    if (!$device) {
        echo json_encode(['success' => false, 'message' => 'الجهاز غير موجود']);
        exit;
    }
    
    if ($device['status'] === 'busy') {
        echo json_encode(['success' => false, 'message' => 'لا يمكن حذف جهاز مشغول']);
        exit;
    }
    
    // Delete device
    $db->query("DELETE FROM devices WHERE id = ?", [$deviceId]);
    
    echo json_encode(['success' => true, 'message' => 'تم حذف الجهاز بنجاح']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في حذف الجهاز: ' . $e->getMessage()]);
}
?>
