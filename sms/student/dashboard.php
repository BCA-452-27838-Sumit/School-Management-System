<?php
$page_title = 'Student Dashboard';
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

// Get attendance statistics
$current_month = date('Y-m-01');
$attendance_sql = "SELECT 
                  COUNT(*) as total_days,
                  SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                  SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                  SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days
                  FROM attendance 
                  WHERE student_id = ? AND date >= ?";
$attendance_stats = getRow($conn, $attendance_sql, "is", [$student['id'], $current_month]);

$attendance_percentage = $attendance_stats['total_days'] > 0 
    ? round(($attendance_stats['present_days'] / $attendance_stats['total_days']) * 100, 1) 
    : 0;

// Get marks statistics
$marks_sql = "SELECT 
              COUNT(*) as total_marks,
              AVG((obtained_marks / max_marks) * 100) as average_percentage,
              MAX((obtained_marks / max_marks) * 100) as highest_percentage,
              MIN((obtained_marks / max_marks) * 100) as lowest_percentage
              FROM marks 
              WHERE student_id = ?";
$marks_stats = getRow($conn, $marks_sql, "i", [$student['id']]);

// Get recent announcements
$recent_announcements = getUserAnnouncements($conn, $_SESSION['user_id'], 'student', 5);

// Get recent attendance
$recent_attendance_sql = "SELECT a.*, c.name as class_name, c.section 
                          FROM attendance a 
                          JOIN classes c ON a.class_id = c.id 
                          WHERE a.student_id = ? 
                          ORDER BY a.date DESC 
                          LIMIT 10";
$recent_attendance = getRows($conn, $recent_attendance_sql, "i", [$student['id']]);

// Get recent marks
$recent_marks_sql = "SELECT m.*, sub.name as subject_name, sub.code,
                    ROUND((m.obtained_marks / m.max_marks) * 100, 2) as percentage
                    FROM marks m 
                    JOIN subjects sub ON m.subject_id = sub.id 
                    WHERE m.student_id = ? 
                    ORDER BY m.created_at DESC 
                    LIMIT 5";
$recent_marks = getRows($conn, $recent_marks_sql, "i", [$student['id']]);
?>

