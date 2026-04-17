<?php
$page_title = 'Teacher Dashboard';
require_once '../includes/header.php';

// Get teacher information
$teacher_sql = "SELECT t.* FROM teachers t WHERE t.user_id = ?";
$teacher = getRow($conn, $teacher_sql, "i", [$_SESSION['user_id']]);

if (!$teacher) {
    showError('Teacher profile not found');
    header('Location: ../login.php');
    exit();
}

// Get teacher's assigned classes (using user_id since classes are assigned to user_id)
$classes = getTeacherClasses($conn, $_SESSION['user_id']);

// Get teacher's assigned subjects
$subjects = getTeacherSubjects($conn, $teacher['id']);

// Get recent announcements
$recent_announcements = getUserAnnouncements($conn, $_SESSION['user_id'], 'teacher', 5);

// Get today's attendance marked by this teacher
$today = date('Y-m-d');
$attendance_sql = "SELECT COUNT(*) as count FROM attendance WHERE marked_by = ? AND date = ?";
$today_attendance = getRow($conn, $attendance_sql, "is", [$_SESSION['user_id'], $today]);

// Get total students in teacher's classes (using the teacher_id that matches class assignments)
$total_students_sql = "SELECT COUNT(DISTINCT s.id) as count 
                       FROM students s 
                       JOIN classes c ON s.class_id = c.id 
                       WHERE c.teacher_id = ?";
$total_students = getRow($conn, $total_students_sql, "i", [$_SESSION['user_id']]);

// Get recent marks entered by this teacher
$recent_marks_sql = "SELECT m.*, s.first_name, s.last_name, sub.name as subject_name, c.name as class_name 
                     FROM marks m 
                     JOIN students s ON m.student_id = s.id 
                     JOIN subjects sub ON m.subject_id = sub.id 
                     JOIN classes c ON m.class_id = c.id 
                     WHERE m.entered_by = ? 
                     ORDER BY m.created_at DESC 
                     LIMIT 5";
$recent_marks = getRows($conn, $recent_marks_sql, "i", [$_SESSION['user_id']]);
?>

<div class="stats-grid">
    <div class="stat-card primary">
        <div class="stat-icon">🏫</div>
        <div class="stat-value"><?php echo count($classes); ?></div>
        <div class="stat-label">Assigned Classes</div>
    </div>
    
    <div class="stat-card success">
        <div class="stat-icon">📚</div>
        <div class="stat-value"><?php echo count($subjects); ?></div>
        <div class="stat-label">Assigned Subjects</div>
    </div>
    
    <div class="stat-card warning">
        <div class="stat-icon">👥</div>
        <div class="stat-value"><?php echo $total_students['count']; ?></div>
        <div class="stat-label">Total Students</div>
    </div>
    
    <div class="stat-card danger">
        <div class="stat-icon">📋</div>
        <div class="stat-value"><?php echo $today_attendance['count']; ?></div>
        <div class="stat-label">Today's Attendance</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">My Classes & Subjects</h3>
    </div>
    <div class="card-body">
        <?php if (!empty($classes)): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Section</th>
                            <th>Students</th>
                            <th>Subjects</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classes as $class): ?>
                            <?php
                            $student_count = getStudentCountByClass($conn, $class['id']);
                            $class_subjects = getTeacherSubjects($conn, $teacher['id'], $class['id']);
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($class['name']); ?></td>
                                <td><?php echo htmlspecialchars($class['section']); ?></td>
                                <td>
                                    <span class="badge badge-info"><?php echo $student_count; ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($class_subjects)): ?>
                                        <?php foreach ($class_subjects as $subject): ?>
                                            <span class="badge badge-primary" style="margin-right: 5px;">
                                                <?php echo htmlspecialchars($subject['name']); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="badge badge-warning">No subjects</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <a href="attendance.php?class_id=<?php echo $class['id']; ?>" 
                                           class="btn btn-sm btn-outline">Mark Attendance</a>
                                        <a href="marks.php?class_id=<?php echo $class['id']; ?>" 
                                           class="btn btn-sm btn-outline">Enter Marks</a>
                                        <a href="students.php?class_id=<?php echo $class['id']; ?>" 
                                           class="btn btn-sm btn-outline">View Students</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                You have not been assigned to any classes yet. Please contact the administrator.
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
        <h3 class="card-title">Recent Marks Entered</h3>
        <a href="marks.php" class="btn btn-sm btn-primary">View All</a>
    </div>
    <div class="card-body">
        <?php if (!empty($recent_marks)): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Class</th>
                            <th>Subject</th>
                            <th>Exam Type</th>
                            <th>Marks</th>
                            <th>Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_marks as $mark): ?>
                            <?php
                            $percentage = round(($mark['obtained_marks'] / $mark['max_marks']) * 100, 1);
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($mark['first_name'] . ' ' . $mark['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($mark['class_name']); ?></td>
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
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                No marks entered yet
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
            <?php if (!empty($classes)): ?>
                <a href="attendance.php" class="btn btn-primary" style="text-align: center;">
                    📋 Mark Attendance
                </a>
                <a href="marks.php" class="btn btn-success" style="text-align: center;">
                    📝 Enter Marks
                </a>
                <a href="students.php" class="btn btn-warning" style="text-align: center;">
                    👥 View Students
                </a>
                <a href="announcements.php?action=add" class="btn btn-danger" style="text-align: center;">
                    📢 Create Announcement
                </a>
            <?php else: ?>
                <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                    You need to be assigned to classes to access these features.
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
