<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if teacher is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

// Get student ID from URL
$student_id = $_GET['id'] ?? null;

if (!$student_id) {
    $_SESSION['error'] = "Student ID not provided";
    header('Location: dashboard.php');
    exit();
}

// Get student details with class information
$student_sql = "SELECT s.*, c.name as class_name, c.section, u.username, u.email 
               FROM students s 
               LEFT JOIN classes c ON s.class_id = c.id 
               JOIN users u ON s.user_id = u.id 
               WHERE s.id = ? AND c.id IN (
                   SELECT class_id FROM teacher_class_assignments 
                   WHERE teacher_id = ?
               )";

$student = getRow($conn, $student_sql, "ii", [$student_id, $_SESSION['user_id']]);

if (!$student) {
    $_SESSION['error'] = "Student not found or you don't have permission to view this student";
    header('Location: students.php');
    exit();
}

// Get student marks for all exams
$marks_sql = "SELECT m.*, sub.name as subject_name, sub.code as subject_code 
             FROM marks m 
             JOIN subjects sub ON m.subject_id = sub.id 
             WHERE m.student_id = ? 
             ORDER BY m.exam_type, sub.name";

$marks = getRows($conn, $marks_sql, "i", [$student_id]);

// Group marks by exam type
$marks_by_exam = [];
foreach ($marks as $mark) {
    $marks_by_exam[$mark['exam_type']][] = $mark;
}

// Calculate overall statistics
$total_obtained = array_sum(array_column($marks, 'obtained_marks'));
$total_max = array_sum(array_column($marks, 'max_marks'));
$overall_percentage = $total_max > 0 ? round(($total_obtained / $total_max) * 100, 1) : 0;

// Get overall grade
$overall_grade = '';
if ($overall_percentage >= 90) $overall_grade = 'A+';
elseif ($overall_percentage >= 80) $overall_grade = 'A';
elseif ($overall_percentage >= 70) $overall_grade = 'B+';
elseif ($overall_percentage >= 60) $overall_grade = 'B';
elseif ($overall_percentage >= 50) $overall_grade = 'C+';
elseif ($overall_percentage >= 40) $overall_grade = 'C';
else $overall_grade = 'F';

// Get attendance summary
$attendance_sql = "SELECT 
                     COUNT(*) as total_days,
                     SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                     SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                     SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days
                  FROM attendance 
                  WHERE student_id = ?";

$attendance = getRow($conn, $attendance_sql, "i", [$student_id]);
$attendance_percentage = $attendance['total_days'] > 0 ? round(($attendance['present_days'] / $attendance['total_days']) * 100, 1) : 0;

