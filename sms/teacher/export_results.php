<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if teacher is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

// Get parameters
$class_id = cleanInput($_GET['class_id'] ?? '');
$exam_type = cleanInput($_GET['exam_type'] ?? '');
$format = cleanInput($_GET['format'] ?? 'pdf');
$student_id = cleanInput($_GET['student_id'] ?? '');

if (empty($class_id) || empty($exam_type) || empty($format)) {
    $_SESSION['error'] = "Missing required parameters for export";
    header('Location: dashboard.php');
    exit();
}

// Get class information
$class_sql = "SELECT * FROM classes WHERE id = ?";
$class = getRow($conn, $class_sql, "i", [$class_id]);

if (!$class) {
    $_SESSION['error'] = "Class not found";
    header('Location: dashboard.php');
    exit();
}

// Get students and their marks
if ($student_id) {
    // Single student export
    $students_sql = "SELECT s.*, c.name as class_name, c.section 
                     FROM students s 
                     LEFT JOIN classes c ON s.class_id = c.id 
                     WHERE s.id = ? AND s.class_id = ?";
    $students = getRows($conn, $students_sql, "ii", [$student_id, $class_id]);
} else {
    // Class-wide export
    $students_sql = "SELECT s.*, c.name as class_name, c.section 
                     FROM students s 
                     LEFT JOIN classes c ON s.class_id = c.id 
                     WHERE s.class_id = ? 
                     ORDER BY s.first_name, s.last_name";
    $students = getRows($conn, $students_sql, "i", [$class_id]);
}

// Debug: Check if students found
if (empty($students)) {
    // Create a simple export even if no students found
    $_SESSION['error'] = "No students found in this class. Creating empty export.";
    
    // Create empty export with class information
    switch ($format) {
        case 'pdf':
            createEmptyPDF($class, $exam_type);
            break;
        case 'excel':
            createEmptyExcel($class, $exam_type);
            break;
        case 'csv':
            createEmptyCSV($class, $exam_type);
            break;
        default:
            header('Location: dashboard.php');
            exit();
    }
}

// Get marks for all students
$student_ids = array_column($students, 'id');
$placeholders = str_repeat('?,', count($student_ids) - 1) . '?';

$marks_sql = "SELECT m.*, s.first_name, s.last_name, sub.name as subject_name 
             FROM marks m 
             JOIN students s ON m.student_id = s.id 
             JOIN subjects sub ON m.subject_id = sub.id 
             WHERE m.student_id IN ($placeholders) AND m.exam_type = ? 
             ORDER BY s.first_name, s.last_name, sub.name";

$params = array_merge($student_ids, [$exam_type]);
$marks = getRows($conn, $marks_sql, str_repeat('i', count($student_ids)) . 's', $params);

// Group marks by student
$marks_by_student = [];
foreach ($marks as $mark) {
    $marks_by_student[$mark['student_id']][] = $mark;
}

// Export based on format
switch ($format) {
    case 'pdf':
        exportToPDF($students, $marks_by_student, $class, $exam_type);
        break;
    case 'excel':
        exportToExcel($students, $marks_by_student, $class, $exam_type);
        break;
    case 'csv':
        exportResultsToCSV($students, $marks_by_student, $class, $exam_type);
        break;
    default:
        $_SESSION['error'] = "Invalid export format";
        header('Location: dashboard.php');
        exit();
}

function exportToPDF($students, $marks_by_student, $class, $exam_type) {
    // Redirect to existing report card generation for PDF
    if (count($students) === 1) {
        $student = $students[0];
        header('Location: generate_report_card.php?student_id=' . $student['id'] . '&class_id=' . $class['id'] . '&exam_type=' . $exam_type);
    } else {
        // For multiple students, create a summary PDF
        createSummaryPDF($students, $marks_by_student, $class, $exam_type);
    }
}

