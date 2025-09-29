<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

requireLogin();

// جلب الأجهزة
$devices = $db->fetchAll("SELECT * FROM devices ORDER BY id");

// جلب الإعدادات
$settings = $db->fetchAll("SELECT setting_key, setting_value FROM system_settings");
$settingsArray = [];
foreach ($settings as $setting) {
    $settingsArray[$setting['setting_key']] = $setting['setting_value'];
}

// جلب الجلسات النشطة
$activeSessions = $db->fetchAll("
    SELECT gs.*, d.name as device_name 
    FROM gaming_sessions gs 
    JOIN devices d ON gs.device_id = d.id 
    WHERE gs.status = 'active'
");

// جلب الإحصائيات اليومية
$todayStats = $db->fetch("
    SELECT 
        COUNT(*) as total_sessions,
        SUM(price) as total_revenue,
        SUM(CASE WHEN play_mode = 'couple' THEN 1 ELSE 0 END) as couple_sessions,
        SUM(CASE WHEN play_mode = 'quad' THEN 1 ELSE 0 END) as quad_sessions
    FROM gaming_sessions 
    WHERE DATE(start_time) = CURDATE()
");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="<?php echo $settingsArray['theme'] ?? 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>صالة الألعاب - الرئيسية</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Toast Container -->
    <div id="toast-container"></div>
    
    <!-- Header -->
    <header class="header">
        <div class="header-left">
            <i class="fas fa-gamepad"></i>
            <h1>صالة الألعاب</h1>
        </div>
        <div class="header-right">
            <div class="theme-toggle">
                <button id="themeToggle" class="btn btn-icon">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
            <div class="user-info">
                <i class="fas fa-user"></i>
                <span>مرحباً، <?php echo htmlspecialchars($_SESSION['username']); ?></span>
            </div>
            <a href="logout.php" class="btn btn-danger">
                <i class="fas fa-sign-out-alt"></i>
                تسجيل الخروج
            </a>
        </div>
    </header>

    <!-- Navigation -->
    <nav class="nav">
        <ul class="nav-list">
            <li class="nav-item active" data-section="devices">
                <i class="fas fa-desktop"></i>
                <span>الأجهزة</span>
            </li>
            <li class="nav-item" data-section="sessions">
                <i class="fas fa-play"></i>
                <span>جلسات اللعب</span>
            </li>
            <li class="nav-item" data-section="reports">
                <i class="fas fa-chart-bar"></i>
                <span>التقارير</span>
            </li>
            <li class="nav-item" data-section="admin">
                <i class="fas fa-cog"></i>
                <span>الإدارة</span>
            </li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Devices Section -->
        <section id="devicesSection" class="content-section active">
            <div class="section-header">
                <h2>إدارة الأجهزة</h2>
                <div class="stats-cards">
                    <div class="stat-card">
                        <i class="fas fa-desktop"></i>
                        <div>
                            <h3><?php echo count($devices); ?></h3>
                            <p>إجمالي الأجهزة</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-play"></i>
                        <div>
                            <h3><?php echo count(array_filter($devices, fn($d) => $d['status'] === 'available')); ?></h3>
                            <p>متاحة</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-pause"></i>
                        <div>
                            <h3><?php echo count(array_filter($devices, fn($d) => $d['status'] === 'busy')); ?></h3>
                            <p>مشغولة</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-tools"></i>
                        <div>
                            <h3><?php echo count(array_filter($devices, fn($d) => $d['status'] === 'maintenance')); ?></h3>
                            <p>تحت الصيانة</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="devices-grid">
                <?php foreach ($devices as $device): ?>
                    <div class="device-card" data-device-id="<?php echo $device['id']; ?>">
                        <div class="device-header">
                            <h3><?php echo htmlspecialchars($device['name']); ?></h3>
                            <span class="device-status status-<?php echo $device['status']; ?>">
                                <?php
                                $statusText = [
                                    'available' => 'متاح',
                                    'busy' => 'مشغول',
                                    'maintenance' => 'تحت الصيانة'
                                ];
                                echo $statusText[$device['status']];
                                ?>
                            </span>
                        </div>
                        
                        <?php if ($device['status'] === 'available'): ?>
                            <div class="device-actions">
                                <button class="btn btn-primary btn-start-session" data-device-id="<?php echo $device['id']; ?>">
                                    <i class="fas fa-play"></i>
                                    بدء جلسة
                                </button>
                            </div>
                        <?php elseif ($device['status'] === 'busy'): ?>
                            <div class="device-info">
                                <p><strong>حالة:</strong> مشغول</p>
                                <p><strong>يمكن إيقاف الجلسة</strong></p>
                            </div>
                            <div class="device-actions">
                                <button class="btn btn-danger btn-stop-session" data-device-id="<?php echo $device['id']; ?>">
                                    <i class="fas fa-stop"></i>
                                    إيقاف الجلسة
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="device-info">
                                <p><strong>حالة:</strong> تحت الصيانة</p>
                                <p><strong>غير متاح للاستخدام</strong></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Sessions Section -->
        <section id="sessionsSection" class="content-section">
            <div class="section-header">
                <h2>جلسات اللعب النشطة</h2>
            </div>
            
            <?php if (empty($activeSessions)): ?>
                <div class="empty-state">
                    <i class="fas fa-gamepad"></i>
                    <h3>لا توجد جلسات نشطة</h3>
                    <p>ابدأ جلسة جديدة من قسم الأجهزة</p>
                </div>
            <?php else: ?>
                <div class="sessions-grid">
                    <?php foreach ($activeSessions as $session): ?>
                        <div class="session-card" data-session-id="<?php echo $session['id']; ?>">
                            <div class="session-header">
                                <h3><?php echo htmlspecialchars($session['device_name']); ?></h3>
                                <span class="session-mode mode-<?php echo $session['play_mode']; ?>">
                                    <?php echo $session['play_mode'] === 'couple' ? 'زوجي' : 'رباعي'; ?>
                                </span>
                            </div>
                            
                            <div class="session-info">
                                <p><strong>نوع اللعب:</strong> <?php echo $session['play_mode'] === 'couple' ? 'زوجي' : 'رباعي'; ?></p>
                                <p><strong>نوع التوقيت:</strong> <?php echo $session['time_mode'] === 'open' ? 'مفتوح' : 'محدد'; ?></p>
                                <p><strong>السعر:</strong> <?php echo number_format($session['price'], 2); ?> ريال</p>
                                <p><strong>وقت البداية:</strong> <?php echo date('H:i', strtotime($session['start_time'])); ?></p>
                                
                                <?php if ($session['time_mode'] === 'limited' && $session['duration_minutes']): ?>
                                    <div class="time-remaining">
                                        <strong>الوقت المتبقي:</strong>
                                        <span id="time-<?php echo $session['id']; ?>">حساب...</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="session-actions">
                                <button class="btn btn-danger btn-stop-session" data-session-id="<?php echo $session['id']; ?>">
                                    <i class="fas fa-stop"></i>
                                    إيقاف الجلسة
                                </button>
                                
                                <?php if ($session['time_mode'] === 'limited'): ?>
                                    <button class="btn btn-warning btn-extend-session" data-session-id="<?php echo $session['id']; ?>">
                                        <i class="fas fa-clock"></i>
                                        تمديد الوقت
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Reports Section -->
        <section id="reportsSection" class="content-section">
            <div class="section-header">
                <h2>التقارير</h2>
                <div class="report-actions">
                    <button class="btn btn-primary" id="generateReportBtn">
                        <i class="fas fa-file-pdf"></i>
                        إنشاء تقرير
                    </button>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-calendar-day"></i>
                    <div>
                        <h3><?php echo $todayStats['total_sessions'] ?? 0; ?></h3>
                        <p>جلسات اليوم</p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-money-bill-wave"></i>
                    <div>
                        <h3><?php echo number_format($todayStats['total_revenue'] ?? 0, 2); ?></h3>
                        <p>إيرادات اليوم (ريال)</p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <div>
                        <h3><?php echo $todayStats['couple_sessions'] ?? 0; ?></h3>
                        <p>جلسات زوجية</p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <div>
                        <h3><?php echo $todayStats['quad_sessions'] ?? 0; ?></h3>
                        <p>جلسات رباعية</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Admin Section -->
        <section id="adminSection" class="content-section">
            <div class="section-header">
                <h2>الإدارة</h2>
                <p>يجب إدخال كلمة مرور الإدارة للوصول</p>
            </div>
            
            <div class="admin-login">
                <form id="adminLoginForm" class="admin-form">
                    <div class="form-group">
                        <label for="adminPassword">كلمة مرور الإدارة</label>
                        <input type="password" id="adminPassword" name="adminPassword" required>
                    </div>
                    <button type="submit" class="btn btn-primary">دخول الإدارة</button>
                </form>
            </div>
            
            <div id="adminPanel" class="admin-panel hidden">
                <!-- Admin content will be loaded here -->
            </div>
        </section>
    </main>

    <!-- Session Modal -->
    <div id="sessionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="sessionModalTitle">بدء جلسة جديدة</h3>
                <button class="close-btn" id="closeSessionModal">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="sessionForm" class="modal-form">
                <input type="hidden" id="deviceId" name="deviceId">
                
                <div class="form-group">
                    <label>نوع اللعب</label>
                    <div class="radio-group">
                        <label class="radio-label">
                            <input type="radio" name="playMode" value="couple" checked>
                            <span class="radio-custom"></span>
                            زوجي - <?php echo number_format($settingsArray['couple_price'], 2); ?> ريال
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="playMode" value="quad">
                            <span class="radio-custom"></span>
                            رباعي - <?php echo number_format($settingsArray['quad_price'], 2); ?> ريال
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>نوع التوقيت</label>
                    <div class="radio-group">
                        <label class="radio-label">
                            <input type="radio" name="timeMode" value="open" checked>
                            <span class="radio-custom"></span>
                            وقت مفتوح
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="timeMode" value="limited">
                            <span class="radio-custom"></span>
                            وقت محدد
                        </label>
                    </div>
                </div>
                
                <div class="form-group" id="durationGroup" style="display: none;">
                    <label for="duration">المدة (بالدقائق)</label>
                    <select id="duration" name="duration">
                        <option value="30">30 دقيقة</option>
                        <option value="60">ساعة واحدة</option>
                        <option value="90">ساعة ونصف</option>
                        <option value="120">ساعتان</option>
                        <option value="180">3 ساعات</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" id="cancelSession">إلغاء</button>
                    <button type="submit" class="btn btn-primary">بدء الجلسة</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Extend Time Modal -->
    <div id="extendModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>تمديد الوقت</h3>
                <button class="close-btn" id="closeExtendModal">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="extendForm" class="modal-form">
                <input type="hidden" id="extendSessionId" name="sessionId">
                
                <div class="form-group">
                    <label for="extendDuration">المدة الإضافية</label>
                    <select id="extendDuration" name="extendDuration" required>
                        <option value="15">15 دقيقة</option>
                        <option value="30">30 دقيقة</option>
                        <option value="60">ساعة واحدة</option>
                        <option value="90">ساعة ونصف</option>
                        <option value="120">ساعتان</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" id="cancelExtend">إلغاء</button>
                    <button type="submit" class="btn btn-primary">تمديد</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        // إعدادات النظام
        const settings = <?php echo json_encode($settingsArray); ?>;
        const activeSessions = <?php echo json_encode($activeSessions); ?>;
    </script>
</body>
</html>
