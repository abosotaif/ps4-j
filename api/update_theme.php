<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة الطلب غير صحيحة']);
    exit;
}

requireLogin();

$input = json_decode(file_get_contents('php://input'), true);
$theme = $input['theme'] ?? 'light';

if (!in_array($theme, ['light', 'dark'])) {
    echo json_encode(['success' => false, 'message' => 'نوع الثيم غير صحيح']);
    exit;
}

try {
    // Update theme setting
    $db->query("
        UPDATE system_settings 
        SET setting_value = ? 
        WHERE setting_key = 'theme'
    ", [$theme]);
    
    echo json_encode(['success' => true, 'message' => 'تم تحديث الثيم بنجاح']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في تحديث الثيم: ' . $e->getMessage()]);
}
?>
