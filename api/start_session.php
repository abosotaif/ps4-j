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

$deviceId = $input['device_id'] ?? null;
$playMode = $input['play_mode'] ?? null;
$timeMode = $input['time_mode'] ?? null;
$durationMinutes = $input['duration_minutes'] ?? null;
$price = $input['price'] ?? null;

// Validate input
if (!$deviceId || !$playMode || !$timeMode || !$price) {
    echo json_encode(['success' => false, 'message' => 'بيانات ناقصة']);
    exit;
}

if (!in_array($playMode, ['couple', 'quad'])) {
    echo json_encode(['success' => false, 'message' => 'نوع اللعب غير صحيح']);
    exit;
}

if (!in_array($timeMode, ['open', 'limited'])) {
    echo json_encode(['success' => false, 'message' => 'نوع التوقيت غير صحيح']);
    exit;
}

if ($timeMode === 'limited' && (!$durationMinutes || $durationMinutes <= 0)) {
    echo json_encode(['success' => false, 'message' => 'يجب تحديد مدة صحيحة للوقت المحدد']);
    exit;
}

try {
    $db->getConnection()->beginTransaction();
    
    // Check if device is available
    $device = $db->fetch("SELECT * FROM devices WHERE id = ? AND status = 'available'", [$deviceId]);
    if (!$device) {
        throw new Exception('الجهاز غير متاح');
    }
    
    // Update device status to busy
    $db->query("UPDATE devices SET status = 'busy' WHERE id = ?", [$deviceId]);
    
    // Create gaming session
    $db->query("
        INSERT INTO gaming_sessions (device_id, play_mode, time_mode, duration_minutes, price, status) 
        VALUES (?, ?, ?, ?, ?, 'active')
    ", [$deviceId, $playMode, $timeMode, $durationMinutes, $price]);
    
    // Update daily report
    $today = date('Y-m-d');
    $existingReport = $db->fetch("SELECT * FROM daily_reports WHERE report_date = ?", [$today]);
    
    if ($existingReport) {
        $db->query("
            UPDATE daily_reports 
            SET total_revenue = total_revenue + ?, 
                total_sessions = total_sessions + 1,
                couple_sessions = couple_sessions + ?,
                quad_sessions = quad_sessions + ?
            WHERE report_date = ?
        ", [
            $price, 
            $playMode === 'couple' ? 1 : 0,
            $playMode === 'quad' ? 1 : 0,
            $today
        ]);
    } else {
        $db->query("
            INSERT INTO daily_reports (report_date, total_revenue, total_sessions, couple_sessions, quad_sessions) 
            VALUES (?, ?, 1, ?, ?)
        ", [
            $today, 
            $price,
            $playMode === 'couple' ? 1 : 0,
            $playMode === 'quad' ? 1 : 0
        ]);
    }
    
    $db->getConnection()->commit();
    
    echo json_encode(['success' => true, 'message' => 'تم بدء الجلسة بنجاح']);
    
} catch (Exception $e) {
    $db->getConnection()->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
