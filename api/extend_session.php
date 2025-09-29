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
$extendDuration = $input['extend_duration'] ?? null;

if (!$sessionId || !$extendDuration) {
    echo json_encode(['success' => false, 'message' => 'بيانات ناقصة']);
    exit;
}

if ($extendDuration <= 0) {
    echo json_encode(['success' => false, 'message' => 'المدة الإضافية يجب أن تكون أكبر من صفر']);
    exit;
}

try {
    // Get session details
    $session = $db->fetch("
        SELECT * FROM gaming_sessions 
        WHERE id = ? AND status = 'active' AND time_mode = 'limited'
    ", [$sessionId]);
    
    if (!$session) {
        throw new Exception('الجلسة غير موجودة أو لا تدعم التمديد');
    }
    
    // Calculate new duration
    $newDuration = $session['duration_minutes'] + $extendDuration;
    
    // Update session duration
    $db->query("
        UPDATE gaming_sessions 
        SET duration_minutes = ? 
        WHERE id = ?
    ", [$newDuration, $sessionId]);
    
    echo json_encode(['success' => true, 'message' => 'تم تمديد الوقت بنجاح']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
