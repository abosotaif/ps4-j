-- إنشاء قاعدة البيانات
CREATE DATABASE IF NOT EXISTS gaming_center CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gaming_center;

-- جدول المستخدمين
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول الأجهزة
CREATE TABLE devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    status ENUM('available', 'busy', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- جدول جلسات اللعب
CREATE TABLE gaming_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_id INT NOT NULL,
    play_mode ENUM('couple', 'quad') NOT NULL,
    time_mode ENUM('open', 'limited') NOT NULL,
    duration_minutes INT DEFAULT NULL,
    start_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    end_time TIMESTAMP NULL,
    price DECIMAL(10,2) NOT NULL,
    status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE
);

-- جدول إعدادات النظام
CREATE TABLE system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- جدول التقارير اليومية
CREATE TABLE daily_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_date DATE NOT NULL,
    total_revenue DECIMAL(10,2) DEFAULT 0,
    couple_sessions INT DEFAULT 0,
    quad_sessions INT DEFAULT 0,
    total_sessions INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_date (report_date)
);

-- إدراج البيانات الأولية
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- إدراج الأجهزة الافتراضية
INSERT INTO devices (name, status) VALUES 
('جهاز PS4 رقم 1', 'available'),
('جهاز PS4 رقم 2', 'available'),
('جهاز PS4 رقم 3', 'available'),
('جهاز PS4 رقم 4', 'available'),
('جهاز PS4 رقم 5', 'maintenance');

-- إدراج الإعدادات الافتراضية
INSERT INTO system_settings (setting_key, setting_value) VALUES 
('couple_price', '50.00'),
('quad_price', '80.00'),
('theme', 'light'),
('admin_password', '12');
