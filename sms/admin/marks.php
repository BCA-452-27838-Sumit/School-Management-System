<?php
$page_title = 'Marks Management';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Handle form submissions BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'export') {
        $class_id = cleanInput($_POST['class_id'] ?? '');
        $subject_id = cleanInput($_POST['subject_id'] ?? '');
        $student_id = cleanInput($_POST['student_id'] ?? '');
        $exam_type = cleanInput($_POST['exam_type'] ?? '');
        
        // Build WHERE conditions
        $where_conditions = ["1=1"];
        $params = ["i"];
        
        if ($class_id) {
            $where_conditions[] = "m.class_id = ?";
            $params[] = $class_id;
        }
        
        if ($subject_id) {
            $where_conditions[] = "m.subject_id = ?";
            $params[] = $subject_id;
        }
        
        if ($student_id) {
            $where_conditions[] = "m.student_id = ?";
            $params[] = $student_id;
        }
        
        if ($exam_type) {
            $where_conditions[] = "m.exam_type = ?";
            $params[] = $exam_type;
        }
        
        $where_clause = "WHERE " . implode(" AND ", $where_conditions);
        $types = str_repeat("i", count($params));
        
        // Get marks data
        $marks_sql = "SELECT m.*, s.first_name, s.last_name, s.roll_number, c.name as class_name, c.section,
                     sub.name as subject_name, sub.code,
                     u.username as entered_by_username
                     FROM marks m 
                     JOIN students s ON m.student_id = s.id 
                     JOIN classes c ON m.class_id = c.id 
                     JOIN subjects sub ON m.subject_id = sub.id 
                     JOIN users u ON m.entered_by = u.id 
                     $where_clause 
                     ORDER BY m.created_at DESC, s.last_name, s.first_name";
        
        $marks_records = getRows($conn, $marks_sql, $types, $params);
        
        // Export to CSV
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename=marks_export_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // CSV header
        fputcsv($output, ['Date', 'Student Name', 'Roll Number', 'Class', 'Subject', 'Exam Type', 'Max Marks', 'Obtained Marks', 'Percentage', 'Grade', 'Entered By']);
        
        // CSV data
        foreach ($marks_records as $record) {
            $percentage = round(($record['obtained_marks'] / $record['max_marks']) * 100, 2);
            
            // Calculate grade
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
            
            fputcsv($output, [
                formatDate($record['created_at']),
                $record['first_name'] . ' ' . $record['last_name'],
                $record['roll_number'],
                $record['class_name'] . ' - ' . $record['section'],
                $record['subject_name'],
                $record['exam_type'],
                $record['max_marks'],
                $record['obtained_marks'],
                $percentage . '%',
                $grade,
                $record['entered_by_username']
            ]);
        }
        
        fclose($output);
        exit();
    }
}

// Now include header after all redirects are handled
require_once '../includes/header.php';

// Get filters
$class_id = cleanInput($_GET['class_id'] ?? '');
$subject_id = cleanInput($_GET['subject_id'] ?? '');
$student_id = cleanInput($_GET['student_id'] ?? '');
$exam_type = cleanInput($_GET['exam_type'] ?? '');

// Build WHERE conditions
$where_conditions = ["1=1"];
$params = [];

if ($class_id) {
    $where_conditions[] = "m.class_id = ?";
    $params[] = $class_id;
}

if ($subject_id) {
    $where_conditions[] = "m.subject_id = ?";
    $params[] = $subject_id;
}

if ($student_id) {
    $where_conditions[] = "m.student_id = ?";
    $params[] = $student_id;
}

if ($exam_type) {
    $where_conditions[] = "m.exam_type = ?";
    $params[] = $exam_type;
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);
$types = str_repeat("i", count($params));

// Get marks data
$marks_sql = "SELECT m.*, s.first_name, s.last_name, s.roll_number, c.name as class_name, c.section,
                 sub.name as subject_name, sub.code,
                 u.username as entered_by_username
                 FROM marks m 
                 JOIN students s ON m.student_id = s.id 
                 JOIN classes c ON m.class_id = c.id 
                 JOIN subjects sub ON m.subject_id = sub.id 
                 JOIN users u ON m.entered_by = u.id 
                 $where_clause 
                 ORDER BY m.created_at DESC, s.last_name, s.first_name";

$marks_records = getRows($conn, $marks_sql, $types, $params);

// Calculate statistics
$total_marks = 0;
$total_obtained = 0;
$highest_percentage = 0;
$lowest_percentage = 100;
$grade_distribution = array('A+' => 0, 'A' => 0, 'B+' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0);

foreach ($marks_records as $record) {
    $percentage = round(($record['obtained_marks'] / $record['max_marks']) * 100, 2);
    
    $total_marks += $record['max_marks'];
    $total_obtained += $record['obtained_marks'];
    
    if ($percentage > $highest_percentage) {
        $highest_percentage = $percentage;
    }
    
    if ($percentage < $lowest_percentage) {
        $lowest_percentage = $percentage;
    }
    
    // Calculate grade
    if ($percentage >= 90) {
        $grade = 'A+';
    } elseif ($percentage >= 80) {
        $grade = 'A';
    } elseif ($percentage >= 70) {
        $grade = 'B+';
    } elseif ($percentage >= 60) {
        $grade = 'B';
    } elseif ($percentage >= 50) {
        $grade = 'C';
    } elseif ($percentage >= 40) {
        $grade = 'D';
    } else {
        $grade = 'F';
    }
    
    $grade_distribution[$grade]++;
}

