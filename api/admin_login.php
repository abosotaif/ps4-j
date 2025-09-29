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
$adminPassword = $input['admin_password'] ?? '';

if (checkAdminPassword($adminPassword)) {
    $_SESSION['admin_access'] = true;
    echo json_encode(['success' => true, 'message' => 'تم الدخول للإدارة بنجاح']);
} else {
    echo json_encode(['success' => false, 'message' => 'كلمة المرور غير صحيحة']);
}
?>
