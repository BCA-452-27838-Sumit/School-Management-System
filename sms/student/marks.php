<?php
$page_title = 'My Marks & Results';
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
$subject_id = cleanInput($_GET['subject_id'] ?? '');
$exam_type = cleanInput($_GET['exam_type'] ?? '');
$semester = cleanInput($_GET['semester'] ?? '');

// Build WHERE conditions
$where_conditions = ["student_id = ?"];
$params = ["i", [$student['id']]];

if ($subject_id) {
    $where_conditions[] = "subject_id = ?";
    $params[0] .= "i";
    $params[1][] = $subject_id;
}

if ($exam_type) {
    $where_conditions[] = "exam_type = ?";
    $params[0] .= "s";
    $params[1][] = $exam_type;
}

if ($semester) {
    $where_conditions[] = "semester = ?";
    $params[0] .= "s";
    $params[1][] = $semester;
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get marks data
$marks_sql = "SELECT m.*, sub.name as subject_name, sub.code,
              ROUND((m.obtained_marks / m.max_marks) * 100, 2) as percentage
              FROM marks m 
              JOIN subjects sub ON m.subject_id = sub.id 
              $where_clause 
              ORDER BY m.created_at DESC";
$marks_records = getRows($conn, $marks_sql, $params[0], $params[1]);

// Get statistics
$stats_sql = "SELECT 
              COUNT(*) as total_assessments,
              AVG((obtained_marks / max_marks) * 100) as average_percentage,
              MAX((obtained_marks / max_marks) * 100) as highest_percentage,
              MIN((obtained_marks / max_marks) * 100) as lowest_percentage,
              SUM(obtained_marks) as total_obtained,
              SUM(max_marks) as total_max
              FROM marks m 
              $where_clause";
$stats = getRow($conn, $stats_sql, $params[0], $params[1]);

// Get filter options
$subjects_sql = "SELECT DISTINCT sub.id, sub.name FROM subjects sub 
                 JOIN marks m ON sub.id = m.subject_id 
                 WHERE m.student_id = ? 
                 ORDER BY sub.name";
$subjects = getRows($conn, $subjects_sql, "i", [$student['id']]);

$exam_types_sql = "SELECT DISTINCT exam_type FROM marks WHERE student_id = ? ORDER BY exam_type";
$exam_types = getRows($conn, $exam_types_sql, "i", [$student['id']]);

$semesters_sql = "SELECT DISTINCT semester FROM marks WHERE student_id = ? AND semester IS NOT NULL ORDER BY semester";
$semesters = getRows($conn, $semesters_sql, "i", [$student['id']]);
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">My Marks & Results</h3>
    </div>
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="mb-20">
            <div class="form-row">
                <div class="form-group">
                    <label for="subject_id">Subject</label>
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
                    <label for="exam_type">Exam Type</label>
                    <select id="exam_type" name="exam_type" onchange="this.form.submit()">
                        <option value="">All Exam Types</option>
                        <?php foreach ($exam_types as $type): ?>
                            <option value="<?php echo $type['exam_type']; ?>" 
                                    <?php echo $exam_type == $type['exam_type'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['exam_type']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="semester">Semester</label>
                    <select id="semester" name="semester" onchange="this.form.submit()">
                        <option value="">All Semesters</option>
                        <?php foreach ($semesters as $sem): ?>
                            <option value="<?php echo $sem['semester']; ?>" 
                                    <?php echo $semester == $sem['semester'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($sem['semester']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="marks.php" class="btn btn-secondary">Clear Filters</a>
            </div>
        </form>
        
        <!-- Statistics Cards -->
        <div class="stats-grid" style="margin-bottom: 30px;">
            <div class="stat-card primary">
                <div class="stat-icon">📊</div>
                <div class="stat-value"><?php echo $stats['total_assessments']; ?></div>
                <div class="stat-label">Total Assessments</div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-icon">📈</div>
                <div class="stat-value"><?php echo round($stats['average_percentage'], 1); ?>%</div>
                <div class="stat-label">Average Percentage</div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon">🏆</div>
                <div class="stat-value"><?php echo round($stats['highest_percentage'], 1); ?>%</div>
                <div class="stat-label">Highest Score</div>
            </div>
            
            <div class="stat-card danger">
                <div class="stat-icon">📉</div>
                <div class="stat-value"><?php echo round($stats['lowest_percentage'], 1); ?>%</div>
                <div class="stat-label">Lowest Score</div>
            </div>
        </div>
        
        <!-- Performance Overview -->
        <div class="card" style="margin-bottom: 30px;">
            <div class="card-header">
                <h4 class="card-title">Performance Overview</h4>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px;">
                    <div>
                        <div style="font-size: 24px; font-weight: bold; color: #667eea;"><?php echo $stats['total_obtained']; ?></div>
                        <div style="color: #7f8c8d; font-size: 14px;">Total Obtained Marks</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: bold; color: #27ae60;"><?php echo $stats['total_max']; ?></div>
                        <div style="color: #7f8c8d; font-size: 14px;">Total Maximum Marks</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: bold; color: #f39c12;"><?php echo round(($stats['total_obtained'] / $stats['total_max']) * 100, 1); ?>%</div>
                        <div style="color: #7f8c8d; font-size: 14px;">Overall Percentage</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: bold; color: #e74c3c;"><?php echo count($subjects); ?></div>
                        <div style="color: #7f8c8d; font-size: 14px;">Subjects Taken</div>
                    </div>
                </div>
                
                <!-- Grade Distribution -->
                <?php
                $grade_distribution = ['A+' => 0, 'A' => 0, 'B+' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
                foreach ($marks_records as $mark) {
                    $percentage = $mark['percentage'];
                    if ($percentage >= 90) $grade_distribution['A+']++;
                    elseif ($percentage >= 80) $grade_distribution['A']++;
                    elseif ($percentage >= 70) $grade_distribution['B+']++;
                    elseif ($percentage >= 60) $grade_distribution['B']++;
                    elseif ($percentage >= 50) $grade_distribution['C']++;
                    elseif ($percentage >= 40) $grade_distribution['D']++;
                    else $grade_distribution['F']++;
                }
                ?>
                
                <div>
                    <h5 style="margin-bottom: 15px;">Grade Distribution</h5>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <?php foreach ($grade_distribution as $grade => $count): ?>
                            <?php if ($count > 0): ?>
                                <span class="badge badge-<?php echo in_array($grade, ['A+', 'A']) ? 'success' : (in_array($grade, ['B+', 'B']) ? 'info' : (in_array($grade, ['C', 'D']) ? 'warning' : 'danger')); ?>">
                                    <?php echo $grade; ?>: <?php echo $count; ?>
                                </span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Subject-wise Performance -->
        <?php if (!empty($subjects)): ?>
            <div class="card" style="margin-bottom: 30px;">
                <div class="card-header">
                    <h4 class="card-title">Subject-wise Performance</h4>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Assessments</th>
                                    <th>Average %</th>
                                    <th>Highest %</th>
                                    <th>Lowest %</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subjects as $subject): ?>
                                    <?php
                                    $subject_marks_sql = "SELECT ROUND((obtained_marks / max_marks) * 100, 2) as percentage 
                                                        FROM marks 
                                                        WHERE student_id = ? AND subject_id = ?";
                                    $subject_marks = getRows($conn, $subject_marks_sql, "ii", [$student['id'], $subject['id']]);
                                    
                                    if (!empty($subject_marks)) {
                                        $percentages = array_column($subject_marks, 'percentage');
                                        $subject_avg = round(array_sum($percentages) / count($percentages), 1);
                                        $subject_highest = max($percentages);
                                        $subject_lowest = min($percentages);
                                        
                                        // Calculate grade based on average
                                        if ($subject_avg >= 90) {
                                            $grade = 'A+';
                                            $grade_color = 'success';
                                        } elseif ($subject_avg >= 80) {
                                            $grade = 'A';
                                            $grade_color = 'success';
                                        } elseif ($subject_avg >= 70) {
                                            $grade = 'B+';
                                            $grade_color = 'info';
                                        } elseif ($subject_avg >= 60) {
                                            $grade = 'B';
                                            $grade_color = 'info';
                                        } elseif ($subject_avg >= 50) {
                                            $grade = 'C';
                                            $grade_color = 'warning';
                                        } elseif ($subject_avg >= 40) {
                                            $grade = 'D';
                                            $grade_color = 'warning';
                                        } else {
                                            $grade = 'F';
                                            $grade_color = 'danger';
                                        }
                                    } else {
                                        $subject_avg = $subject_highest = $subject_lowest = 0;
                                        $grade = 'N/A';
                                        $grade_color = 'secondary';
                                    }
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($subject['name']); ?></td>
                                        <td><?php echo count($subject_marks); ?></td>
                                        <td><?php echo $subject_avg; ?>%</td>
                                        <td><?php echo $subject_highest; ?>%</td>
                                        <td><?php echo $subject_lowest; ?>%</td>
                                        <td>
                                            <span class="badge badge-<?php echo $grade_color; ?>"><?php echo $grade; ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Detailed Marks Records -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Detailed Marks Records</h4>
                <span style="font-size: 14px; color: #7f8c8d;">
                    <?php echo $stats['total_assessments']; ?> records found
                </span>
            </div>
            <div class="card-body">
                <?php if (!empty($marks_records)): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Subject</th>
                                    <th>Exam Type</th>
                                    <th>Marks</th>
                                    <th>Percentage</th>
                                    <th>Grade</th>
                                    <th>Semester</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($marks_records as $mark): ?>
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
                                        <td><?php echo formatDate($mark['created_at']); ?></td>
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
                                        <td><?php echo htmlspecialchars($mark['semester'] ?: '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                        No marks records found for the selected criteria.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Performance Analysis -->
<div class="card" style="margin-top: 30px;">
    <div class="card-header">
        <h3 class="card-title">Performance Analysis</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px;">
            <!-- Strengths -->
            <div>
                <h5 style="margin-bottom: 15px; color: #27ae60;">🌟 Strengths</h5>
                <?php
                $strength_subjects = [];
                foreach ($subjects as $subject) {
                    $subject_marks_sql = "SELECT ROUND((obtained_marks / max_marks) * 100, 2) as percentage 
                                        FROM marks 
                                        WHERE student_id = ? AND subject_id = ?";
                    $subject_marks = getRows($conn, $subject_marks_sql, "ii", [$student['id'], $subject['id']]);
                    
                    if (!empty($subject_marks)) {
                        $percentages = array_column($subject_marks, 'percentage');
                        $subject_avg = round(array_sum($percentages) / count($percentages), 1);
                        
                        if ($subject_avg >= 75) {
                            $strength_subjects[] = [
                                'name' => $subject['name'],
                                'avg' => $subject_avg
                            ];
                        }
                    }
                }
                
                if (!empty($strength_subjects)): ?>
                    <ul style="list-style: none; padding: 0;">
                        <?php foreach ($strength_subjects as $subject): ?>
                            <li style="padding: 8px 0; border-bottom: 1px solid #f0f0f0;">
                                <strong><?php echo htmlspecialchars($subject['name']); ?></strong> - <?php echo $subject['avg']; ?>%
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p style="color: #7f8c8d; font-size: 14px;">No subjects with 75%+ average found. Keep working hard!</p>
                <?php endif; ?>
            </div>
            
            <!-- Areas for Improvement -->
            <div>
                <h5 style="margin-bottom: 15px; color: #f39c12;">📈 Areas for Improvement</h5>
                <?php
                $improvement_subjects = [];
                foreach ($subjects as $subject) {
                    $subject_marks_sql = "SELECT ROUND((obtained_marks / max_marks) * 100, 2) as percentage 
                                        FROM marks 
                                        WHERE student_id = ? AND subject_id = ?";
                    $subject_marks = getRows($conn, $subject_marks_sql, "ii", [$student['id'], $subject['id']]);
                    
                    if (!empty($subject_marks)) {
                        $percentages = array_column($subject_marks, 'percentage');
                        $subject_avg = round(array_sum($percentages) / count($percentages), 1);
                        
                        if ($subject_avg < 60 && $subject_avg > 0) {
                            $improvement_subjects[] = [
                                'name' => $subject['name'],
                                'avg' => $subject_avg
                            ];
                        }
                    }
                }
                
                if (!empty($improvement_subjects)): ?>
                    <ul style="list-style: none; padding: 0;">
                        <?php foreach ($improvement_subjects as $subject): ?>
                            <li style="padding: 8px 0; border-bottom: 1px solid #f0f0f0;">
                                <strong><?php echo htmlspecialchars($subject['name']); ?></strong> - <?php echo $subject['avg']; ?>%
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p style="color: #7f8c8d; font-size: 14px;">Great job! All subjects are above 60% average.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Overall Performance Message -->
        <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <h5 style="margin-bottom: 10px; color: #2c3e50;">Overall Performance Assessment</h5>
            <div style="font-size: 14px; line-height: 1.6; color: #7f8c8d;">
                <?php
                $overall_avg = round($stats['average_percentage'], 1);
                
                if ($overall_avg >= 90): ?>
                    🏆 Outstanding Performance! You are among the top students. Keep up the excellent work!
                <?php elseif ($overall_avg >= 80): ?>
                    🌟 Excellent Performance! Your academic results are impressive. Continue this momentum.
                <?php elseif ($overall_avg >= 70): ?>
                    👍 Very Good Performance! You're doing well academically. Aim for consistency.
                <?php elseif ($overall_avg >= 60): ?>
                    👌 Good Performance! You're meeting expectations. Focus on areas needing improvement.
                <?php elseif ($overall_avg >= 50): ?>
                    📚 Satisfactory Performance. Consider seeking additional help in challenging subjects.
                <?php else: ?>
                    📖 Needs Improvement. Please consult with your teachers for academic support.
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
