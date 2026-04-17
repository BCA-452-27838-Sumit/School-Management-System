<?php
require_once '../includes/header.php';

// Get parameters
$student_id = $_GET['student_id'] ?? '';
$exam_type = $_GET['exam_type'] ?? '';
$class_id = $_GET['class_id'] ?? '';

if (!$student_id || !$exam_type || !$class_id) {
    $_SESSION['error'] = 'Missing required parameters';
    header('Location: dashboard.php');
    exit();
}

// Get student information
$student_sql = "SELECT s.*, u.username, u.email, c.name as class_name, c.section 
                FROM students s 
                JOIN users u ON s.user_id = u.id 
                LEFT JOIN classes c ON s.class_id = c.id 
                WHERE s.id = ?";
$student = getRow($conn, $student_sql, "i", [$student_id]);

if (!$student) {
    $_SESSION['error'] = 'Student not found';
    header('Location: dashboard.php');
    exit();
}

// Get all marks for this student in the specified exam and class
$marks_sql = "SELECT m.*, sub.name as subject_name, sub.code as subject_code 
              FROM marks m 
              JOIN subjects sub ON m.subject_id = sub.id 
              WHERE m.student_id = ? AND m.exam_type = ? AND m.class_id = ?
              ORDER BY sub.name";
$marks = getRows($conn, $marks_sql, "isi", [$student_id, $exam_type, $class_id]);

// Calculate totals and grades
$total_obtained = 0;
$total_max = 0;
$subject_count = 0;

foreach ($marks as $mark) {
    $total_obtained += $mark['obtained_marks'];
    $total_max += $mark['max_marks'];
    $subject_count++;
    
    // Calculate percentage and grade for each subject
    $percentage = $mark['max_marks'] > 0 ? ($mark['obtained_marks'] / $mark['max_marks']) * 100 : 0;
    $mark['percentage'] = round($percentage, 1);
    
    // Calculate grade
    if ($percentage >= 90) $mark['grade'] = 'A+';
    elseif ($percentage >= 80) $mark['grade'] = 'A';
    elseif ($percentage >= 70) $mark['grade'] = 'B+';
    elseif ($percentage >= 60) $mark['grade'] = 'B';
    elseif ($percentage >= 50) $mark['grade'] = 'C+';
    elseif ($percentage >= 40) $mark['grade'] = 'C';
    else $mark['grade'] = 'F';
    
    // Calculate remarks
    if ($percentage >= 90) $mark['remarks'] = 'Outstanding';
    elseif ($percentage >= 80) $mark['remarks'] = 'Excellent';
    elseif ($percentage >= 70) $mark['remarks'] = 'Very Good';
    elseif ($percentage >= 60) $mark['remarks'] = 'Good';
    elseif ($percentage >= 50) $mark['remarks'] = 'Average';
    elseif ($percentage >= 40) $mark['remarks'] = 'Below Average';
    else $mark['remarks'] = 'Needs Improvement';
}

$overall_percentage = $total_max > 0 ? ($total_obtained / $total_max) * 100 : 0;

// Calculate overall grade
if ($overall_percentage >= 90) $overall_grade = 'A+';
elseif ($overall_percentage >= 80) $overall_grade = 'A';
elseif ($overall_percentage >= 70) $overall_grade = 'B+';
elseif ($overall_percentage >= 60) $overall_grade = 'B';
elseif ($overall_percentage >= 50) $overall_grade = 'C+';
elseif ($overall_percentage >= 40) $overall_grade = 'C';
else $overall_grade = 'F';

