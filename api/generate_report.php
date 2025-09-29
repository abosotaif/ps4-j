<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireLogin();

$reportType = $_GET['type'] ?? 'html';

if (!in_array($reportType, ['html', 'pdf'])) {
    die('نوع التقرير غير صحيح');
}

// Get date range (default to today)
$startDate = $_GET['start_date'] ?? date('Y-m-d');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Get daily reports for the date range
$reports = $db->fetchAll("
    SELECT * FROM daily_reports 
    WHERE report_date BETWEEN ? AND ? 
    ORDER BY report_date DESC
", [$startDate, $endDate]);

// Get detailed sessions for the date range
$sessions = $db->fetchAll("
    SELECT gs.*, d.name as device_name 
    FROM gaming_sessions gs 
    JOIN devices d ON gs.device_id = d.id 
    WHERE DATE(gs.start_time) BETWEEN ? AND ? 
    ORDER BY gs.start_time DESC
", [$startDate, $endDate]);

// Calculate totals
$totalRevenue = array_sum(array_column($reports, 'total_revenue'));
$totalSessions = array_sum(array_column($reports, 'total_sessions'));
$totalCoupleSessions = array_sum(array_column($reports, 'couple_sessions'));
$totalQuadSessions = array_sum(array_column($reports, 'quad_sessions'));

if ($reportType === 'html') {
    generateHtmlReport($reports, $sessions, $totalRevenue, $totalSessions, $totalCoupleSessions, $totalQuadSessions, $startDate, $endDate);
} else {
    generatePdfReport($reports, $sessions, $totalRevenue, $totalSessions, $totalCoupleSessions, $totalQuadSessions, $startDate, $endDate);
}

function generateHtmlReport($reports, $sessions, $totalRevenue, $totalSessions, $totalCoupleSessions, $totalQuadSessions, $startDate, $endDate) {
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>تقرير صالة الألعاب</title>
        <style>
            body {
                font-family: 'Arial', sans-serif;
                margin: 0;
                padding: 20px;
                background: #f5f5f5;
                direction: rtl;
            }
            .report-container {
                max-width: 1200px;
                margin: 0 auto;
                background: white;
                padding: 30px;
                border-radius: 10px;
                box-shadow: 0 0 20px rgba(0,0,0,0.1);
            }
            .report-header {
                text-align: center;
                margin-bottom: 30px;
                border-bottom: 3px solid #667eea;
                padding-bottom: 20px;
            }
            .report-header h1 {
                color: #333;
                margin: 0;
                font-size: 2.5rem;
            }
            .report-header p {
                color: #666;
                margin: 10px 0 0 0;
                font-size: 1.2rem;
            }
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                margin-bottom: 30px;
            }
            .stat-card {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 20px;
                border-radius: 10px;
                text-align: center;
            }
            .stat-card h3 {
                font-size: 2rem;
                margin: 0 0 10px 0;
            }
            .stat-card p {
                margin: 0;
                font-size: 1rem;
                opacity: 0.9;
            }
            .section {
                margin-bottom: 30px;
            }
            .section h2 {
                color: #333;
                border-bottom: 2px solid #667eea;
                padding-bottom: 10px;
                margin-bottom: 20px;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }
            th, td {
                padding: 12px;
                text-align: right;
                border: 1px solid #ddd;
            }
            th {
                background: #667eea;
                color: white;
                font-weight: bold;
            }
            tr:nth-child(even) {
                background: #f9f9f9;
            }
            .total-row {
                background: #e8f4fd !important;
                font-weight: bold;
            }
            .print-btn {
                background: #667eea;
                color: white;
                padding: 10px 20px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-size: 1rem;
                margin-bottom: 20px;
            }
            .print-btn:hover {
                background: #5a6fd8;
            }
            @media print {
                .print-btn {
                    display: none;
                }
                body {
                    background: white;
                }
                .report-container {
                    box-shadow: none;
                }
            }
        </style>
    </head>
    <body>
        <div class="report-container">
            <button class="print-btn" onclick="window.print()">طباعة التقرير</button>
            
            <div class="report-header">
                <h1>تقرير صالة الألعاب</h1>
                <p>من <?php echo $startDate; ?> إلى <?php echo $endDate; ?></p>
                <p>تاريخ إنشاء التقرير: <?php echo date('Y-m-d H:i:s'); ?></p>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo number_format($totalRevenue, 2); ?></h3>
                    <p>إجمالي الإيرادات (ريال)</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $totalSessions; ?></h3>
                    <p>إجمالي الجلسات</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $totalCoupleSessions; ?></h3>
                    <p>الجلسات الزوجية</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $totalQuadSessions; ?></h3>
                    <p>الجلسات الرباعية</p>
                </div>
            </div>
            
            <div class="section">
                <h2>التقارير اليومية</h2>
                <table>
                    <thead>
                        <tr>
                            <th>التاريخ</th>
                            <th>إجمالي الإيرادات</th>
                            <th>عدد الجلسات</th>
                            <th>جلسات زوجية</th>
                            <th>جلسات رباعية</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $report): ?>
                            <tr>
                                <td><?php echo $report['report_date']; ?></td>
                                <td><?php echo number_format($report['total_revenue'], 2); ?> ريال</td>
                                <td><?php echo $report['total_sessions']; ?></td>
                                <td><?php echo $report['couple_sessions']; ?></td>
                                <td><?php echo $report['quad_sessions']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td><strong>المجموع</strong></td>
                            <td><strong><?php echo number_format($totalRevenue, 2); ?> ريال</strong></td>
                            <td><strong><?php echo $totalSessions; ?></strong></td>
                            <td><strong><?php echo $totalCoupleSessions; ?></strong></td>
                            <td><strong><?php echo $totalQuadSessions; ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="section">
                <h2>تفاصيل الجلسات</h2>
                <table>
                    <thead>
                        <tr>
                            <th>التاريخ والوقت</th>
                            <th>اسم الجهاز</th>
                            <th>نوع اللعب</th>
                            <th>نوع التوقيت</th>
                            <th>المدة (دقيقة)</th>
                            <th>السعر</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sessions as $session): ?>
                            <tr>
                                <td><?php echo date('Y-m-d H:i', strtotime($session['start_time'])); ?></td>
                                <td><?php echo htmlspecialchars($session['device_name']); ?></td>
                                <td><?php echo $session['play_mode'] === 'couple' ? 'زوجي' : 'رباعي'; ?></td>
                                <td><?php echo $session['time_mode'] === 'open' ? 'مفتوح' : 'محدد'; ?></td>
                                <td><?php echo $session['duration_minutes'] ?? '-'; ?></td>
                                <td><?php echo number_format($session['price'], 2); ?> ريال</td>
                                <td>
                                    <?php
                                    $statusText = [
                                        'active' => 'نشط',
                                        'completed' => 'مكتمل',
                                        'cancelled' => 'ملغي'
                                    ];
                                    echo $statusText[$session['status']] ?? $session['status'];
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </body>
    </html>
    <?php
}

function generatePdfReport($reports, $sessions, $totalRevenue, $totalSessions, $totalCoupleSessions, $totalQuadSessions, $startDate, $endDate) {
    // For PDF generation, we'll use a simple HTML to PDF approach
    // In a real application, you might want to use libraries like TCPDF or mPDF
    
    $html = generateHtmlReport($reports, $sessions, $totalRevenue, $totalSessions, $totalCoupleSessions, $totalQuadSessions, $startDate, $endDate);
    
    // Set headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="gaming_center_report_' . date('Y-m-d') . '.pdf"');
    
    // For now, we'll redirect to HTML version with print CSS
    // In production, you would use a proper PDF library
    echo '<script>window.print();</script>';
    echo $html;
}
?>