$average_percentage = $total_marks > 0 ? round(($total_obtained / $total_marks) * 100, 1) : 0;

?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Marks Management</h3>
    </div>
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="mb-20">
            <div class="form-row">
                <div class="form-group">
                    <label for="class_id">Class</label>
                    <?php
                    $classes = getRows($conn, "SELECT * FROM classes ORDER BY name, section");
                    ?>
                    <select id="class_id" name="class_id" onchange="this.form.submit()">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>" 
                                    <?php echo $class_id == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?>
                                </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="subject_id">Subject</label>
                    <?php
                    $subjects = getRows($conn, "SELECT * FROM subjects ORDER BY name");
                    ?>
                    <select id="subject_id" name="subject_id" onchange="this.form.submit()">
                        <option value="">All Subjects</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo $subject['id']; ?>" 
                                    <?php echo $subject_id == $subject['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($subject['name']); ?>
                                </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="student_id">Student</label>
                    <?php
                    $students = getRows($conn, "SELECT s.id, s.first_name, s.last_name, s.roll_number FROM students s ORDER BY s.first_name, s.last_name");
                    ?>
                    <select id="student_id" name="student_id" onchange="this.form.submit()">
                        <option value="">All Students</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?php echo $student['id']; ?>" 
                                    <?php echo $student_id == $student['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name'] . ' (' . $student['roll_number'] . ')'); ?>
                                </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="exam_type">Exam Type</label>
                    <select id="exam_type" name="exam_type" onchange="this.form.submit()">
                        <option value="">All Types</option>
                        <option value="quiz" <?php echo $exam_type === 'quiz' ? 'selected' : ''; ?>>Quiz</option>
                        <option value="assignment" <?php echo $exam_type === 'assignment' ? 'selected' : ''; ?>>Assignment</option>
                        <option value="midterm" <?php echo $exam_type === 'midterm' ? 'selected' : ''; ?>>Mid Term</option>
                        <option value="final" <?php echo $exam_type === 'final' ? 'selected' : ''; ?>>Final Exam</option>
                    </select>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Filter</button>
                <button type="submit" name="action" value="export" class="btn btn-success">Export to CSV</button>
            </div>
        </form>
        
        <!-- Statistics Cards -->
        <div class="stats-grid" style="margin-bottom: 30px;">
            <div class="stat-card primary">
                <div class="stat-icon">📊</div>
                <div class="stat-value"><?php echo round($average_percentage, 1); ?>%</div>
                <div class="stat-label">Average Percentage</div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-icon">🏆</div>
                <div class="stat-value"><?php echo round($highest_percentage, 1); ?>%</div>
                <div class="stat-label">Highest Percentage</div>
            </div>
            
            <div class="stat-card danger">
                <div class="stat-icon">📉</div>
                <div class="stat-value"><?php echo round($lowest_percentage, 1); ?>%</div>
                <div class="stat-label">Lowest Percentage</div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon">📈</div>
                <div class="stat-value"><?php echo count($marks_records); ?></div>
                <div class="stat-label">Total Records</div>
            </div>
        </div>
        
        <!-- Grade Distribution -->
        <div class="card" style="margin-top: 30px;">
            <div class="card-header">
                <h4 class="card-title">Grade Distribution</h4>
            </div>
            <div class="card-body">
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <?php foreach ($grade_distribution as $grade => $count): ?>
                        <?php if ($count > 0): ?>
                            <?php 
                        $badge_class = 'badge-secondary';
                        if (in_array($grade, ['A+', 'A'])) {
                            $badge_class = 'badge-success';
                        } elseif (in_array($grade, ['B+', 'B'])) {
                            $badge_class = 'badge-info';
                        } elseif (in_array($grade, ['C'])) {
                            $badge_class = 'badge-warning';
                        } else {
                            $badge_class = 'badge-danger';
                        }
                        ?>
                        <span class="badge <?php echo $badge_class; ?>">
                            <?php echo htmlspecialchars($grade); ?>: <?php echo $count; ?>
                        </span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Marks Table -->
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Student Name</th>
                        <th>Roll Number</th>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Exam Type</th>
                        <th>Max Marks</th>
                        <th>Obtained Marks</th>
                        <th>Percentage</th>
                        <th>Grade</th>
                        <th>Entered By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($marks_records)): ?>
                        <?php foreach ($marks_records as $record): ?>
                            <?php
                            $percentage = round(($record['obtained_marks'] / $record['max_marks']) * 100, 2);
                            
                            // Calculate grade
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
                                <td><?php echo formatDate($record['created_at']); ?></td>
                                <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($record['roll_number']); ?></td>
                                <td><?php echo htmlspecialchars($record['class_name'] . ' - ' . $record['section']); ?></td>
                                <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                                <td><?php echo htmlspecialchars($record['exam_type']); ?></td>
                                <td><?php echo $record['max_marks']; ?></td>
                                <td><?php echo $record['obtained_marks']; ?></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span><?php echo $percentage; ?>%</span>
                                        <div class="progress" style="width: 60px; height: 8px;">
                                            <div class="progress-bar" style="width: <?php echo $percentage; ?>%; background: <?php echo $grade_color; ?>;"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $grade_color; ?>"><?php echo $grade; ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($record['entered_by_username']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 30px; color: #7f8c8d;">
                                No marks records found for the selected criteria
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
