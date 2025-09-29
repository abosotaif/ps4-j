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
$sessionId = $input['session_id'] ?? null;

if (!$sessionId) {
    echo json_encode(['success' => false, 'message' => 'معرف الجلسة مطلوب']);
    exit;
}

try {
    $db->getConnection()->beginTransaction();
    
    // Get session details
    $session = $db->fetch("
        SELECT gs.*, d.name as device_name 
        FROM gaming_sessions gs 
        JOIN devices d ON gs.device_id = d.id 
        WHERE gs.id = ? AND gs.status = 'active'
    ", [$sessionId]);
    
    if (!$session) {
        throw new Exception('الجلسة غير موجودة أو غير نشطة');
    }
    
    // Update session status
    $db->query("
        UPDATE gaming_sessions 
        SET status = 'completed', end_time = NOW() 
        WHERE id = ?
    ", [$sessionId]);
    
    // Update device status to available
    $db->query("UPDATE devices SET status = 'available' WHERE id = ?", [$session['device_id']]);
    
    $db->getConnection()->commit();
    
    echo json_encode(['success' => true, 'message' => 'تم إيقاف الجلسة بنجاح']);
    
} catch (Exception $e) {
    $db->getConnection()->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
