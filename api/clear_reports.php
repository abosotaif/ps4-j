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

try {
    // Clear all daily reports
    $db->query("DELETE FROM daily_reports");
    
    // Clear all completed gaming sessions
    $db->query("DELETE FROM gaming_sessions WHERE status = 'completed'");
    
    echo json_encode(['success' => true, 'message' => 'تم حذف جميع التقارير بنجاح']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في حذف التقارير: ' . $e->getMessage()]);
}
?>
