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
$couplePrice = $input['couple_price'] ?? null;
$quadPrice = $input['quad_price'] ?? null;

if (!$couplePrice || !$quadPrice) {
    echo json_encode(['success' => false, 'message' => 'بيانات ناقصة']);
    exit;
}

if ($couplePrice < 0 || $quadPrice < 0) {
    echo json_encode(['success' => false, 'message' => 'الأسعار يجب أن تكون أكبر من أو تساوي صفر']);
    exit;
}

try {
    // Update couple price
    $db->query("
        UPDATE system_settings 
        SET setting_value = ? 
        WHERE setting_key = 'couple_price'
    ", [$couplePrice]);
    
    // Update quad price
    $db->query("
        UPDATE system_settings 
        SET setting_value = ? 
        WHERE setting_key = 'quad_price'
    ", [$quadPrice]);
    
    echo json_encode(['success' => true, 'message' => 'تم تحديث الأسعار بنجاح']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في تحديث الأسعار: ' . $e->getMessage()]);
}
?>
