<?php
$page_title = 'My Classes';
require_once '../includes/header.php';

// Get teacher information
$teacher_sql = "SELECT t.* FROM teachers t WHERE t.user_id = ?";
$teacher = getRow($conn, $teacher_sql, "i", [$_SESSION['user_id']]);

if (!$teacher) {
    showError('Teacher profile not found');
    header('Location: dashboard.php');
    exit();
}

// Get teacher's assigned classes
$classes = getTeacherClasses($conn, $_SESSION['user_id']);
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">My Classes</h3>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>
    <div class="card-body">
        <?php if (!empty($classes)): ?>
            <div class="stats-grid" style="margin-bottom: 30px;">
                <?php foreach ($classes as $class): ?>
                    <?php
                    // Get student count for this class
                    $student_count_sql = "SELECT COUNT(*) as count FROM students WHERE class_id = ?";
                    $student_count = getRow($conn, $student_count_sql, "i", [$class['id']]);
                    
                    // Get subject count for this class
                    $subject_count_sql = "SELECT COUNT(DISTINCT m.subject_id) as count FROM marks m 
                                          JOIN subjects s ON m.subject_id = s.id 
                                          WHERE m.student_id IN (SELECT id FROM students WHERE class_id = ?)";
                    $subject_count = getRow($conn, $subject_count_sql, "i", [$class['id']]);
                    ?>
                    <div class="stat-card primary">
                        <div class="stat-icon">🏫</div>
                        <div class="stat-value"><?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?></div>
                        <div class="stat-label"><?php echo htmlspecialchars($class['name']); ?></div>
                    </div>
                    
                    <div class="stat-card success">
                        <div class="stat-icon">👥</div>
                        <div class="stat-value"><?php echo $student_count['count']; ?></div>
                        <div class="stat-label">Students</div>
                    </div>
                    
                    <div class="stat-card warning">
                        <div class="stat-icon">📚</div>
                        <div class="stat-value"><?php echo $subject_count['count']; ?></div>
                        <div class="stat-label">Subjects</div>
                    </div>
                    
                    <div class="stat-card info">
                        <div class="stat-icon">📊</div>
                        <div class="stat-value">
                            <?php
                            // Get attendance rate for this class (current month)
                            $current_month = date('Y-m-01');
                            $attendance_sql = "SELECT 
                                              COUNT(*) as total_days,
                                              SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days
                                              FROM attendance a 
                                              JOIN students s ON a.student_id = s.id 
                                              WHERE a.class_id = ? AND a.date >= ?";
                            $attendance_stats = getRow($conn, $attendance_sql, "is", [$class['id'], $current_month]);
                            
                            $attendance_rate = $attendance_stats['total_days'] > 0 
                                ? round(($attendance_stats['present_days'] / $attendance_stats['total_days']) * 100, 1) 
                                : 0;
                            ?>
                            <?php echo $attendance_rate; ?>%
                        </div>
                        <div class="stat-label">Monthly Attendance</div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Classes Table -->
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Class Name</th>
                            <th>Section</th>
                            <th>Students</th>
                            <th>Subjects</th>
                            <th>Monthly Attendance</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classes as $class): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($class['section']); ?></td>
                                <td>
                                    <?php
                                    $student_count_sql = "SELECT COUNT(*) as count FROM students WHERE class_id = ?";
                                    $student_count = getRow($conn, $student_count_sql, "i", [$class['id']]);
                                    echo $student_count['count'];
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    $subject_count_sql = "SELECT COUNT(DISTINCT m.subject_id) as count FROM marks m 
                                                          JOIN subjects s ON m.subject_id = s.id 
                                                          WHERE m.student_id IN (SELECT id FROM students WHERE class_id = ?)";
                                    $subject_count = getRow($conn, $subject_count_sql, "i", [$class['id']]);
                                    echo $subject_count['count'];
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    $current_month = date('Y-m-01');
                                    $attendance_sql = "SELECT 
                                                      COUNT(*) as total_days,
                                                      SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days
                                                      FROM attendance a 
                                                      JOIN students s ON a.student_id = s.id 
                                                      WHERE a.class_id = ? AND a.date >= ?";
                                    $attendance_stats = getRow($conn, $attendance_sql, "is", [$class['id'], $current_month]);
                                    
                                    $attendance_rate = $attendance_stats['total_days'] > 0 
                                        ? round(($attendance_stats['present_days'] / $attendance_stats['total_days']) * 100, 1) 
                                        : 0;
                                    ?>
                                    <?php echo $attendance_rate; ?>%
                                </div>
                                <td>
                                    <?php echo formatDate($current_month); ?> - <?php echo date('F Y'); ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 10px;">
                                        <a href="students.php?class_id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline">View Students</a>
                                        <a href="attendance.php?class_id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline">Mark Attendance</a>
                                        <a href="marks.php?class_id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline">Enter Marks</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 30px; color: #7f8c8d;">
                <h4>No Classes Assigned</h4>
                <p>You haven't been assigned to any classes yet. Please contact the administrator.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
