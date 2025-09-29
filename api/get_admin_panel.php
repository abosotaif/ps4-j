<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireLogin();

// Check admin access
if (!isset($_SESSION['admin_access']) || !$_SESSION['admin_access']) {
    echo '<div class="alert alert-error">يجب تسجيل الدخول للإدارة أولاً</div>';
    exit;
}

// Get current settings
$settings = $db->fetchAll("SELECT setting_key, setting_value FROM system_settings");
$settingsArray = [];
foreach ($settings as $setting) {
    $settingsArray[$setting['setting_key']] = $setting['setting_value'];
}

// Get devices
$devices = $db->fetchAll("SELECT * FROM devices ORDER BY id");

// Get today's revenue
$todayStats = $db->fetch("
    SELECT 
        COALESCE(SUM(price), 0) as total_revenue,
        COUNT(*) as total_sessions
    FROM gaming_sessions 
    WHERE DATE(start_time) = CURDATE()
");
?>

<div class="admin-tabs">
    <div class="tab-buttons">
        <button class="tab-btn active" data-tab="prices">إدارة الأسعار</button>
        <button class="tab-btn" data-tab="devices">إدارة الأجهزة</button>
        <button class="tab-btn" data-tab="reports">إدارة التقارير</button>
    </div>
    
    <!-- Prices Tab -->
    <div id="pricesTab" class="tab-content active">
        <h3>إدارة أسعار اللعب</h3>
        <form id="priceForm" class="admin-form">
            <div class="form-group">
                <label for="couple_price">سعر اللعب الزوجي (ريال)</label>
                <input type="number" id="couple_price" name="couple_price" 
                       value="<?php echo $settingsArray['couple_price'] ?? '50'; ?>" 
                       step="0.01" min="0" required>
            </div>
            <div class="form-group">
                <label for="quad_price">سعر اللعب الرباعي (ريال)</label>
                <input type="number" id="quad_price" name="quad_price" 
                       value="<?php echo $settingsArray['quad_price'] ?? '80'; ?>" 
                       step="0.01" min="0" required>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">تحديث الأسعار</button>
            </div>
        </form>
        <div class="admin-note">
            <i class="fas fa-info-circle"></i>
            <p>تحديث الأسعار لن يؤثر على التقارير المالية القديمة، فقط على الجلسات الجديدة.</p>
        </div>
    </div>
    
    <!-- Devices Tab -->
    <div id="devicesTab" class="tab-content">
        <h3>إدارة الأجهزة</h3>
        
        <div class="add-device-section">
            <h4>إضافة جهاز جديد</h4>
            <form id="addDeviceForm" class="admin-form">
                <div class="form-group">
                    <label for="device_name">اسم الجهاز</label>
                    <input type="text" id="device_name" name="device_name" 
                           placeholder="مثال: جهاز PS4 رقم 6" required>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-success">إضافة جهاز</button>
                </div>
            </form>
        </div>
        
        <div class="devices-list">
            <h4>قائمة الأجهزة</h4>
            <div class="devices-table">
                <table>
                    <thead>
                        <tr>
                            <th>الاسم</th>
                            <th>الحالة</th>
                            <th>تاريخ الإضافة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($devices as $device): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($device['name']); ?></td>
                                <td>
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
                                </td>
                                <td><?php echo date('Y-m-d H:i', strtotime($device['created_at'])); ?></td>
                                <td>
                                    <div class="device-actions">
                                        <?php if ($device['status'] === 'available'): ?>
                                            <button class="btn btn-warning btn-sm btn-set-maintenance" 
                                                    data-device-id="<?php echo $device['id']; ?>">
                                                <i class="fas fa-tools"></i>
                                                صيانة
                                            </button>
                                        <?php endif; ?>
                                        
                                        <?php if ($device['status'] !== 'busy'): ?>
                                            <button class="btn btn-danger btn-sm btn-delete-device" 
                                                    data-device-id="<?php echo $device['id']; ?>">
                                                <i class="fas fa-trash"></i>
                                                حذف
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Reports Tab -->
    <div id="reportsTab" class="tab-content">
        <h3>إدارة التقارير</h3>
        
        <div class="reports-stats">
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
        </div>
        
        <div class="reports-actions">
            <button class="btn btn-primary" onclick="generateReport()">
                <i class="fas fa-file-pdf"></i>
                إنشاء تقرير PDF
            </button>
            <button class="btn btn-info" onclick="generateReport()">
                <i class="fas fa-file-code"></i>
                إنشاء تقرير HTML
            </button>
            <button class="btn btn-danger" id="clearReportsBtn">
                <i class="fas fa-trash"></i>
                حذف جميع التقارير
            </button>
        </div>
        
        <div class="admin-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <p><strong>تحذير:</strong> حذف التقارير لا يمكن التراجع عنه. تأكد من عمل نسخة احتياطية قبل الحذف.</p>
        </div>
    </div>
</div>

<style>
.admin-tabs {
    margin-top: 20px;
}

.tab-buttons {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    border-bottom: 2px solid var(--border-color);
}

.tab-btn {
    padding: 12px 24px;
    background: none;
    border: none;
    border-bottom: 3px solid transparent;
    cursor: pointer;
    font-family: 'Cairo', sans-serif;
    font-weight: 600;
    color: var(--text-muted);
    transition: all 0.3s ease;
}

.tab-btn:hover {
    color: var(--primary-color);
}

.tab-btn.active {
    color: var(--primary-color);
    border-bottom-color: var(--primary-color);
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

.admin-form {
    background: var(--card-bg);
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: var(--shadow);
}

.add-device-section {
    margin-bottom: 30px;
}

.devices-table {
    overflow-x: auto;
    margin-top: 20px;
}

.devices-table table {
    width: 100%;
    border-collapse: collapse;
    background: var(--card-bg);
    border-radius: 10px;
    overflow: hidden;
    box-shadow: var(--shadow);
}

.devices-table th,
.devices-table td {
    padding: 15px;
    text-align: right;
    border-bottom: 1px solid var(--border-color);
}

.devices-table th {
    background: var(--primary-color);
    color: white;
    font-weight: 600;
}

.devices-table tr:hover {
    background: rgba(102, 126, 234, 0.05);
}

.device-actions {
    display: flex;
    gap: 5px;
}

.btn-sm {
    padding: 6px 12px;
    font-size: 0.8rem;
}

.reports-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.reports-actions {
    display: flex;
    gap: 15px;
    margin-bottom: 30px;
    flex-wrap: wrap;
}

.admin-note,
.admin-warning {
    padding: 15px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.admin-note {
    background: rgba(52, 152, 219, 0.1);
    color: #0c5460;
    border: 1px solid #bee5eb;
}

.admin-warning {
    background: rgba(231, 76, 60, 0.1);
    color: #721c24;
    border: 1px solid #f5c6cb;
}

@media (max-width: 768px) {
    .tab-buttons {
        flex-direction: column;
    }
    
    .reports-actions {
        flex-direction: column;
    }
    
    .device-actions {
        flex-direction: column;
    }
}
</style>

<script>
// Tab switching
document.addEventListener('click', (e) => {
    if (e.target.classList.contains('tab-btn')) {
        // Remove active class from all tabs and contents
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
        
        // Add active class to clicked tab
        e.target.classList.add('active');
        
        // Show corresponding content
        const tabId = e.target.dataset.tab + 'Tab';
        document.getElementById(tabId).classList.add('active');
    }
});
</script>
