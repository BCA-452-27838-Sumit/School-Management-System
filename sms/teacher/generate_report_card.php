<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in
requireLogin();

// Get parameters
$student_id = cleanInput($_GET['student_id'] ?? '');
$class_id = cleanInput($_GET['class_id'] ?? '');
$subject_id = cleanInput($_GET['subject_id'] ?? '');
$exam_type = cleanInput($_GET['exam_type'] ?? '');

if (empty($student_id) || empty($class_id) || empty($subject_id) || empty($exam_type)) {
    showError('Missing required parameters for report card generation');
    header('Location: marks.php');
    exit();
}

// Get student information
$student_sql = "SELECT s.*, c.name as class_name, c.section as class_section 
                FROM students s 
                JOIN classes c ON s.class_id = c.id 
                WHERE s.id = ?";
$student = getRow($conn, $student_sql, "i", [$student_id]);

if (!$student) {
    showError('Student not found');
    header('Location: marks.php');
    exit();
}

// Get student's additional marks for all subjects in this exam (for comprehensive report)
$all_marks_sql = "SELECT m.*, sub.name as subject_name 
                  FROM marks m 
                  JOIN subjects sub ON m.subject_id = sub.id 
                  WHERE m.student_id = ? AND m.exam_type = ? AND m.class_id = ?";
$all_marks = getRows($conn, $all_marks_sql, "isi", [$student_id, $exam_type, $class_id]);

// Get subject information
$subject_sql = "SELECT * FROM subjects WHERE id = ?";
$subject = getRow($conn, $subject_sql, "i", [$subject_id]);

if (!$subject) {
    showError('Subject not found');
    header('Location: marks.php');
    exit();
}

// Get marks for this student, subject, and exam type
$marks_sql = "SELECT * FROM marks WHERE student_id = ? AND subject_id = ? AND exam_type = ?";
$marks = getRow($conn, $marks_sql, "iis", [$student_id, $subject_id, $exam_type]);

if (!$marks) {
    showError('Marks not found for this student');
    header('Location: marks.php');
    exit();
}

// Calculate percentage and grade
$percentage = ($marks['max_marks'] > 0) ? round(($marks['obtained_marks'] / $marks['max_marks']) * 100, 1) : 0;

if ($percentage >= 90) $grade = 'A+';
elseif ($percentage >= 80) $grade = 'A';
elseif ($percentage >= 70) $grade = 'B+';
elseif ($percentage >= 60) $grade = 'B';
elseif ($percentage >= 50) $grade = 'C';
elseif ($percentage >= 40) $grade = 'D';
else $grade = 'F';

// Get teacher information for this subject
$teacher_sql = "SELECT t.* FROM teachers t 
                JOIN teacher_subjects ts ON t.id = ts.teacher_id 
                WHERE ts.subject_id = ? AND ts.class_id = ?";
$teacher = getRow($conn, $teacher_sql, "ii", [$subject_id, $class_id]);

