<?php
$page_title = 'Mark Attendance';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in
requireLogin();

// Get teacher information
$teacher_sql = "SELECT t.* FROM teachers t WHERE t.user_id = ?";
$teacher = getRow($conn, $teacher_sql, "i", [$_SESSION['user_id']]);

if (!$teacher) {
    showError('Teacher profile not found');
    header('Location: ../login.php');
    exit();
}

// Get teacher's assigned classes
$classes = getTeacherClasses($conn, $_SESSION['user_id']);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_id = cleanInput($_POST['class_id'] ?? '');
    $attendance_date = cleanInput($_POST['attendance_date'] ?? '');
    $attendance_data = $_POST['attendance'] ?? [];
    
    if (empty($class_id) || empty($attendance_date)) {
    showError('Please select class and date');
} else if (empty($attendance_data)) {
    showError('Please mark attendance for at least one student');
} else {
    $success_count = 0;
    $error_count = 0;
    $processed_count = 0;
    
    foreach ($attendance_data as $student_id => $status) {
        $processed_count++;
        $remarks = cleanInput($_POST['remarks'][$student_id] ?? '');
        
        if (in_array($status, ['present', 'absent', 'late'])) {
            // Check if attendance already exists for this student and date
            $existing_sql = "SELECT id FROM attendance WHERE student_id = ? AND date = ?";
            $existing = getRow($conn, $existing_sql, "is", [$student_id, $attendance_date]);
            
            if ($existing) {
                // Update existing attendance
                $sql = "UPDATE attendance SET status = ?, remarks = ?, marked_by = ? WHERE id = ?";
                $result = updateData($conn, $sql, "ssii", [$status, $remarks, $_SESSION['user_id'], $existing['id']]);
                
                if ($result !== false && $result >= 0) {
                    $success_count++;
                } else {
                    $error_count++;
                }
            } else {
                // Insert new attendance
                $sql = "INSERT INTO attendance (student_id, class_id, date, status, remarks, marked_by) VALUES (?, ?, ?, ?, ?, ?)";
                $result = insertData($conn, $sql, "issssi", [
                    $student_id, $class_id, $attendance_date, $status, $remarks, $_SESSION['user_id']
                ]);
                
                if ($result) {
                    $success_count++;
                } else {
                    $error_count++;
                }
            }
        }
    }    
        if ($error_count === 0) {
            showSuccess("Attendance marked successfully for {$success_count} students");
        } else {
            showError("Attendance processed for {$processed_count} students. Success: {$success_count}, Failed: {$error_count}.");
        }
        
        header('Location: attendance.php');
        exit();
    }
}

require_once '../includes/header.php';

// Get selected class and date from GET parameters
$selected_class_id = cleanInput($_GET['class_id'] ?? '');
$selected_date = cleanInput($_GET['date'] ?? date('Y-m-d'));