<div class="stats-grid">
    <div class="stat-card primary">
        <div class="stat-icon">📊</div>
        <div class="stat-value"><?php echo $attendance_percentage; ?>%</div>
        <div class="stat-label">Attendance Rate</div>
    </div>
    
    <div class="stat-card success">
        <div class="stat-icon">📈</div>
        <div class="stat-value"><?php echo round($marks_stats['average_percentage'], 1); ?>%</div>
        <div class="stat-label">Average Marks</div>
    </div>
    
    <div class="stat-card warning">
        <div class="stat-icon">📚</div>
        <div class="stat-value"><?php echo $marks_stats['total_marks']; ?></div>
        <div class="stat-label">Total Assessments</div>
    </div>
    
    <div class="stat-card danger">
        <div class="stat-icon">🏆</div>
        <div class="stat-value"><?php echo round($marks_stats['highest_percentage'], 1); ?>%</div>
        <div class="stat-label">Best Score</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">My Profile</h3>
        <a href="profile.php" class="btn btn-sm btn-primary">View Full Profile</a>
    </div>
    <div class="card-body">
        <div style="display: flex; align-items: center; gap: 20px;">
            <?php 
            $profile_photo = '';
            if ($student['profile_photo'] && file_exists('../uploads/students/' . $student['profile_photo'])) {
                $profile_photo = '../uploads/students/' . $student['profile_photo'];
            }
            
            if ($profile_photo): ?>
                <img src="<?php echo $profile_photo; ?>" alt="Profile" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover;">
            <?php else: ?>
                <div class="profile-photo" style="width: 100px; height: 100px; font-size: 36px;">
                    <?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?>
                </div>
            <?php endif; ?>
            
            <div style="flex: 1;">
                <h3 style="margin-bottom: 10px;"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; font-size: 14px; color: #7f8c8d;">
                    <div><strong>Roll Number:</strong> <?php echo htmlspecialchars($student['roll_number']); ?></div>
                    <div><strong>Class:</strong> <?php echo htmlspecialchars($student['class_name'] . ' - ' . $student['section']); ?></div>
                    <div><strong>Gender:</strong> <?php echo ucfirst($student['gender']); ?></div>
                    <div><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone'] ?: 'Not provided'); ?></div>
                    <?php if ($student['date_of_birth']): ?>
                        <div><strong>Date of Birth:</strong> <?php echo formatDate($student['date_of_birth']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Attendance Overview</h3>
        <a href="attendance.php" class="btn btn-sm btn-primary">View Details</a>
    </div>
    <div class="card-body">
        <div class="stats-grid">
            <div class="stat-card success">
                <div class="stat-icon">✅</div>
                <div class="stat-value"><?php echo $attendance_stats['present_days']; ?></div>
                <div class="stat-label">Present Days</div>
            </div>
            
            <div class="stat-card danger">
                <div class="stat-icon">❌</div>
                <div class="stat-value"><?php echo $attendance_stats['absent_days']; ?></div>
                <div class="stat-label">Absent Days</div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon">⏰</div>
                <div class="stat-value"><?php echo $attendance_stats['late_days']; ?></div>
                <div class="stat-label">Late Days</div>
            </div>
            
            <div class="stat-card primary">
                <div class="stat-icon">📅</div>
                <div class="stat-value"><?php echo $attendance_stats['total_days']; ?></div>
                <div class="stat-label">Total Days</div>
            </div>
        </div>
        
        <div style="margin-top: 20px;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                <span>Monthly Attendance Progress</span>
                <span><?php echo $attendance_percentage; ?>%</span>
            </div>
            <div class="progress">
                <div class="progress-bar" style="width: <?php echo $attendance_percentage; ?>%; 
                    background: <?php echo $attendance_percentage >= 80 ? '#27ae60' : ($attendance_percentage >= 60 ? '#f39c12' : '#e74c3c'); ?>;">
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Recent Marks</h3>
        <a href="marks.php" class="btn btn-sm btn-primary">View All</a>
    </div>
    <div class="card-body">
        <?php if (!empty($recent_marks)): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Exam Type</th>
                            <th>Marks</th>
                            <th>Percentage</th>
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_marks as $mark): ?>
                            <?php
                            // Calculate grade
                            $percentage = $mark['percentage'];
                            if ($percentage >= 90) {
                                $grade = 'A+';
                                $grade_color = 'success';
                            } elseif ($percentage >= 80) {
                                $grade = 'A';
                                $grade_color = 'success';
                            } elseif ($percentage >= 70) {
                                $grade = 'B+';
                                $grade_color = 'info';
                            } elseif ($percentage >= 60) {
                                $grade = 'B';
                                $grade_color = 'info';
                            } elseif ($percentage >= 50) {
                                $grade = 'C';
                                $grade_color = 'warning';
                            } elseif ($percentage >= 40) {
                                $grade = 'D';
                                $grade_color = 'warning';
                            } else {
                                $grade = 'F';
                                $grade_color = 'danger';
                            }
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($mark['subject_name']); ?></td>
                                <td><?php echo htmlspecialchars($mark['exam_type']); ?></td>
                                <td><?php echo $mark['obtained_marks']; ?> / <?php echo $mark['max_marks']; ?></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span><?php echo $percentage; ?>%</span>
                                        <div class="progress" style="width: 60px; height: 8px;">
                                            <div class="progress-bar" style="width: <?php echo $percentage; ?>%; 
                                                background: <?php echo $percentage >= 60 ? '#27ae60' : ($percentage >= 40 ? '#f39c12' : '#e74c3c'); ?>;">
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $grade_color; ?>"><?php echo $grade; ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                No marks recorded yet
            </p>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Recent Announcements</h3>
        <a href="announcements.php" class="btn btn-sm btn-primary">View All</a>
    </div>
    <div class="card-body">
        <?php if (!empty($recent_announcements)): ?>
            <?php foreach ($recent_announcements as $announcement): ?>
                <div style="padding: 15px 0; border-bottom: 1px solid #e1e8ed;">
                    <div style="display: flex; justify-content: between; align-items: start; gap: 15px;">
                        <div style="flex: 1;">
                            <h4 style="margin-bottom: 8px; color: #2c3e50;">
                                <?php echo htmlspecialchars($announcement['title']); ?>
                            </h4>
                            <p style="color: #7f8c8d; margin-bottom: 8px; line-height: 1.5;">
                                <?php echo htmlspecialchars(substr($announcement['message'], 0, 150)) . (strlen($announcement['message']) > 150 ? '...' : ''); ?>
                            </p>
                            <div style="display: flex; gap: 15px; font-size: 12px; color: #95a5a6;">
                                <span>🎯 <?php echo ucfirst($announcement['target_role']); ?></span>
                                <span>📅 <?php echo formatDate($announcement['created_at']); ?></span>
                                <?php if ($announcement['read_at']): ?>
                                    <span>✅ Read</span>
                                <?php else: ?>
                                    <span>🔔 New</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                No announcements found
            </p>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Quick Actions</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
            <a href="profile.php" class="btn btn-primary" style="text-align: center;">
                👤 View Profile
            </a>
            <a href="attendance.php" class="btn btn-success" style="text-align: center;">
                📋 View Attendance
            </a>
            <a href="marks.php" class="btn btn-warning" style="text-align: center;">
                📝 View Marks
            </a>
            <a href="announcements.php" class="btn btn-danger" style="text-align: center;">
                📢 Announcements
            </a>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
