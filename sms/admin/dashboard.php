<?php
$page_title = 'Admin Dashboard';
require_once '../includes/header.php';

// Get dashboard statistics
$total_students = getTotalCount($conn, 'students');
$total_teachers = getTotalCount($conn, 'teachers');
$total_classes = getTotalCount($conn, 'classes');
$total_announcements = getTotalCount($conn, 'announcements', "status = 'active'");

// Get recent announcements
$recent_announcements = getUserAnnouncements($conn, $_SESSION['user_id'], 'admin', 5);

// Get attendance statistics for current month
$current_month = date('Y-m-01');
$attendance_sql = "SELECT 
                   COUNT(*) as total_attendance,
                   SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count
                   FROM attendance WHERE date >= ?";
$attendance_stats = getRow($conn, $attendance_sql, "s", [$current_month]);
$attendance_rate = $attendance_stats['total_attendance'] > 0 
    ? round(($attendance_stats['present_count'] / $attendance_stats['total_attendance']) * 100, 1) 
    : 0;

// Get class-wise student distribution
$class_distribution_sql = "SELECT c.name, c.section, COUNT(s.id) as student_count 
                          FROM classes c 
                          LEFT JOIN students s ON c.id = s.class_id 
                          GROUP BY c.id, c.name, c.section 
                          ORDER BY student_count DESC 
                          LIMIT 5";
$class_distribution = getRows($conn, $class_distribution_sql);
?>

