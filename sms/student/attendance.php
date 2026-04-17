<?php
$page_title = 'My Attendance';
require_once '../includes/header.php';

// Get student information
$student_sql = "SELECT s.*, c.name as class_name, c.section 
                FROM students s 
                LEFT JOIN classes c ON s.class_id = c.id 
                WHERE s.user_id = ?";
$student = getRow($conn, $student_sql, "i", [$_SESSION['user_id']]);

if (!$student) {
    showError('Student profile not found');
    header('Location: ../login.php');
    exit();
}

// Get filters
$month = cleanInput($_GET['month'] ?? date('Y-m'));
$year = cleanInput($_GET['year'] ?? date('Y'));

// Build date range based on month/year
if ($month && $year) {
    $date_from = $year . '-' . sprintf('%02d', substr($month, -2)) . '-01';
    $date_to = date('Y-m-t', strtotime($date_from));
} else {
    $date_from = date('Y-m-01');
    $date_to = date('Y-m-t');
}

// Get attendance records for the selected period
$attendance_sql = "SELECT a.*, c.name as class_name, c.section, u.username as marked_by_username
                   FROM attendance a 
                   JOIN classes c ON a.class_id = c.id 
                   JOIN users u ON a.marked_by = u.id 
                   WHERE a.student_id = ? AND a.date BETWEEN ? AND ?
                   ORDER BY a.date DESC";
$attendance_records = getRows($conn, $attendance_sql, "iss", [$student['id'], $date_from, $date_to]);

// Get attendance statistics
$stats_sql = "SELECT 
              COUNT(*) as total_days,
              SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
              SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
              SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days
              FROM attendance 
              WHERE student_id = ? AND date BETWEEN ? AND ?";
$stats = getRow($conn, $stats_sql, "iss", [$student['id'], $date_from, $date_to]);

$attendance_percentage = $stats['total_days'] > 0 
    ? round(($stats['present_days'] / $stats['total_days']) * 100, 1) 
    : 0;

// Get monthly statistics for the current year
$monthly_stats_sql = "SELECT 
                       DATE_FORMAT(date, '%Y-%m') as month,
                       COUNT(*) as total_days,
                       SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                       SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                       SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days
                       FROM attendance 
                       WHERE student_id = ? AND YEAR(date) = ?
                       GROUP BY DATE_FORMAT(date, '%Y-%m')
                       ORDER BY month DESC";