function createSummaryPDF($students, $marks_by_student, $class, $exam_type) {
    $exam_name = ucfirst(str_replace('_', ' ', $exam_type));
    
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Class Results - <?php echo htmlspecialchars($class['name'] . ' ' . $class['section']); ?></title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; }
            .student-section { margin-bottom: 30px; page-break-inside: avoid; }
            .student-name { font-size: 18px; font-weight: bold; color: #2c3e50; }
            .marks-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
            .marks-table th, .marks-table td { border: 1px solid #000; padding: 8px; text-align: center; }
            .marks-table th { background: #f0f0f0; font-weight: bold; }
            .marks-table td:first-child { text-align: left; }
            .grade { font-weight: bold; padding: 4px 8px; border-radius: 4px; }
            .grade.A { background: #d4edda; color: #155724; }
            .grade.B { background: #cce5ff; color: #004085; }
            .grade.C { background: #fff3cd; color: #856404; }
            .grade.D { background: #f8d7da; color: #721c24; }
            .grade.F { background: #f8d7da; color: #721c24; }
            @media print { body { margin: 10px; } }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Class Results Report</h1>
            <h2><?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?></h2>
            <h3><?php echo $exam_name; ?> Examination</h3>
            <p>Generated on: <?php echo date('F d, Y'); ?></p>
        </div>
        
        <?php foreach ($students as $student): ?>
            <div class="student-section">
                <div class="student-name"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></div>
                <div>Roll Number: <?php echo htmlspecialchars($student['roll_number'] ?: 'N/A'); ?></div>
                
                <?php if (isset($marks_by_student[$student['id']])): ?>
                    <table class="marks-table">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Max Marks</th>
                                <th>Obtained</th>
                                <th>Percentage</th>
                                <th>Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_obtained = 0;
                            $total_max = 0;
                            foreach ($marks_by_student[$student['id']] as $mark): 
                                $total_obtained += $mark['obtained_marks'];
                                $total_max += $mark['max_marks'];
                                $percentage = $mark['max_marks'] > 0 ? round(($mark['obtained_marks'] / $mark['max_marks']) * 100, 1) : 0;
                                
                                $grade = '';
                                if ($percentage >= 90) $grade = 'A';
                                elseif ($percentage >= 80) $grade = 'B';
                                elseif ($percentage >= 70) $grade = 'C';
                                elseif ($percentage >= 60) $grade = 'D';
                                else $grade = 'F';
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($mark['subject_name']); ?></td>
                                    <td><?php echo $mark['max_marks']; ?></td>
                                    <td><?php echo $mark['obtained_marks']; ?></td>
                                    <td><?php echo $percentage; ?>%</td>
                                    <td><span class="grade <?php echo $grade; ?>"><?php echo $grade; ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2">Total</th>
                                <td><?php echo $total_obtained; ?></td>
                                <td><?php echo $total_max; ?></td>
                                <td><?php echo $total_max > 0 ? round(($total_obtained / $total_max) * 100, 1) : 0; ?>%</td>
                            </tr>
                        </tfoot>
                    </table>
                <?php else: ?>
                    <p>No marks found for this student.</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        
        <script>
            window.print();
        </script>
    </body>
    </html>
    <?php
}

function exportToExcel($students, $marks_by_student, $class, $exam_type) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="class_results_' . date('Y-m-d') . '.xls"');
    
    echo "Class Results Report\n";
    echo "Class: " . $class['name'] . ' - ' . $class['section'] . "\n";
    echo "Exam: " . ucfirst(str_replace('_', ' ', $exam_type)) . "\n";
    echo "Generated: " . date('F d, Y') . "\n\n";
    
    foreach ($students as $student) {
        echo "Student: " . $student['first_name'] . ' ' . $student['last_name'] . "\n";
        echo "Roll Number: " . ($student['roll_number'] ?: 'N/A') . "\n";
        
        if (isset($marks_by_student[$student['id']])) {
            echo "Subject\tMax Marks\tObtained\tPercentage\tGrade\n";
            $total_obtained = 0;
            $total_max = 0;
            
            foreach ($marks_by_student[$student['id']] as $mark) {
                $total_obtained += $mark['obtained_marks'];
                $total_max += $mark['max_marks'];
                $percentage = $mark['max_marks'] > 0 ? round(($mark['obtained_marks'] / $mark['max_marks']) * 100, 1) : 0;
                
                $grade = '';
                if ($percentage >= 90) $grade = 'A';
                elseif ($percentage >= 80) $grade = 'B';
                elseif ($percentage >= 70) $grade = 'C';
                elseif ($percentage >= 60) $grade = 'D';
                else $grade = 'F';
                
                echo $mark['subject_name'] . "\t" . $mark['max_marks'] . "\t" . $mark['obtained_marks'] . "\t" . $percentage . "%\t" . $grade . "\n";
            }
            
            echo "Total\t\t" . $total_obtained . "\t" . $total_max . "\t" . ($total_max > 0 ? round(($total_obtained / $total_max) * 100, 1) : 0) . "%\t\n";
        } else {
            echo "No marks found for this student.\n";
        }
        echo "\n";
    }
}

function exportResultsToCSV($students, $marks_by_student, $class, $exam_type) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="class_results_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Header
    fputcsv($output, ['Class Results Report']);
    fputcsv($output, ['Class: ' . $class['name'] . ' - ' . $class['section']]);
    fputcsv($output, ['Exam: ' . ucfirst(str_replace('_', ' ', $exam_type))]);
    fputcsv($output, ['Generated: ' . date('F d, Y')]);
    fputcsv($output, []);
    
    foreach ($students as $student) {
        fputcsv($output, ['Student: ' . $student['first_name'] . ' ' . $student['last_name']]);
        fputcsv($output, ['Roll Number: ' . ($student['roll_number'] ?: 'N/A')]);
        
        if (isset($marks_by_student[$student['id']])) {
            fputcsv($output, ['Subject', 'Max Marks', 'Obtained', 'Percentage', 'Grade']);
            $total_obtained = 0;
            $total_max = 0;
            
            foreach ($marks_by_student[$student['id']] as $mark) {
                $total_obtained += $mark['obtained_marks'];
                $total_max += $mark['max_marks'];
                $percentage = $mark['max_marks'] > 0 ? round(($mark['obtained_marks'] / $mark['max_marks']) * 100, 1) : 0;
                
                $grade = '';
                if ($percentage >= 90) $grade = 'A';
                elseif ($percentage >= 80) $grade = 'B';
                elseif ($percentage >= 70) $grade = 'C';
                elseif ($percentage >= 60) $grade = 'D';
                else $grade = 'F';
                
                fputcsv($output, [
                    $mark['subject_name'],
                    $mark['max_marks'],
                    $mark['obtained_marks'],
                    $percentage . '%',
                    $grade
                ]);
            }
            
            fputcsv($output, ['Total', '', $total_obtained, $total_max, ($total_max > 0 ? round(($total_obtained / $total_max) * 100, 1) : 0) . '%']);
        } else {
            fputcsv($output, ['No marks found for this student.']);
        }
        fputcsv($output, []);
    }
    
    fclose($output);
}

function createEmptyPDF($class, $exam_type) {
    $exam_name = ucfirst(str_replace('_', ' ', $exam_type));
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Class Results - <?php echo htmlspecialchars($class['name'] . ' ' . $class['section']); ?></title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; text-align: center; }
            .header { margin-bottom: 30px; }
            .message { font-size: 18px; color: #666; }
            @media print { body { margin: 10px; } }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Class Results Report</h1>
            <h2><?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?></h2>
            <h3><?php echo $exam_name; ?> Examination</h3>
            <p>Generated on: <?php echo date('F d, Y'); ?></p>
        </div>
        
        <div class="message">
            <h3>No Students Found</h3>
            <p>There are no students registered in this class yet.</p>
        </div>
        
        <script>
            window.print();
        </script>
    </body>
    </html>
    <?php
}

function createEmptyExcel($class, $exam_type) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="class_results_' . date('Y-m-d') . '.xls"');
    
    echo "Class Results Report\n";
    echo "Class: " . $class['name'] . ' - ' . $class['section'] . "\n";
    echo "Exam: " . ucfirst(str_replace('_', ' ', $exam_type)) . "\n";
    echo "Generated: " . date('F d, Y') . "\n";
    echo "\n";
    echo "No students found in this class.\n";
}

function createEmptyCSV($class, $exam_type) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="class_results_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Class Results Report']);
    fputcsv($output, ['Class: ' . $class['name'] . ' - ' . $class['section']]);
    fputcsv($output, ['Exam: ' . ucfirst(str_replace('_', ' ', $exam_type))]);
    fputcsv($output, ['Generated: ' . date('F d, Y')]);
    fputcsv($output, []);
    fputcsv($output, ['No students found in this class.']);
    
    fclose($output);
}
?>