<div class="stats-grid">
    <div class="stat-card primary">
        <div class="stat-icon">👥</div>
        <div class="stat-value"><?php echo $total_students; ?></div>
        <div class="stat-label">Total Students</div>
    </div>
    
    <div class="stat-card success">
        <div class="stat-icon">👨‍🏫</div>
        <div class="stat-value"><?php echo $total_teachers; ?></div>
        <div class="stat-label">Total Teachers</div>
    </div>
    
    <div class="stat-card warning">
        <div class="stat-icon">🏫</div>
        <div class="stat-value"><?php echo $total_classes; ?></div>
        <div class="stat-label">Total Classes</div>
    </div>
    
    <div class="stat-card danger">
        <div class="stat-icon">📢</div>
        <div class="stat-value"><?php echo $total_announcements; ?></div>
        <div class="stat-label">Active Announcements</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Monthly Attendance Rate</h3>
    </div>
    <div class="card-body">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div class="progress" style="flex: 1; height: 20px;">
                <div class="progress-bar" style="width: <?php echo $attendance_rate; ?>%; background: linear-gradient(90deg, #27ae60, #2ecc71);"></div>
            </div>
            <div style="font-size: 24px; font-weight: bold; color: #27ae60;">
                <?php echo $attendance_rate; ?>%
            </div>
        </div>
        <p style="margin-top: 10px; color: #7f8c8d; font-size: 14px;">
            Based on <?php echo $attendance_stats['total_attendance']; ?> attendance records this month
        </p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Class Distribution</h3>
    </div>
    <div class="card-body">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Class</th>
                        <th>Section</th>
                        <th>Students</th>
                        <th>Progress</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($class_distribution as $class): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($class['name']); ?></td>
                            <td><?php echo htmlspecialchars($class['section']); ?></td>
                            <td><?php echo $class['student_count']; ?></td>
                            <td>
                                <div class="progress" style="width: 100px;">
                                    <div class="progress-bar" style="width: <?php echo $total_students > 0 ? ($class['student_count'] / $total_students) * 100 : 0; ?>%;"></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Student Reports</h3>
    </div>
    <div class="card-body">
        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <!-- Download All Students PDF -->
            <div style="flex: 1; min-width: 250px;">
                <div style="border: 1px solid #e1e8ed; border-radius: 8px; padding: 20px; text-align: center; background: #f8f9fa;">
                    <div style="font-size: 48px; margin-bottom: 15px;">📄</div>
                    <h4 style="margin-bottom: 10px; color: #2c3e50;">All Students Report</h4>
                    <p style="color: #7f8c8d; margin-bottom: 15px; font-size: 14px;">Download complete student list with all details</p>
                    <a href="generate_student_pdf.php" class="btn btn-primary" style="text-decoration: none;">
                        📥 Download PDF
                    </a>
                </div>
            </div>
            
            <!-- Class-wise PDF Download -->
            <div style="flex: 1; min-width: 250px;">
                <div style="border: 1px solid #e1e8ed; border-radius: 8px; padding: 20px; text-align: center; background: #f8f9fa;">
                    <div style="font-size: 48px; margin-bottom: 15px;">🏫</div>
                    <h4 style="margin-bottom: 10px; color: #2c3e50;">Class-wise Reports</h4>
                    <p style="color: #7f8c8d; margin-bottom: 15px; font-size: 14px;">Download student reports by class</p>
                    <form method="GET" action="generate_student_pdf.php" style="display: inline-block;">
                        <select name="class" required style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 10px; width: 100%;">
                            <option value="">Select Class</option>
                            <?php
                            // Get all classes for dropdown
                            $classes_sql = "SELECT id, name, section FROM classes ORDER BY name, section";
                            $all_classes = getRows($conn, $classes_sql);
                            foreach ($all_classes as $class):
                            ?>
                                <option value="<?php echo $class['id']; ?>">
                                    <?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <br>
                        <button type="submit" class="btn btn-success" style="padding: 8px 16px;">
                            📥 Download Class PDF
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div style="margin-top: 20px; padding: 15px; background: #e8f4fd; border-radius: 8px; border-left: 4px solid #3498db;">
            <h5 style="margin-bottom: 10px; color: #2c3e50;">📊 Quick Stats</h5>
            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                <div>
                    <strong>Total Students:</strong> <?php echo $total_students; ?>
                </div>
                <div>
                    <strong>Total Classes:</strong> <?php echo $total_classes; ?>
                </div>
                <div>
                    <strong>PDF Format:</strong> Professional report with table formatting
                </div>
            </div>
        </div>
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
            <a href="students.php?action=add" class="btn btn-primary" style="text-align: center;">
                ➕ Add Student
            </a>
            <a href="teachers.php?action=add" class="btn btn-success" style="text-align: center;">
                ➕ Add Teacher
            </a>
            <a href="classes.php?action=add" class="btn btn-warning" style="text-align: center;">
                ➕ Add Class
            </a>
            <a href="announcements.php?action=add" class="btn btn-danger" style="text-align: center;">
                ➕ Add Announcement
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Student Report Cards</h3>
        <a href="students.php" class="btn btn-sm btn-primary">View All Students</a>
    </div>
    <div class="card-body">
        <form method="GET" action="generate_report_card.php" style="margin-bottom: 20px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 15px; align-items: end;">
                <div>
                    <label for="student_id">Select Student</label>
                    <select id="student_id" name="student_id" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        <option value="">Choose Student</option>
                        <?php
                        $students_sql = "SELECT s.id, s.first_name, s.last_name, s.roll_number, c.name as class_name, c.section 
                                       FROM students s 
                                       LEFT JOIN classes c ON s.class_id = c.id 
                                       JOIN users u ON s.user_id = u.id 
                                       ORDER BY c.name, c.section, s.first_name";
                        $students = getRows($conn, $students_sql);
                        foreach ($students as $student):
                        ?>
                            <option value="<?php echo $student['id']; ?>">
                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name'] . ' (' . $student['class_name'] . ' ' . $student['section'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="exam_type">Exam Type</label>
                    <select id="exam_type" name="exam_type" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        <option value="">Select Exam</option>
                        <option value="mid_term">Mid Term</option>
                        <option value="final_term">Final Term</option>
                        <option value="unit_test_1">Unit Test 1</option>
                        <option value="unit_test_2">Unit Test 2</option>
                    </select>
                </div>
                
                <div>
                    <label for="class_id">Class</label>
                    <select id="class_id" name="class_id" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        <option value="">Choose Class</option>
                        <?php
                        $classes_sql = "SELECT * FROM classes ORDER BY name, section";
                        $classes = getRows($conn, $classes_sql);
                        foreach ($classes as $class):
                        ?>
                            <option value="<?php echo $class['id']; ?>">
                                <?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <button type="submit" class="btn btn-primary">Generate Report Card</button>
                </div>
            </div>
        </form>
        
        <?php
        // Show recent report cards or top performers
        $recent_marks_sql = "SELECT s.first_name, s.last_name, c.name as class_name, c.section, 
                                     sub.name as subject_name, m.obtained_marks, m.max_marks, m.exam_type,
                                     ((m.obtained_marks / m.max_marks) * 100) as percentage
                              FROM marks m 
                              JOIN students s ON m.student_id = s.id 
                              JOIN subjects sub ON m.subject_id = sub.id 
                              JOIN classes c ON s.class_id = c.id 
                              ORDER BY m.created_at DESC 
                              LIMIT 10";
        $recent_marks = getRows($conn, $recent_marks_sql);
        ?>
        
        <?php if (!empty($recent_marks)): ?>
            <h4 style="margin-bottom: 15px; color: #2c3e50;">Recent Performance</h4>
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
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_marks as $mark): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($mark['first_name'] . ' ' . $mark['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($mark['class_name'] . ' ' . $mark['section']); ?></td>
                                <td><?php echo htmlspecialchars($mark['subject_name']); ?></td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $mark['exam_type'])); ?></td>
                                <td><?php echo $mark['obtained_marks']; ?> / <?php echo $mark['max_marks']; ?></td>
                                <td>
                                    <span style="color: <?php echo $mark['percentage'] >= 60 ? '#27ae60' : ($mark['percentage'] >= 40 ? '#f39c12' : '#e74c3c'); ?>">
                                        <?php echo round($mark['percentage'], 1); ?>%
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $grade = '';
                                    if ($mark['percentage'] >= 90) $grade = 'A+';
                                    elseif ($mark['percentage'] >= 80) $grade = 'A';
                                    elseif ($mark['percentage'] >= 70) $grade = 'B+';
                                    elseif ($mark['percentage'] >= 60) $grade = 'B';
                                    elseif ($mark['percentage'] >= 50) $grade = 'C+';
                                    elseif ($mark['percentage'] >= 40) $grade = 'C';
                                    else $grade = 'F';
                                    echo $grade;
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                No marks data available. Generate report cards to see student performance.
            </p>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
