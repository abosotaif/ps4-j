<?php
session_start();

// فحص تسجيل الدخول
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

// تسجيل الدخول
function login($username, $password) {
    global $db;
    
    $user = $db->fetch(
        "SELECT id, username, password, role FROM users WHERE username = ?",
        [$username]
    );
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        return true;
    }
    
    return false;
}

// تسجيل الخروج
function logout() {
    session_destroy();
    header('Location: login.php');
    exit;
}

// فحص صلاحيات الإدارة
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// فحص كلمة مرور الإدارة
function checkAdminPassword($password) {
    global $db;
    
    $setting = $db->fetch(
        "SELECT setting_value FROM system_settings WHERE setting_key = 'admin_password'"
    );
    
    return $setting && $setting['setting_value'] === $password;
}

// إعادة توجيه إذا لم يكن مسجل دخول
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// إعادة توجيه إذا لم يكن مدير
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}
?>