// Calculate overall remarks
if ($overall_percentage >= 90) $overall_remarks = 'Outstanding Performance';
elseif ($overall_percentage >= 80) $overall_remarks = 'Excellent Performance';
elseif ($overall_percentage >= 70) $overall_remarks = 'Very Good Performance';
elseif ($overall_percentage >= 60) $overall_remarks = 'Good Performance';
elseif ($overall_percentage >= 50) $overall_remarks = 'Average Performance';
elseif ($overall_percentage >= 40) $overall_remarks = 'Below Average Performance';
else $overall_remarks = 'Needs Significant Improvement';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Report Card - <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></title>
    <style>
        @media print {
            @page {
                size: A4;
                margin: 15mm;
            }
            
            body { 
                margin: 0; 
                padding: 0; 
                font-family: 'Times New Roman', serif;
                background: white !important;
                color: black !important;
            }
            
            .no-print { display: none !important; }
            .watermark { display: none !important; }
            
            .report-card { 
                box-shadow: none; 
                border: 3px solid #000;
                margin: 0;
                max-width: 100%;
                page-break-inside: avoid;
            }
            
            .report-header {
                background: none !important;
                color: black !important;
                padding: 20px !important;
                text-align: center;
                border-bottom: 2px solid #000 !important;
            }
            
            .report-header h1 {
                font-size: 20px !important;
                font-weight: bold !important;
                margin: 0 !important;
                text-transform: uppercase !important;
            }
            
            .school-info {
                font-size: 14px !important;
                margin-bottom: 10px !important;
            }
            
            .student-profile {
                padding: 15px !important;
                background: white !important;
                border-bottom: 1px solid #000 !important;
            }
            
            .student-photo {
                width: 80px !important;
                height: 100px !important;
                border: 1px solid #000 !important;
            }
            
            .no-photo {
                width: 80px !important;
                height: 100px !important;
                border: 1px solid #000 !important;
                font-size: 8px !important;
                background: white !important;
                color: #000 !important;
            }
            
            .student-details {
                display: block !important;
            }
            
            .detail-row {
                display: flex;
                margin-bottom: 8px !important;
                border-bottom: 1px dotted #ccc !important;
                padding-bottom: 5px !important;
            }
            
            .detail-item {
                flex: 1;
                padding: 0 !important;
                background: none !important;
                border: none !important;
                margin: 0 !important;
            }
            
            .detail-label {
                font-size: 12px !important;
                color: black !important;
                font-weight: bold !important;
            }
            
            .detail-value {
                font-size: 12px !important;
                color: black !important;
                font-weight: normal !important;
            }
            
            .examination-details {
                padding: 15px !important;
                background: white !important;
                border-bottom: 1px solid #000 !important;
            }
            
            .examination-details h3 {
                font-size: 14px !important;
                text-align: center !important;
                margin-bottom: 10px !important;
                font-weight: bold !important;
            }
            
            .exam-info {
                display: flex !important;
                justify-content: space-between !important;
                font-size: 12px !important;
            }
            
            .marks-section {
                padding: 15px !important;
            }
            
            .section-title {
                font-size: 14px !important;
                text-align: center !important;
                margin-bottom: 15px !important;
                font-weight: bold !important;
                text-decoration: underline !important;
            }
            
            .marks-table {
                width: 100%;
                border-collapse: collapse !important;
                margin: 10px 0 !important;
                font-size: 11px !important;
            }
            
            .marks-table th {
                background: none !important;
                color: black !important;
                padding: 8px !important;
                border: 1px solid #000 !important;
                font-weight: bold !important;
                text-align: center !important;
                font-size: 11px !important;
            }
            
            .marks-table td {
                padding: 6px !important;
                border: 1px solid #000 !important;
                font-size: 11px !important;
                text-align: center !important;
            }
            
            .marks-table td:first-child {
                text-align: left !important;
                font-weight: normal !important;
                background: none !important;
            }
            
            .grade {
                border: 1px solid #000 !important;
                background: white !important;
                color: black !important;
                font-weight: bold !important;
                font-size: 10px !important;
                padding: 2px 4px !important;
            }
            
            .summary-section {
                padding: 20px 15px !important;
                background: white !important;
                border-top: 2px solid #000 !important;
            }
            
            .summary-grid {
                display: block !important;
                margin-bottom: 20px !important;
            }
            
            .summary-row {
                display: flex;
                justify-content: space-between;
                margin-bottom: 10px !important;
                padding: 8px !important;
                border: 1px solid #000 !important;
            }
            
            .summary-item {
                text-align: left !important;
                padding: 0 !important;
                background: none !important;
                border: none !important;
                flex: 1;
            }
            
            .summary-label {
                font-size: 12px !important;
                color: black !important;
                font-weight: bold !important;
            }
            
            .summary-value {
                font-size: 14px !important;
                color: black !important;
                font-weight: bold !important;
            }
            
            .overall-remarks {
                text-align: center !important;
                padding: 15px !important;
                border: 1px solid #000 !important;
                margin-top: 15px !important;
            }
            
            .overall-remarks h4 {
                font-size: 14px !important;
                margin-bottom: 10px !important;
                font-weight: bold !important;
            }
            
            .overall-remarks p {
                font-size: 12px !important;
                color: black !important;
                font-style: normal !important;
            }
        }
        
        .report-card {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border: 3px solid #000;
            font-family: 'Times New Roman', serif;
        }
        
        .report-header {
            text-align: center;
            padding: 30px 20px;
            border-bottom: 3px solid #000;
            background: white;
        }
        
        .report-header h1 {
            font-size: 24px;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        .school-info {
            font-size: 16px;
            margin-bottom: 15px;
            font-weight: bold;
        }
        
        .student-profile {
            padding: 20px;
            border-bottom: 2px solid #000;
        }
        
        .student-photo {
            width: 120px;
            height: 150px;
            border: 2px solid #000;
            object-fit: cover;
        }
        
        .no-photo {
            width: 120px;
            height: 150px;
            border: 2px solid #000;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            color: #666;
            background: #f9f9f9;
        }
        
        .student-details {
            display: block;
        }
        
        .detail-row {
            display: flex;
            margin-bottom: 10px;
            border-bottom: 1px dotted #ccc;
            padding-bottom: 8px;
        }
        
        .detail-item {
            flex: 1;
            display: flex;
            align-items: center;
        }
        
        .detail-label {
            font-size: 13px;
            color: #000;
            font-weight: bold;
            margin-right: 10px;
            min-width: 120px;
        }
        
        .detail-value {
            font-size: 13px;
            color: #000;
            font-weight: normal;
        }
        
        .examination-details {
            padding: 20px;
            border-bottom: 2px solid #000;
            background: #f9f9f9;
        }
        
        .examination-details h3 {
            font-size: 16px;
            text-align: center;
            margin-bottom: 15px;
            font-weight: bold;
            text-decoration: underline;
        }
        
        .exam-info {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
        }
        
        .marks-section {
            padding: 20px;
        }
        
        .section-title {
            font-size: 16px;
            text-align: center;
            margin-bottom: 20px;
            font-weight: bold;
            text-decoration: underline;
        }
        
        .marks-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-family: 'Times New Roman', serif;
        }
        
        .marks-table th {
            background: #f0f0f0;
            color: #000;
            padding: 10px 8px;
            border: 2px solid #000;
            font-weight: bold;
            text-align: center;
            font-size: 13px;
        }
        
        .marks-table td {
            padding: 8px;
            border: 1px solid #000;
            font-size: 13px;
            text-align: center;
        }
        
        .marks-table td:first-child {
            text-align: left;
            font-weight: normal;
        }
        
        .grade {
            font-weight: bold;
            padding: 4px 8px;
            border: 1px solid #000;
            background: white;
            color: black;
            font-size: 12px;
        }
        
        .summary-section {
            padding: 25px 20px;
            background: #f9f9f9;
            border-top: 3px solid #000;
        }
        
        .summary-grid {
            display: block;
            margin-bottom: 25px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding: 10px;
            border: 1px solid #000;
            background: white;
        }
        
        .summary-item {
            text-align: left;
            padding: 0;
            background: none;
            border: none;
            flex: 1;
        }
        
        .summary-label {
            font-size: 13px;
            color: #000;
            font-weight: bold;
        }
        
        .summary-value {
            font-size: 15px;
            color: #000;
            font-weight: bold;
        }
        
        .overall-remarks {
            text-align: center;
            padding: 20px;
            border: 2px solid #000;
            background: white;
            margin-top: 20px;
        }
        
        .overall-remarks h4 {
            font-size: 16px;
            margin-bottom: 15px;
            font-weight: bold;
        }
        
        .overall-remarks p {
            font-size: 14px;
            color: #000;
            font-style: normal;
            line-height: 1.5;
        }
        
        .action-buttons {
            padding: 20px;
            text-align: center;
            border-top: 1px solid #e1e8ed;
            background: #f8f9fa;
        }
        
        .btn {
            padding: 12px 25px;
            margin: 0 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
    </style>
</head>
<body>
    <div class="report-card">
    <!-- Report Header -->
    <div class="report-header">
        <div class="school-info">School Management System</div>
        <h1>Student Report Card</h1>
        <div>Academic Year: <?php echo date('Y'); ?></div>
    </div>
    
    <!-- Student Profile Section -->
    <div class="student-profile">
        <div style="display: flex; gap: 30px; align-items: flex-start;">
            <div>
                <?php if ($student['profile_photo']): ?>
                    <img src="../uploads/students/<?php echo htmlspecialchars($student['profile_photo']); ?>" 
                         alt="Student Photo" class="student-photo">
                <?php else: ?>
                    <div class="no-photo">No Photo</div>
                <?php endif; ?>
            </div>
            
            <div class="student-details" style="flex: 1;">
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Student Name:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Roll Number:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($student['roll_number'] ?: 'N/A'); ?></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Class & Section:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($student['class_name'] . ' ' . $student['section']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Father's Name:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($student['father_name'] ?: 'N/A'); ?></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Date of Birth:</span>
                        <span class="detail-value"><?php echo $student['date_of_birth'] ? formatDate($student['date_of_birth']) : 'N/A'; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Gender:</span>
                        <span class="detail-value"><?php echo ucfirst($student['gender'] ?: 'N/A'); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Examination Details -->
    <div class="examination-details">
        <h3>Examination Details</h3>
        <div class="exam-info">
            <div><strong>Exam Type:</strong> <?php 
                $exam_name = '';
                switch($exam_type) {
                    case 'mid_term': $exam_name = 'Mid Term Examination'; break;
                    case 'final_term': $exam_name = 'Final Term Examination'; break;
                    case 'unit_test_1': $exam_name = 'Unit Test 1'; break;
                    case 'unit_test_2': $exam_name = 'Unit Test 2'; break;
                    default: $exam_name = ucfirst(str_replace('_', ' ', $exam_type)); break;
                }
                echo $exam_name;
            ?></div>
            <div><strong>Total Subjects:</strong> <?php echo $subject_count; ?></div>
            <div><strong>Date:</strong> <?php echo date('F d, Y'); ?></div>
        </div>
    </div>
    
    <!-- Marks Section -->
    <div class="marks-section">
        <h3 class="section-title">Statement of Marks</h3>
        <table class="marks-table">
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
                <?php if (!empty($marks)): ?>
                    <?php foreach ($marks as $mark): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($mark['subject_name']); ?></td>
                            <td><?php echo $mark['max_marks']; ?></td>
                            <td><?php echo $mark['obtained_marks']; ?></td>
                            <td><?php echo $mark['percentage']; ?>%</td>
                            <td><span class="grade"><?php echo $mark['grade']; ?></span></td>
                            <td><?php echo $mark['remarks']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 30px; font-weight: bold;">
                            No marks found for this student in the specified examination.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Summary Section -->
    <div class="summary-section">
        <h3 class="section-title">Summary</h3>
        <div class="summary-grid">
            <div class="summary-row">
                <div class="summary-item">
                    <span class="summary-label">Total Obtained Marks:</span>
                    <span class="summary-value"><?php echo $total_obtained; ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Total Maximum Marks:</span>
                    <span class="summary-value"><?php echo $total_max; ?></span>
                </div>
            </div>
            
            <div class="summary-row">
                <div class="summary-item">
                    <span class="summary-label">Overall Percentage:</span>
                    <span class="summary-value"><?php echo round($overall_percentage, 1); ?>%</span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Overall Grade:</span>
                    <span class="summary-value"><span class="grade"><?php echo $overall_grade; ?></span></span>
                </div>
            </div>
        </div>
        
        <div class="overall-remarks">
            <h4>Teacher's Remarks</h4>
            <p><?php echo $overall_remarks; ?></p>
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div class="action-buttons no-print">
        <button onclick="window.print()" class="btn btn-primary">🖨️ Print Report Card</button>
        <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
    </div>
</div>
</body>
</html>