$monthly_stats = getRows($conn, $monthly_stats_sql, "is", [$student['id'], $year]);
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">My Attendance</h3>
    </div>
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="mb-20">
            <div class="form-row">
                <div class="form-group">
                    <label for="month">Month</label>
                    <select id="month" name="month" onchange="this.form.submit()">
                        <?php
                        $months = [
                            '01' => 'January', '02' => 'February', '03' => 'March', '04' => 'April',
                            '05' => 'May', '06' => 'June', '07' => 'July', '08' => 'August',
                            '09' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'
                        ];
                        
                        foreach ($months as $num => $name): ?>
                            <option value="<?php echo $year . '-' . $num; ?>" 
                                    <?php echo $month === $year . '-' . $num ? 'selected' : ''; ?>>
                                <?php echo $name; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="year">Year</label>
                    <select id="year" name="year" onchange="this.form.submit()">
                        <?php
                        $current_year = date('Y');
                        for ($y = $current_year - 2; $y <= $current_year + 1; $y++): ?>
                            <option value="<?php echo $y; ?>" 
                                    <?php echo $year == $y ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
        </form>
        
        <!-- Statistics Cards -->
        <div class="stats-grid" style="margin-bottom: 30px;">
            <div class="stat-card success">
                <div class="stat-icon">✅</div>
                <div class="stat-value"><?php echo $stats['present_days']; ?></div>
                <div class="stat-label">Present Days</div>
            </div>
            
            <div class="stat-card danger">
                <div class="stat-icon">❌</div>
                <div class="stat-value"><?php echo $stats['absent_days']; ?></div>
                <div class="stat-label">Absent Days</div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon">⏰</div>
                <div class="stat-value"><?php echo $stats['late_days']; ?></div>
                <div class="stat-label">Late Days</div>
            </div>
            
            <div class="stat-card primary">
                <div class="stat-icon">📊</div>
                <div class="stat-value"><?php echo $attendance_percentage; ?>%</div>
                <div class="stat-label">Attendance Rate</div>
            </div>
        </div>
        
        <!-- Attendance Progress -->
        <div class="card" style="margin-bottom: 30px;">
            <div class="card-header">
                <h4 class="card-title">Attendance Overview</h4>
            </div>
            <div class="card-body">
                <div style="display: flex; gap: 20px; margin-bottom: 15px;">
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span>Present</span>
                            <span><?php echo round(($stats['present_days'] / $stats['total_days']) * 100, 1); ?>%</span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" style="width: <?php echo round(($stats['present_days'] / $stats['total_days']) * 100); ?>%; background: #27ae60;"></div>
                        </div>
                    </div>
                    
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span>Absent</span>
                            <span><?php echo round(($stats['absent_days'] / $stats['total_days']) * 100, 1); ?>%</span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" style="width: <?php echo round(($stats['absent_days'] / $stats['total_days']) * 100); ?>%; background: #e74c3c;"></div>
                        </div>
                    </div>
                    
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span>Late</span>
                            <span><?php echo round(($stats['late_days'] / $stats['total_days']) * 100, 1); ?>%</span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" style="width: <?php echo round(($stats['late_days'] / $stats['total_days']) * 100); ?>%; background: #f39c12;"></div>
                        </div>
                    </div>
                </div>
                
                <div style="display: flex; gap: 30px; font-size: 14px; color: #7f8c8d;">
                    <span>📅 Total Days: <?php echo $stats['total_days']; ?></span>
                    <span>📈 Attendance Rate: <?php echo $attendance_percentage; ?>%</span>
                </div>
            </div>
        </div>
        
        <!-- Monthly Comparison -->
        <?php if (!empty($monthly_stats)): ?>
            <div class="card" style="margin-bottom: 30px;">
                <div class="card-header">
                    <h4 class="card-title">Monthly Comparison (<?php echo $year; ?>)</h4>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Present</th>
                                    <th>Absent</th>
                                    <th>Late</th>
                                    <th>Total</th>
                                    <th>Attendance %</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($monthly_stats as $month_stat): ?>
                                    <?php
                                    $month_percentage = $month_stat['total_days'] > 0 
                                        ? round(($month_stat['present_days'] / $month_stat['total_days']) * 100, 1) 
                                        : 0;
                                    ?>
                                    <tr>
                                        <td><?php echo date('F Y', strtotime($month_stat['month'] . '-01')); ?></td>
                                        <td>
                                            <span class="badge badge-success"><?php echo $month_stat['present_days']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge badge-danger"><?php echo $month_stat['absent_days']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge badge-warning"><?php echo $month_stat['late_days']; ?></span>
                                        </td>
                                        <td><?php echo $month_stat['total_days']; ?></td>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 10px;">
                                                <span><?php echo $month_percentage; ?>%</span>
                                                <div class="progress" style="width: 60px; height: 8px;">
                                                    <div class="progress-bar" style="width: <?php echo $month_percentage; ?>%; 
                                                        background: <?php echo $month_percentage >= 80 ? '#27ae60' : ($month_percentage >= 60 ? '#f39c12' : '#e74c3c'); ?>;">
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Detailed Attendance Records -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Detailed Attendance Records</h4>
                <span style="font-size: 14px; color: #7f8c8d;">
                    <?php echo date('F Y', strtotime($date_from)); ?>
                </span>
            </div>
            <div class="card-body">
                <?php if (!empty($attendance_records)): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Class</th>
                                    <th>Marked By</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance_records as $record): ?>
                                    <tr>
                                        <td><?php echo formatDate($record['date']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $record['status'] === 'present' ? 'success' : ($record['status'] === 'absent' ? 'danger' : 'warning'); ?>">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($record['class_name'] . ' - ' . $record['section']); ?></td>
                                        <td><?php echo htmlspecialchars($record['marked_by_username']); ?></td>
                                        <td><?php echo htmlspecialchars($record['remarks'] ?: '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                        No attendance records found for the selected period.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Summary Card -->
<div class="card" style="margin-top: 30px;">
    <div class="card-header">
        <h3 class="card-title">Yearly Summary</h3>
    </div>
    <div class="card-body">
        <?php
        // Get yearly statistics
        $yearly_stats_sql = "SELECT 
                             COUNT(*) as total_days,
                             SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                             SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                             SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days
                             FROM attendance 
                             WHERE student_id = ? AND YEAR(date) = ?";
        $yearly_stats = getRow($conn, $yearly_stats_sql, "is", [$student['id'], $year]);
        
        $yearly_percentage = $yearly_stats['total_days'] > 0 
            ? round(($yearly_stats['present_days'] / $yearly_stats['total_days']) * 100, 1) 
            : 0;
        ?>
        
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-icon">📅</div>
                <div class="stat-value"><?php echo $yearly_stats['total_days']; ?></div>
                <div class="stat-label">Total Days (<?php echo $year; ?>)</div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-icon">✅</div>
                <div class="stat-value"><?php echo $yearly_percentage; ?>%</div>
                <div class="stat-label">Yearly Attendance</div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon">📊</div>
                <div class="stat-value"><?php echo count($monthly_stats); ?></div>
                <div class="stat-label">Months Recorded</div>
            </div>
            
            <div class="stat-card danger">
                <div class="stat-icon">🎯</div>
                <div class="stat-value"><?php echo $yearly_percentage >= 75 ? 'Good' : ($yearly_percentage >= 60 ? 'Average' : 'Poor'); ?></div>
                <div class="stat-label">Performance</div>
            </div>
        </div>
        
        <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
            <h5 style="margin-bottom: 10px; color: #2c3e50;">Attendance Performance Analysis</h5>
            <div style="font-size: 14px; line-height: 1.6; color: #7f8c8d;">
                <?php if ($yearly_percentage >= 90): ?>
                    🌟 Excellent! Your attendance is outstanding. Keep up the great work!
                <?php elseif ($yearly_percentage >= 80): ?>
                    👍 Very Good! Your attendance is impressive. Maintain this consistency.
                <?php elseif ($yearly_percentage >= 75): ?>
                    👌 Good! Your attendance meets expectations. Try to improve further.
                <?php elseif ($yearly_percentage >= 60): ?>
                    ⚠️ Average. You should work on improving your attendance rate.
                <?php else: ?>
                    ❌ Poor. Your attendance needs significant improvement. Please consult with your teachers.
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