// Get school information (you might want to add a school_settings table)
$school_name = "SMS School"; // You can make this configurable
$school_address = "School Address"; // You can make this configurable
$school_phone = "School Phone"; // You can make this configurable

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Card - <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        
        .report-card {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border: 2px solid #333;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            border-bottom: 3px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .school-name {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .report-title {
            font-size: 20px;
            font-weight: bold;
            margin-top: 20px;
            color: #333;
        }
        
        .profile-section {
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .student-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007bff;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: #6c757d;
        }
        
        .student-details {
            flex: 1;
        }
        
        .student-name {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
        }
        
        .detail-label {
            font-weight: bold;
            color: #666;
        }
        
        .detail-value {
            color: #333;
        }
        
        .marks-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            border: 2px solid #333;
        }
        
        .marks-table th,
        .marks-table td {
            border: 1px solid #333;
            padding: 12px;
            text-align: left;
        }
        
        .marks-table th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
        }
        
        .marks-table td {
            text-align: center;
        }
        
        .grade-a { color: #28a745; font-weight: bold; }
        .grade-b { color: #17a2b8; font-weight: bold; }
        .grade-c { color: #ffc107; font-weight: bold; }
        .grade-d { color: #fd7e14; font-weight: bold; }
        .grade-f { color: #dc3545; font-weight: bold; }
        
        .percentage {
            font-size: 18px;
            font-weight: bold;
        }
        
        .footer {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
        
        .signature-section {
            text-align: center;
        }
        
        .signature-line {
            border-top: 1px solid #333;
            width: 200px;
            margin: 30px auto 10px;
        }
        
        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        
        @media print {
            body { background: white; }
            .report-card { box-shadow: none; border: 1px solid #333; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">Print Report Card</button>
    
    <div class="report-card">
        <div class="header">
            <div class="school-name"><?php echo htmlspecialchars($school_name); ?></div>
            <div><?php echo htmlspecialchars($school_address); ?> | <?php echo htmlspecialchars($school_phone); ?></div>
            <div class="report-title">STUDENT REPORT CARD</div>
            <div><?php echo htmlspecialchars($exam_type); ?> Examination - <?php echo htmlspecialchars($marks['academic_year']); ?></div>
        </div>
        
        <div class="profile-section">
            <div class="student-photo">
                <?php if (!empty($student['profile_photo']) && file_exists('../uploads/students/' . $student['profile_photo'])): ?>
                    <img src="<?php echo '../uploads/students/' . htmlspecialchars($student['profile_photo']); ?>" alt="Student Photo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                <?php else: ?>
                    <i class="fas fa-user"></i>
                <?php endif; ?>
            </div>
            
            <div class="student-details">
                <div class="student-name"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></div>
                <div class="detail-grid">
                    <div class="detail-item">
                        <span class="detail-label">Roll Number:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($student['roll_number'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Class:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($student['class_name'] . ' ' . ($student['class_section'] ?? '')); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Date of Birth:</span>
                        <span class="detail-value"><?php echo !empty($student['date_of_birth']) ? formatDate($student['date_of_birth']) : 'N/A'; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Gender:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($student['gender'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Blood Group:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($student['blood_group'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Phone:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($student['email'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Address:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($student['address'] ?? 'N/A'); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Examination Details -->
        <div class="info-section" style="margin-bottom: 20px;">
            <h3>Examination Details</h3>
            <div class="detail-grid">
                <div class="detail-item">
                    <span class="detail-label">Exam Type:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($exam_type); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Semester:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($marks['semester']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Academic Year:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($marks['academic_year']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Report Date:</span>
                    <span class="detail-value"><?php echo date('M d, Y'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Comprehensive Marks Table -->
        <h3 style="margin-bottom: 15px; color: #333;">All Subjects Performance</h3>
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
                <?php 
                $total_max_marks = 0;
                $total_obtained_marks = 0;
                $subject_count = 0;
                
                foreach ($all_marks as $mark): 
                    $subject_percentage = ($mark['max_marks'] > 0) ? round(($mark['obtained_marks'] / $mark['max_marks']) * 100, 1) : 0;
                    
                    if ($subject_percentage >= 90) $subject_grade = 'A+';
                    elseif ($subject_percentage >= 80) $subject_grade = 'A';
                    elseif ($subject_percentage >= 70) $subject_grade = 'B+';
                    elseif ($subject_percentage >= 60) $subject_grade = 'B';
                    elseif ($subject_percentage >= 50) $subject_grade = 'C';
                    elseif ($subject_percentage >= 40) $subject_grade = 'D';
                    else $subject_grade = 'F';
                    
                    $total_max_marks += $mark['max_marks'];
                    $total_obtained_marks += $mark['obtained_marks'];
                    $subject_count++;
                    
                    // Determine remarks based on grade
                    if ($subject_grade == 'A+' || $subject_grade == 'A') $remarks = 'Excellent';
                    elseif ($subject_grade == 'B+') $remarks = 'Very Good';
                    elseif ($subject_grade == 'B') $remarks = 'Good';
                    elseif ($subject_grade == 'C') $remarks = 'Average';
                    elseif ($subject_grade == 'D') $remarks = 'Below Average';
                    else $remarks = 'Needs Improvement';
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($mark['subject_name']); ?></td>
                        <td><?php echo $mark['max_marks']; ?></td>
                        <td><?php echo $mark['obtained_marks']; ?></td>
                        <td class="percentage"><?php echo $subject_percentage; ?>%</td>
                        <td class="grade-<?php echo strtolower(substr($subject_grade, 0, 1)); ?>"><?php echo $subject_grade; ?></td>
                        <td><?php echo $remarks; ?></td>
                    </tr>
                <?php endforeach; ?>
                
                <?php if ($subject_count > 0): ?>
                    <tr style="background-color: #f8f9fa; font-weight: bold;">
                        <td>Total</td>
                        <td><?php echo $total_max_marks; ?></td>
                        <td><?php echo $total_obtained_marks; ?></td>
                        <td class="percentage"><?php echo round(($total_obtained_marks / $total_max_marks) * 100, 1); ?>%</td>
                        <td colspan="2">Overall Performance</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        
        <!-- Subject Focus (Original Subject) -->
        <?php if ($subject_id && $marks): ?>
            <h3 style="margin: 30px 0 15px; color: #333;">Subject Focus: <?php echo htmlspecialchars($subject['name']); ?></h3>
            <table class="marks-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Maximum Marks</th>
                        <th>Obtained Marks</th>
                        <th>Percentage</th>
                        <th>Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?php echo htmlspecialchars($subject['name']); ?></td>
                        <td><?php echo $marks['max_marks']; ?></td>
                        <td><?php echo $marks['obtained_marks']; ?></td>
                        <td class="percentage"><?php echo $percentage; ?>%</td>
                        <td class="grade-<?php echo strtolower(substr($grade, 0, 1)); ?>"><?php echo $grade; ?></td>
                    </tr>
                </tbody>
            </table>
        <?php endif; ?>
        
        <div class="footer">
            <div class="signature-section">
                <div>Class Teacher</div>
                <div class="signature-line"></div>
                <div><?php echo htmlspecialchars($teacher['first_name'] . ' ' . ($teacher['last_name'] ?? '')); ?></div>
            </div>
            
            <div class="signature-section">
                <div>Principal</div>
                <div class="signature-line"></div>
                <div>Principal Signature</div>
            </div>
            
            <div class="signature-section">
                <div>Parent's Signature</div>
                <div class="signature-line"></div>
                <div>Parent/Guardian</div>
            </div>
        </div>
    </div>
</body>
</html>