// Get students for selected class
$students = [];
if ($selected_class_id) {
    $students_sql = "SELECT s.* FROM students s WHERE s.class_id = ? ORDER BY s.first_name, s.last_name";
    $students = getRows($conn, $students_sql, "i", [$selected_class_id]);
    
    // Get existing attendance for the selected date
    if (!empty($students)) {
        $student_ids = array_column($students, 'id');
        $placeholders = str_repeat('?,', count($student_ids) - 1) . '?';
        $attendance_sql = "SELECT * FROM attendance WHERE student_id IN ($placeholders) AND date = ?";
        $params = array_merge($student_ids, [$selected_date]);
        $existing_attendance = getRows($conn, $attendance_sql, str_repeat('i', count($student_ids)) . 's', $params);
        
        // Create attendance lookup array
        $attendance_lookup = [];
        foreach ($existing_attendance as $att) {
            $attendance_lookup[$att['student_id']] = $att;
        }
    }
}
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Mark Attendance</h3>
    </div>
    <div class="card-body">
        <!-- Class and Date Selection -->
        <form method="GET" class="mb-20">
            <div class="form-row">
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
                
                <div class="form-group">
                    <label for="date">Attendance Date *</label>
                    <input type="date" id="date" name="date" required 
                           value="<?php echo $selected_date; ?>"
                           max="<?php echo date('Y-m-d'); ?>"
                           onchange="this.form.submit()">
                </div>
            </div>
        </form>
        
        <?php if ($selected_class_id && !empty($students)): ?>
            <!-- Attendance Form -->
            <form method="POST">
                <input type="hidden" name="class_id" value="<?php echo $selected_class_id; ?>">
                <input type="hidden" name="attendance_date" value="<?php echo $selected_date; ?>">
                
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Roll Number</th>
                                <th>Status</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <?php
                                $existing_attendance = $attendance_lookup[$student['id']] ?? null;
                                $current_status = $existing_attendance['status'] ?? 'present';
                                $current_remarks = $existing_attendance['remarks'] ?? '';
                                ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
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
                                            
                                            <span><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                                    <td>
                                        <div style="display: flex; gap: 10px;">
                                            <label style="display: flex; align-items: center; gap: 5px;">
                                                <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="present" 
                                                       <?php echo $current_status === 'present' ? 'checked' : ''; ?>>
                                                <span class="badge badge-success">Present</span>
                                            </label>
                                            <label style="display: flex; align-items: center; gap: 5px;">
                                                <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="absent" 
                                                       <?php echo $current_status === 'absent' ? 'checked' : ''; ?>>
                                                <span class="badge badge-danger">Absent</span>
                                            </label>
                                            <label style="display: flex; align-items: center; gap: 5px;">
                                                <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="late" 
                                                       <?php echo $current_status === 'late' ? 'checked' : ''; ?>>
                                                <span class="badge badge-warning">Late</span>
                                            </label>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" name="remarks[<?php echo $student['id']; ?>]" 
                                               value="<?php echo htmlspecialchars($current_remarks); ?>"
                                               placeholder="Optional remarks" style="width: 200px;">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Attendance</button>
                    <a href="attendance.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
            
            <!-- Attendance Summary -->
            <?php if (!empty($attendance_lookup)): ?>
                <div class="card" style="margin-top: 30px;">
                    <div class="card-header">
                        <h4 class="card-title">Current Attendance Summary</h4>
                    </div>
                    <div class="card-body">
                        <?php
                        $present_count = 0;
                        $absent_count = 0;
                        $late_count = 0;
                        
                        foreach ($attendance_lookup as $att) {
                            switch($att['status']) {
                                case 'present': $present_count++; break;
                                case 'absent': $absent_count++; break;
                                case 'late': $late_count++; break;
                            }
                        }
                        
                        $total_marked = count($attendance_lookup);
                        $total_students = count($students);
                        $unmarked = $total_students - $total_marked;
                        ?>
                        
                        <div class="stats-grid">
                            <div class="stat-card success">
                                <div class="stat-icon">✅</div>
                                <div class="stat-value"><?php echo $present_count; ?></div>
                                <div class="stat-label">Present</div>
                            </div>
                            
                            <div class="stat-card danger">
                                <div class="stat-icon">❌</div>
                                <div class="stat-value"><?php echo $absent_count; ?></div>
                                <div class="stat-label">Absent</div>
                            </div>
                            
                            <div class="stat-card warning">
                                <div class="stat-icon">⏰</div>
                                <div class="stat-value"><?php echo $late_count; ?></div>
                                <div class="stat-label">Late</div>
                            </div>
                            
                            <div class="stat-card primary">
                                <div class="stat-icon">📊</div>
                                <div class="stat-value"><?php echo $unmarked; ?></div>
                                <div class="stat-label">Not Marked</div>
                            </div>
                        </div>
                        
                        <div style="margin-top: 20px; text-align: center; color: #7f8c8d;">
                            <?php echo $total_marked; ?> of <?php echo $total_students; ?> students marked (<?php echo round(($total_marked / $total_students) * 100, 1); ?>%)
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
        <?php elseif ($selected_class_id): ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                No students found in this class.
            </p>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                Please select a class to mark attendance.
            </p>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
