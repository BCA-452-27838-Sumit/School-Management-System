<?php
$page_title = 'View Students';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if teacher is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

require_once '../includes/header.php';
?>

<style>
.profile-photo {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #ddd;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
    color: #6c757d;
    font-weight: bold;
    font-size: 14px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    color: white;
}

.stat-card.primary { background: #007bff; }
.stat-card.success { background: #28a745; }
.stat-card.warning { background: #ffc107; color: #212529; }
.stat-card.danger { background: #dc3545; }

.stat-icon {
    font-size: 2rem;
    margin-bottom: 10px;
}

.stat-value {
    font-size: 2rem;
    font-weight: bold;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.9rem;
    opacity: 0.9;
}

.table-container {
    overflow-x: auto;
}

.table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
}

.table th,
.table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

.table th {
    background-color: #f8f9fa;
    font-weight: bold;
    color: #495057;
}

.badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.badge-info { background-color: #17a2b8; color: white; }
.badge-success { background-color: #28a745; color: white; }
.badge-warning { background-color: #ffc107; color: #212529; }
.badge-danger { background-color: #dc3545; color: white; }
.badge-secondary { background-color: #6c757d; color: white; }

.btn {
    padding: 6px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    text-decoration: none;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.2s;
}

.btn:hover {
    background-color: #f8f9fa;
}

.btn-outline {
    background-color: transparent;
    border-color: #007bff;
    color: #007bff;
}

.btn-outline:hover {
    background-color: #007bff;
    color: white;
}

.progress {
    background-color: #e9ecef;
    border-radius: 4px;
    overflow: hidden;
}

.progress-bar {
    height: 100%;
    transition: width 0.3s ease;
}
</style>

<?php

// Get teacher information
$teacher_sql = "SELECT t.* FROM teachers t WHERE t.user_id = ?";
$teacher = getRow($conn, $teacher_sql, "i", [$_SESSION['user_id']]);

if (!$teacher) {
    showError('Teacher profile not found');
    header('Location: ../login.php');
    exit();
}

// Get teacher's assigned classes
$classes = getTeacherClasses($conn, $teacher['id']);

// Get selected class from GET
$selected_class_id = cleanInput($_GET['class_id'] ?? '');

// Get students for selected class
$students = [];
if ($selected_class_id) {
    $students_sql = "SELECT s.*, c.name as class_name, c.section 
                     FROM students s 
                     JOIN classes c ON s.class_id = c.id 
                     WHERE s.class_id = ? 
                     ORDER BY s.first_name, s.last_name";
    $students = getRows($conn, $students_sql, "i", [$selected_class_id]);
    
    // Get attendance statistics for each student
    if (!empty($students)) {
        $student_ids = array_column($students, 'id');
        $placeholders = str_repeat('?,', count($student_ids) - 1) . '?';
        
        // Get attendance for current month
        $current_month = date('Y-m-01');
        $attendance_sql = "SELECT student_id, status, COUNT(*) as count 
                           FROM attendance 
                           WHERE student_id IN ($placeholders) AND date >= ? 
                           GROUP BY student_id, status";
        $params = array_merge($student_ids, [$current_month]);
        $attendance_data = getRows($conn, $attendance_sql, str_repeat('i', count($student_ids)) . 's', $params);
        
        // Create attendance lookup
        $attendance_lookup = [];
        foreach ($attendance_data as $att) {
            if (!isset($attendance_lookup[$att['student_id']])) {
                $attendance_lookup[$att['student_id']] = ['present' => 0, 'absent' => 0, 'late' => 0];
            }
            $attendance_lookup[$att['student_id']][$att['status']] = $att['count'];
        }
        
        // Get average marks for each student
        $marks_sql = "SELECT student_id, AVG((obtained_marks / max_marks) * 100) as average_percentage 
                      FROM marks 
                      WHERE student_id IN ($placeholders) 
                      GROUP BY student_id";
        $marks_data = getRows($conn, $marks_sql, str_repeat('i', count($student_ids)), $student_ids);
        
        // Create marks lookup
        $marks_lookup = [];
        foreach ($marks_data as $mark) {
            $marks_lookup[$mark['student_id']] = round($mark['average_percentage'], 1);
        }
    }
}
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">View Students</h3>
    </div>
    <div class="card-body">
        <!-- Class Selection -->
        <form method="GET" class="mb-20">
            <div class="form-group">
                <label for="class_id">Select Class *</label>
                <select id="class_id" name="class_id" required onchange="this.form.submit()">
                    <option value="">Select Class</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?php echo $class['id']; ?>" 
                                <?php echo $selected_class_id == $class['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
        
        <?php if ($selected_class_id && !empty($students)): ?>
            <!-- Students Statistics -->
            <div class="stats-grid" style="margin-bottom: 30px;">
                <div class="stat-card primary">
                    <div class="stat-icon">👥</div>
                    <div class="stat-value"><?php echo count($students); ?></div>
                    <div class="stat-label">Total Students</div>
                </div>
                
                <?php
                $total_present = 0;
                $total_absent = 0;
                $total_late = 0;
                
                foreach ($attendance_lookup as $student_att) {
                    $total_present += $student_att['present'];
                    $total_absent += $student_att['absent'];
                    $total_late += $student_att['late'];
                }
                
                $total_attendance = $total_present + $total_absent + $total_late;
                $attendance_rate = $total_attendance > 0 ? round(($total_present / $total_attendance) * 100, 1) : 0;
                ?>
                
                <div class="stat-card success">
                    <div class="stat-icon">✅</div>
                    <div class="stat-value"><?php echo $attendance_rate; ?>%</div>
                    <div class="stat-label">Attendance Rate</div>
                </div>
                
                <?php
                $average_marks = !empty($marks_lookup) ? round(array_sum($marks_lookup) / count($marks_lookup), 1) : 0;
                ?>
                
                <div class="stat-card warning">
                    <div class="stat-icon">📈</div>
                    <div class="stat-value"><?php echo $average_marks; ?>%</div>
                    <div class="stat-label">Average Marks</div>
                </div>
                
                <div class="stat-card danger">
                    <div class="stat-icon">📊</div>
                    <div class="stat-value"><?php echo count($marks_lookup); ?></div>
                    <div class="stat-label">Students with Marks</div>
                </div>
            </div>
            
            <!-- Students Table -->
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Roll Number</th>
                            <th>Gender</th>
                            <th>Phone</th>
                            <th>Attendance (This Month)</th>
                            <th>Average Marks</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <?php
                            $student_attendance = $attendance_lookup[$student['id']] ?? ['present' => 0, 'absent' => 0, 'late' => 0];
                            $student_total_attendance = $student_attendance['present'] + $student_attendance['absent'] + $student_attendance['late'];
                            $student_attendance_rate = $student_total_attendance > 0 ? round(($student_attendance['present'] / $student_total_attendance) * 100, 1) : 0;
                            $student_average_marks = $marks_lookup[$student['id']] ?? 0;
                            ?>
                            <tr>
                                <td>
                                    <?php 
                                    $profile_photo = '';
                                    if ($student['profile_photo'] && file_exists('../uploads/students/' . $student['profile_photo'])) {
                                        $profile_photo = '../uploads/students/' . $student['profile_photo'];
                                    }
                                    
                                    if ($profile_photo): ?>
                                        <img src="<?php echo $profile_photo; ?>" alt="Profile" class="profile-photo">
                                    <?php else: ?>
                                        <div class="profile-photo"><?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                    <?php if ($student['date_of_birth']): ?>
                                        <div style="font-size: 12px; color: #7f8c8d;">
                                            DOB: <?php echo formatDate($student['date_of_birth']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $student['gender'] === 'male' ? 'info' : ($student['gender'] === 'female' ? 'success' : 'warning'); ?>">
                                        <?php echo ucfirst($student['gender']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($student['phone'] ?: '-'); ?></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span><?php echo $student_attendance_rate; ?>%</span>
                                        <div class="progress" style="width: 60px; height: 8px;">
                                            <div class="progress-bar" style="width: <?php echo $student_attendance_rate; ?>%; 
                                                background: <?php echo $student_attendance_rate >= 80 ? '#27ae60' : ($student_attendance_rate >= 60 ? '#f39c12' : '#e74c3c'); ?>;">
                                            </div>
                                        </div>
                                    </div>
                                    <div style="font-size: 11px; color: #7f8c8d; margin-top: 3px;">
                                        P: <?php echo $student_attendance['present']; ?> | 
                                        A: <?php echo $student_attendance['absent']; ?> | 
                                        L: <?php echo $student_attendance['late']; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($student_average_marks > 0): ?>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <span><?php echo $student_average_marks; ?>%</span>
                                            <div class="progress" style="width: 60px; height: 8px;">
                                                <div class="progress-bar" style="width: <?php echo $student_average_marks; ?>%; 
                                                    background: <?php echo $student_average_marks >= 60 ? '#27ae60' : ($student_average_marks >= 40 ? '#f39c12' : '#e74c3c'); ?>;">
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">No Marks</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                        <a href="student_details.php?id=<?php echo $student['id']; ?>" 
                                           class="btn btn-sm btn-outline">View Details</a>
                                        <a href="attendance.php?class_id=<?php echo $selected_class_id; ?>#student-<?php echo $student['id']; ?>" 
                                           class="btn btn-sm btn-outline">Mark Attendance</a>
                                        <a href="marks.php?class_id=<?php echo $selected_class_id; ?>&subject_id=<?php echo $subjects[0]['id'] ?? ''; ?>#student-<?php echo $student['id']; ?>" 
                                           class="btn btn-sm btn-outline">Enter Marks</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Class Overview -->
            <div class="card" style="margin-top: 30px;">
                <div class="card-header">
                    <h4 class="card-title">Class Overview</h4>
                </div>
                <div class="card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                        <div>
                            <div style="font-size: 24px; font-weight: bold; color: #667eea;"><?php echo count($students); ?></div>
                            <div style="color: #7f8c8d; font-size: 14px;">Total Students</div>
                        </div>
                        <div>
                            <div style="font-size: 24px; font-weight: bold; color: #27ae60;"><?php echo $attendance_rate; ?>%</div>
                            <div style="color: #7f8c8d; font-size: 14px;">Class Attendance Rate</div>
                        </div>
                        <div>
                            <div style="font-size: 24px; font-weight: bold; color: #f39c12;"><?php echo $average_marks; ?>%</div>
                            <div style="color: #7f8c8d; font-size: 14px;">Class Average Marks</div>
                        </div>
                        <div>
                            <div style="font-size: 24px; font-weight: bold; color: #e74c3c;"><?php echo count($marks_lookup); ?></div>
                            <div style="color: #7f8c8d; font-size: 14px;">Students with Marks</div>
                        </div>
                    </div>
                    
                    <!-- Performance Distribution -->
                    <?php if (!empty($marks_lookup)): ?>
                        <div style="margin-top: 30px;">
                            <h5>Performance Distribution</h5>
                            <?php
                            $excellent = 0; $good = 0; $average = 0; $poor = 0;
                            foreach ($marks_lookup as $marks) {
                                if ($marks >= 80) $excellent++;
                                elseif ($marks >= 60) $good++;
                                elseif ($marks >= 40) $average++;
                                else $poor++;
                            }
                            ?>
                            <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 15px;">
                                <span class="badge badge-success">Excellent (80%+): <?php echo $excellent; ?></span>
                                <span class="badge badge-info">Good (60-79%): <?php echo $good; ?></span>
                                <span class="badge badge-warning">Average (40-59%): <?php echo $average; ?></span>
                                <span class="badge badge-danger">Poor (<40%): <?php echo $poor; ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        <?php elseif ($selected_class_id): ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                No students found in this class.
            </p>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                Please select a class to view students.
            </p>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
