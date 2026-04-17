<?php
$page_title = 'Enter Marks';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Handle form submission BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_id = cleanInput($_POST['class_id'] ?? '');
    $subject_id = cleanInput($_POST['subject_id'] ?? '');
    $exam_type = cleanInput($_POST['exam_type'] ?? '');
    $max_marks = cleanInput($_POST['max_marks'] ?? '');
    $semester = cleanInput($_POST['semester'] ?? '');
    $academic_year = cleanInput($_POST['academic_year'] ?? '');
    $marks_data = $_POST['marks'] ?? [];
    
    if (empty($class_id) || empty($subject_id) || empty($exam_type) || empty($max_marks) || empty($marks_data)) {
        showError('Please fill all required fields and enter marks for all students');
    } else {
        $success_count = 0;
        $error_count = 0;
        
        foreach ($marks_data as $student_id => $obtained_marks) {
            // Debug: Log the data being processed
            error_log("Processing student_id: $student_id, obtained_marks: $obtained_marks");
            
            if ($obtained_marks !== '' && $obtained_marks !== null) {
                $obtained_marks = floatval($obtained_marks);
                
                // Debug: Log converted marks
                error_log("Converted obtained_marks: $obtained_marks, max_marks: $max_marks");
                
                // Validate marks
                if ($obtained_marks < 0 || $obtained_marks > $max_marks) {
                    error_log("Validation failed: marks out of range");
                    $error_count++;
                    continue;
                }
                
                // Check if marks already exist for this student, subject, and exam type
                $check_sql = "SELECT id FROM marks WHERE student_id = ? AND subject_id = ? AND exam_type = ?";
                $existing = getRow($conn, $check_sql, "iis", [$student_id, $subject_id, $exam_type]);
                
                error_log("Existing marks check: " . ($existing ? "Found ID " . $existing['id'] : "Not found"));
                
                if ($existing) {
                    // Update existing marks
                    $update_sql = "UPDATE marks SET obtained_marks = ?, max_marks = ?, semester = ?, academic_year = ?, entered_by = ? WHERE id = ?";
                    $result = updateData($conn, $update_sql, "ddssii", [
                        $obtained_marks, $max_marks, $semester, $academic_year, $_SESSION['user_id'], $existing['id']
                    ]);
                    
                    error_log("Update result: $result");
                    
                    if ($result) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                } else {
                    // Insert new marks
                    $sql = "INSERT INTO marks (student_id, subject_id, class_id, exam_type, max_marks, obtained_marks, semester, academic_year, entered_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $result = insertData($conn, $sql, "iiisddssi", [
                        $student_id, $subject_id, $class_id, $exam_type, $max_marks, $obtained_marks, $semester, $academic_year, $_SESSION['user_id']
                    ]);
                    
                    error_log("Insert result: $result");
                    
                    if ($result) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                }
            } else {
                error_log("Skipping empty marks for student_id: $student_id");
            }
        }
        
        if ($error_count === 0) {
            showSuccess("Marks entered successfully for {$success_count} students.");
        } else {
            showError("Marks entered for {$success_count} students. Failed for {$error_count} students.");
        }
        
        header('Location: marks.php');
        exit();
    }
}

require_once '../includes/header.php';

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

// Get selected parameters from GET
$selected_class_id = cleanInput($_GET['class_id'] ?? '');
$selected_subject_id = cleanInput($_GET['subject_id'] ?? '');

// Get subjects for selected class (all subjects like admin)
$subjects = [];
if ($selected_class_id) {
    $subjects_sql = "SELECT s.* FROM subjects s ORDER BY s.name";
    $subjects = getRows($conn, $subjects_sql);
}