$page_title = "Student Details - " . $student['first_name'] . ' ' . $student['last_name'];
include 'header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Student Details</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="students.php">Students</a></li>
                    <li class="breadcrumb-item active">Student Details</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Student Information Card -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Student Information</h3>
                <div class="card-tools">
                    <a href="students.php" class="btn btn-default btn-sm">
                        <i class="fas fa-arrow-left"></i> Back to Students
                    </a>
                    <a href="generate_report_card.php?student_id=<?php echo $student['id']; ?>&class_id=<?php echo $student['class_id']; ?>&exam_type=final_term" 
                       class="btn btn-primary btn-sm" target="_blank">
                        <i class="fas fa-file-alt"></i> Generate Report Card
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <?php if ($student['profile_photo']): ?>
                            <img src="../uploads/students/<?php echo htmlspecialchars($student['profile_photo']); ?>" 
                                 alt="Student Photo" class="img-fluid img-thumbnail">
                        <?php else: ?>
                            <div class="text-center p-4 bg-light">
                                <i class="fas fa-user fa-4x text-muted"></i>
                                <p class="mt-2 text-muted">No Photo</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-9">
                        <table class="table table-bordered">
                            <tr>
                                <th width="20%">Full Name</th>
                                <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Roll Number</th>
                                <td><?php echo htmlspecialchars($student['roll_number'] ?: 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <th>Class & Section</th>
                                <td><?php echo htmlspecialchars($student['class_name'] . ' - ' . $student['section']); ?></td>
                            </tr>
                            <tr>
                                <th>Username</th>
                                <td><?php echo htmlspecialchars($student['username']); ?></td>
                            </tr>
                            <tr>
                                <th>Email</th>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                            </tr>
                            <tr>
                                <th>Phone</th>
                                <td><?php echo htmlspecialchars($student['phone'] ?: 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <th>Date of Birth</th>
                                <td><?php echo $student['date_of_birth'] ? formatDate($student['date_of_birth']) : 'N/A'; ?></td>
                            </tr>
                            <tr>
                                <th>Gender</th>
                                <td><?php echo ucfirst($student['gender'] ?: 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <th>Blood Group</th>
                                <td><?php echo htmlspecialchars($student['blood_group'] ?: 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <th>Father's Name</th>
                                <td><?php echo htmlspecialchars($student['father_name'] ?: 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <th>Mother's Name</th>
                                <td><?php echo htmlspecialchars($student['mother_name'] ?: 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <th>Address</th>
                                <td><?php echo htmlspecialchars($student['address'] ?: 'N/A'); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Summary -->
        <div class="row">
            <div class="col-md-6">
                <div class="card bg-info">
                    <div class="card-body">
                        <h5 class="card-title">Overall Performance</h5>
                        <div class="row text-center">
                            <div class="col-4">
                                <h3><?php echo $overall_percentage; ?>%</h3>
                                <p class="mb-0">Overall Percentage</p>
                            </div>
                            <div class="col-4">
                                <h3><?php echo $overall_grade; ?></h3>
                                <p class="mb-0">Overall Grade</p>
                            </div>
                            <div class="col-4">
                                <h3><?php echo count($marks); ?></h3>
                                <p class="mb-0">Subjects</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card bg-success">
                    <div class="card-body">
                        <h5 class="card-title">Attendance Summary</h5>
                        <div class="row text-center">
                            <div class="col-4">
                                <h3><?php echo $attendance_percentage; ?>%</h3>
                                <p class="mb-0">Attendance</p>
                            </div>
                            <div class="col-4">
                                <h3><?php echo $attendance['present_days']; ?></h3>
                                <p class="mb-0">Present</p>
                            </div>
                            <div class="col-4">
                                <h3><?php echo $attendance['absent_days']; ?></h3>
                                <p class="mb-0">Absent</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Marks by Exam Type -->
        <?php if (!empty($marks_by_exam)): ?>
            <?php foreach ($marks_by_exam as $exam_type => $exam_marks): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <?php 
                            $exam_name = '';
                            switch($exam_type) {
                                case 'mid_term': $exam_name = 'Mid Term Examination'; break;
                                case 'final_term': $exam_name = 'Final Term Examination'; break;
                                case 'unit_test_1': $exam_name = 'Unit Test 1'; break;
                                case 'unit_test_2': $exam_name = 'Unit Test 2'; break;
                                default: $exam_name = ucfirst(str_replace('_', ' ', $exam_type)); break;
                            }
                            echo $exam_name;
                            ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Maximum Marks</th>
                                        <th>Obtained Marks</th>
                                        <th>Percentage</th>
                                        <th>Grade</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $exam_total_obtained = 0;
                                    $exam_total_max = 0;
                                    foreach ($exam_marks as $mark): 
                                        $exam_total_obtained += $mark['obtained_marks'];
                                        $exam_total_max += $mark['max_marks'];
                                        $percentage = $mark['max_marks'] > 0 ? round(($mark['obtained_marks'] / $mark['max_marks']) * 100, 1) : 0;
                                        
                                        // Calculate grade
                                        $grade = '';
                                        if ($percentage >= 90) $grade = 'A+';
                                        elseif ($percentage >= 80) $grade = 'A';
                                        elseif ($percentage >= 70) $grade = 'B+';
                                        elseif ($percentage >= 60) $grade = 'B';
                                        elseif ($percentage >= 50) $grade = 'C+';
                                        elseif ($percentage >= 40) $grade = 'C';
                                        else $grade = 'F';
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($mark['subject_name']); ?></td>
                                            <td><?php echo $mark['max_marks']; ?></td>
                                            <td><?php echo $mark['obtained_marks']; ?></td>
                                            <td><?php echo $percentage; ?>%</td>
                                            <td><span class="badge badge-<?php echo $grade == 'A+' || $grade == 'A' ? 'success' : ($grade == 'F' ? 'danger' : 'warning'); ?>"><?php echo $grade; ?></span></td>
                                            <td><?php echo htmlspecialchars($mark['remarks'] ?: 'N/A'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="bg-light">
                                        <th>Total</th>
                                        <th><?php echo $exam_total_max; ?></th>
                                        <th><?php echo $exam_total_obtained; ?></th>
                                        <th><?php echo $exam_total_max > 0 ? round(($exam_total_obtained / $exam_total_max) * 100, 1) : 0; ?>%</th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle"></i> No Marks Available</h5>
                        <p>No marks have been recorded for this student yet.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'footer.php'; ?>