// Get students for selected class
$students = [];
if ($selected_class_id) {
    $students_sql = "SELECT s.* FROM students s WHERE s.class_id = ? ORDER BY s.first_name, s.last_name";
    $students = getRows($conn, $students_sql, "i", [$selected_class_id]);
    
    // Get existing marks for selected subject and exam type
    if (!empty($students) && $selected_subject_id) {
        $student_ids = array_column($students, 'id');
        $placeholders = str_repeat('?,', count($student_ids) - 1) . '?';
        $exam_type = cleanInput($_GET['exam_type'] ?? '');
        
        if ($exam_type) {
            $marks_sql = "SELECT * FROM marks WHERE student_id IN ($placeholders) AND subject_id = ? AND exam_type = ?";
            $params = array_merge($student_ids, [$selected_subject_id, $exam_type]);
            $existing_marks = getRows($conn, $marks_sql, str_repeat('i', count($student_ids)) . 'is', $params);
            
            // Create marks lookup array
            $marks_lookup = [];
            foreach ($existing_marks as $mark) {
                $marks_lookup[$mark['student_id']] = $mark;
            }
        }
    }
}
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Enter Marks</h3>
    </div>
    <div class="card-body">
        <!-- Class and Subject Selection -->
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
                    <label for="subject_id">Select Subject *</label>
                    <select id="subject_id" name="subject_id" required onchange="this.form.submit()">
                        <option value="">Select Subject</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo $subject['id']; ?>" 
                                    <?php echo $selected_subject_id == $subject['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="exam_type">Exam Type *</label>
                    <select id="exam_type" name="exam_type" required onchange="this.form.submit()">
                        <option value="">Select Exam Type</option>
                        <option value="Mid Term" <?php echo (cleanInput($_GET['exam_type'] ?? '') === 'Mid Term') ? 'selected' : ''; ?>>Mid Term</option>
                        <option value="Final Term" <?php echo (cleanInput($_GET['exam_type'] ?? '') === 'Final Term') ? 'selected' : ''; ?>>Final Term</option>
                        <option value="Quiz" <?php echo (cleanInput($_GET['exam_type'] ?? '') === 'Quiz') ? 'selected' : ''; ?>>Quiz</option>
                        <option value="Assignment" <?php echo (cleanInput($_GET['exam_type'] ?? '') === 'Assignment') ? 'selected' : ''; ?>>Assignment</option>
                        <option value="Practical" <?php echo (cleanInput($_GET['exam_type'] ?? '') === 'Practical') ? 'selected' : ''; ?>>Practical</option>
                    </select>
                </div>
            </div>
        </form>
        
        <?php if ($selected_class_id && $selected_subject_id && cleanInput($_GET['exam_type'] ?? '')): ?>
            <!-- Marks Entry Form -->
            <form method="POST">
                <input type="hidden" name="class_id" value="<?php echo $selected_class_id; ?>">
                <input type="hidden" name="subject_id" value="<?php echo $selected_subject_id; ?>">
                <input type="hidden" name="exam_type" value="<?php echo cleanInput($_GET['exam_type'] ?? ''); ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="max_marks">Maximum Marks *</label>
                        <input type="number" id="max_marks" name="max_marks" required min="1" step="0.01" value="100">
                    </div>
                    
                    <div class="form-group">
                        <label for="semester">Semester</label>
                        <input type="text" id="semester" name="semester" placeholder="e.g., First Semester">
                    </div>
                    
                    <div class="form-group">
                        <label for="academic_year">Academic Year</label>
                        <input type="text" id="academic_year" name="academic_year" value="<?php echo date('Y') . '-' . (date('Y') + 1); ?>">
                    </div>
                </div>
                
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Roll Number</th>
                                <th>Obtained Marks</th>
                                <th>Percentage</th>
                                <th>Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <?php
                                $existing_mark = $marks_lookup[$student['id']] ?? null;
                                $current_marks = $existing_mark['obtained_marks'] ?? '';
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
                                        <input type="number" name="marks[<?php echo $student['id']; ?>]" 
                                               value="<?php echo htmlspecialchars($current_marks); ?>"
                                               placeholder="Enter marks" step="0.01" min="0"
                                               class="marks-input" data-student-id="<?php echo $student['id']; ?>"
                                               onchange="calculatePercentage(this)">
                                    </td>
                                    <td>
                                        <span id="percentage-<?php echo $student['id']; ?>" class="percentage-display">-</span>
                                    </td>
                                    <td>
                                        <span id="grade-<?php echo $student['id']; ?>" class="grade-display badge badge-secondary">-</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Marks</button>
                    <a href="marks.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
            
            <!-- Report Cards Section -->
            <?php if (!empty($marks_lookup)): ?>
                <div class="card" style="margin-top: 30px;">
                    <div class="card-header">
                        <h4 class="card-title">Student Report Cards</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Roll Number</th>
                                        <th>Marks Obtained</th>
                                        <th>Percentage</th>
                                        <th>Grade</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student): ?>
                                        <?php if (isset($marks_lookup[$student['id']])): ?>
                                            <?php 
                                            $mark = $marks_lookup[$student['id']];
                                            $percentage = ($mark['max_marks'] > 0) ? round(($mark['obtained_marks'] / $mark['max_marks']) * 100, 1) : 0;
                                            
                                            if ($percentage >= 90) $grade = 'A+';
                                            elseif ($percentage >= 80) $grade = 'A';
                                            elseif ($percentage >= 70) $grade = 'B+';
                                            elseif ($percentage >= 60) $grade = 'B';
                                            elseif ($percentage >= 50) $grade = 'C';
                                            elseif ($percentage >= 40) $grade = 'D';
                                            else $grade = 'F';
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
                                                <td><?php echo htmlspecialchars($student['roll_number'] ?? 'N/A'); ?></td>
                                                <td><?php echo $mark['obtained_marks']; ?> / <?php echo $mark['max_marks']; ?></td>
                                                <td><?php echo $percentage; ?>%</td>
                                                <td><span class="badge badge-<?php echo ($grade == 'F') ? 'danger' : (($grade == 'A+' || $grade == 'A') ? 'success' : 'info'); ?>"><?php echo $grade; ?></span></td>
                                                <td>
                                                    <a href="generate_report_card.php?student_id=<?php echo $student['id']; ?>&class_id=<?php echo $selected_class_id; ?>&subject_id=<?php echo $selected_subject_id; ?>&exam_type=<?php echo urlencode(cleanInput($_GET['exam_type'] ?? '')); ?>" class="btn btn-sm btn-primary" target="_blank">
                                                        <i class="fas fa-file-pdf"></i> Report Card
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Marks Summary -->
            <?php if (!empty($marks_lookup)): ?>
                <div class="card" style="margin-top: 30px;">
                    <div class="card-header">
                        <h4 class="card-title">Current Marks Summary</h4>
                    </div>
                    <div class="card-body">
                        <?php
                        $total_students = count($students);
                        $marked_students = count($marks_lookup);
                        $unmarked_students = $total_students - $marked_students;
                        
                        if ($marked_students > 0 && !empty($marks_lookup)) {
                            $total_obtained = array_sum(array_column($marks_lookup, 'obtained_marks'));
                            $max_marks_per_student = $marks_lookup[0]['max_marks'] ?? 0;
                            $total_max = $max_marks_per_student * $marked_students;
                            
                            if ($total_max > 0) {
                                $class_average = round(($total_obtained / $total_max) * 100, 1);
                            } else {
                                $class_average = 0;
                            }
                            
                            $grades = ['A+' => 0, 'A' => 0, 'B+' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
                            foreach ($marks_lookup as $mark) {
                                if ($mark['max_marks'] > 0) {
                                    $percentage = ($mark['obtained_marks'] / $mark['max_marks']) * 100;
                                } else {
                                    $percentage = 0;
                                }
                                
                                if ($percentage >= 90) $grades['A+']++;
                                elseif ($percentage >= 80) $grades['A']++;
                                elseif ($percentage >= 70) $grades['B+']++;
                                elseif ($percentage >= 60) $grades['B']++;
                                elseif ($percentage >= 50) $grades['C']++;
                                elseif ($percentage >= 40) $grades['D']++;
                                else $grades['F']++;
                            }
                        }
                        ?>
                        
                        <div class="stats-grid">
                            <div class="stat-card primary">
                                <div class="stat-icon">📊</div>
                                <div class="stat-value"><?php echo $marked_students; ?></div>
                                <div class="stat-label">Marks Entered</div>
                            </div>
                            
                            <div class="stat-card success">
                                <div class="stat-icon">📈</div>
                                <div class="stat-value"><?php echo $class_average ?? 0; ?>%</div>
                                <div class="stat-label">Class Average</div>
                            </div>
                            
                            <div class="stat-card warning">
                                <div class="stat-icon">📝</div>
                                <div class="stat-value"><?php echo $unmarked_students; ?></div>
                                <div class="stat-label">Not Marked</div>
                            </div>
                            
                            <div class="stat-card danger">
                                <div class="stat-icon">👥</div>
                                <div class="stat-value"><?php echo $total_students; ?></div>
                                <div class="stat-label">Total Students</div>
                            </div>
                        </div>
                        
                        <?php if (!empty($grades)): ?>
                            <div style="margin-top: 20px;">
                                <h5>Grade Distribution:</h5>
                                <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px;">
                                    <?php foreach ($grades as $grade => $count): ?>
                                        <?php if ($count > 0): ?>
                                            <span class="badge badge-<?php echo in_array($grade, ['A+', 'A']) ? 'success' : (in_array($grade, ['B+', 'B']) ? 'info' : (in_array($grade, ['C', 'D']) ? 'warning' : 'danger')); ?>">
                                                <?php echo $grade; ?>: <?php echo $count; ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
        <?php elseif ($selected_class_id && $selected_subject_id): ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                Please select an exam type to continue.
            </p>
        <?php elseif ($selected_class_id): ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                Please select a subject to continue.
            </p>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                Please select a class and subject to enter marks.
            </p>
        <?php endif; ?>
    </div>
</div>

<script>
function calculatePercentage(input) {
    const studentId = input.dataset.studentId;
    const obtainedMarks = parseFloat(input.value) || 0;
    const maxMarks = parseFloat(document.getElementById('max_marks').value) || 100;
    
    if (maxMarks > 0) {
        const percentage = (obtainedMarks / maxMarks) * 100;
        const percentageElement = document.getElementById('percentage-' + studentId);
        const gradeElement = document.getElementById('grade-' + studentId);
        
        percentageElement.textContent = percentage.toFixed(1) + '%';
        
        // Calculate grade
        let grade, gradeColor;
        if (percentage >= 90) {
            grade = 'A+';
            gradeColor = 'success';
        } else if (percentage >= 80) {
            grade = 'A';
            gradeColor = 'success';
        } else if (percentage >= 70) {
            grade = 'B+';
            gradeColor = 'info';
        } else if (percentage >= 60) {
            grade = 'B';
            gradeColor = 'info';
        } else if (percentage >= 50) {
            grade = 'C';
            gradeColor = 'warning';
        } else if (percentage >= 40) {
            grade = 'D';
            gradeColor = 'warning';
        } else {
            grade = 'F';
            gradeColor = 'danger';
        }
        
        gradeElement.textContent = grade;
        gradeElement.className = 'grade-display badge badge-' + gradeColor;
    }
}

// Calculate percentages on page load if max marks is set
document.addEventListener('DOMContentLoaded', function() {
    const maxMarksInput = document.getElementById('max_marks');
    if (maxMarksInput && maxMarksInput.value) {
        const marksInputs = document.querySelectorAll('.marks-input');
        marksInputs.forEach(input => {
            if (input.value) {
                calculatePercentage(input);
            }
        });
    }
});

// Recalculate all percentages when max marks changes
document.getElementById('maxMarks').addEventListener('change', function() {
    const marksInputs = document.querySelectorAll('.marks-input');
    marksInputs.forEach(input => {
        if (input.value) {
            calculatePercentage(input);
        }
    });
});
</script>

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

.marks-input {
    width: 100px;
}

.percentage-display {
    font-weight: bold;
    color: #007bff;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-top: 20px;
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
    font-size: 1rem;
    margin-bottom: 10px;
}

.grade-display {
    font-size: 1.5rem;
    font-weight: bold;
    margin-bottom: 5px;
}

.badge {
    font-size: 1rem;
    font-weight: bold;
    padding: 5px 10px;
    border-radius: 5px;
}

.badge-success {
    background-color: #28a745;
    color: #ffffff;
}

.badge-info {
    background-color: #17a2b8;
    color: #ffffff;
}

.badge-warning {
    background-color: #ffc107;
    color: #212529;
}

.badge-danger {
    background-color: #dc3545;
    color: #ffffff;
}
</style>

<?php require_once '../includes/footer.php'; ?>
