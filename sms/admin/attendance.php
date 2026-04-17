<?php
$page_title = 'Attendance Reports';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Handle form submissions BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
} else {
    $action = $_GET['action'] ?? '';
}

if ($action === 'export') {
        $class_id = cleanInput($_POST['class_id'] ?? $_GET['class_id'] ?? '');
        $student_id = cleanInput($_POST['student_id'] ?? $_GET['student_id'] ?? '');
        $date_from = cleanInput($_POST['date_from'] ?? $_GET['date_from'] ?? '');
        $date_to = cleanInput($_POST['date_to'] ?? $_GET['date_to'] ?? '');
        
        // Build WHERE conditions
        $where_conditions = ["1=1"];
        $params = [];
        $types = "";
        
        if ($class_id) {
            $where_conditions[] = "a.class_id = ?";
            $params[] = $class_id;
            $types .= "i";
        }
        
        if ($student_id) {
            $where_conditions[] = "a.student_id = ?";
            $params[] = $student_id;
            $types .= "i";
        }
        
        if ($date_from) {
            $where_conditions[] = "a.date >= ?";
            $params[] = $date_from;
            $types .= "s";
        }
        
        if ($date_to) {
            $where_conditions[] = "a.date <= ?";
            $params[] = $date_to;
            $types .= "s";
        }
        
        $where_clause = "WHERE " . implode(" AND ", $where_conditions);
        
        // Get attendance data
        $attendance_sql = "SELECT a.*, s.first_name, s.last_name, s.roll_number, c.name as class_name, c.section,
                          u.username as marked_by_username
                          FROM attendance a 
                          JOIN students s ON a.student_id = s.id 
                          JOIN classes c ON a.class_id = c.id 
                          JOIN users u ON a.marked_by = u.id 
                          $where_clause 
                          ORDER BY a.date DESC, s.last_name, s.first_name";
        
        $attendance_records = getRows($conn, $attendance_sql, $types, $params);
        
        // Export to CSV
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename=attendance_export_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // CSV header
        fputcsv($output, ['Date', 'Student Name', 'Roll Number', 'Class', 'Status', 'Remarks', 'Marked By']);
        
        // CSV data
        foreach ($attendance_records as $record) {
            fputcsv($output, [
                $record['date'],
                $record['first_name'] . ' ' . $record['last_name'],
                $record['roll_number'],
                $record['class_name'] . ' - ' . $record['section'],
                ucfirst($record['status']),
                $record['remarks'],
                $record['marked_by_username']
            ]);
        }
        
        fclose($output);
        exit();
    }

// Now include header after all redirects are handled
require_once '../includes/header.php';

// Get filters
$class_id = cleanInput($_GET['class_id'] ?? '');
$student_id = cleanInput($_GET['student_id'] ?? '');
$date_from = cleanInput($_GET['date_from'] ?? date('Y-m-01'));
$date_to = cleanInput($_GET['date_to'] ?? date('Y-m-t'));

// Build WHERE conditions
$where_conditions = ["1=1"];
$params = [];
$types = "";

if ($class_id) {
    $where_conditions[] = "a.class_id = ?";
    $params[] = $class_id;
    $types .= "i";
}

if ($student_id) {
    $where_conditions[] = "a.student_id = ?";
    $params[] = $student_id;
    $types .= "i";
}

if ($date_from) {
    $where_conditions[] = "a.date >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if ($date_to) {
    $where_conditions[] = "a.date <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get attendance data
$attendance_sql = "SELECT a.*, s.first_name, s.last_name, s.roll_number, c.name as class_name, c.section,
                  u.username as marked_by_username
                  FROM attendance a 
                  JOIN students s ON a.student_id = s.id 
                  JOIN classes c ON a.class_id = c.id 
                  JOIN users u ON a.marked_by = u.id 
                  $where_clause 
                  ORDER BY a.date DESC, s.last_name, s.first_name";

$attendance_records = getRows($conn, $attendance_sql, $types, $params);

// Calculate statistics
$total_present = 0;
$total_absent = 0;
$total_late = 0;

foreach ($attendance_records as $record) {
    switch ($record['status']) {
        case 'present':
            $total_present++;
            break;
        case 'absent':
            $total_absent++;
            break;
        case 'late':
            $total_late++;
            break;
    }
}

$total_days = $total_present + $total_absent + $total_late;
$attendance_rate = $total_days > 0 ? round(($total_present / $total_days) * 100, 1) : 0;
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Attendance Reports</h3>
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
                    <label for="date_from">From Date</label>
                    <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                </div>
                
                <div class="form-group">
                    <label for="date_to">To Date</label>
                    <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Filter</button>
                <button type="submit" name="action" value="export" class="btn btn-success">Export to CSV</button>
            </div>
        </form>
        
        <!-- Statistics Cards -->
        <div class="stats-grid" style="margin-bottom: 30px;">
            <div class="stat-card success">
                <div class="stat-icon">✅</div>
                <div class="stat-value"><?php echo $total_present; ?></div>
                <div class="stat-label">Present Days</div>
            </div>
            
            <div class="stat-card danger">
                <div class="stat-icon">❌</div>
                <div class="stat-value"><?php echo $total_absent; ?></div>
                <div class="stat-label">Absent Days</div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon">⏰</div>
                <div class="stat-value"><?php echo $total_late; ?></div>
                <div class="stat-label">Late Days</div>
            </div>
            
            <div class="stat-card primary">
                <div class="stat-icon">📊</div>
                <div class="stat-value"><?php echo $attendance_rate; ?>%</div>
                <div class="stat-label">Attendance Rate</div>
            </div>
        </div>
        
        <!-- Attendance Table -->
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Student Name</th>
                        <th>Roll Number</th>
                        <th>Class</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <th>Marked By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($attendance_records)): ?>
                        <?php foreach ($attendance_records as $record): ?>
                            <tr>
                                <td><?php echo formatDate($record['date']); ?></td>
                                <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($record['roll_number']); ?></td>
                                <td><?php echo htmlspecialchars($record['class_name'] . ' - ' . $record['section']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $record['status'] === 'present' ? 'success' : ($record['status'] === 'absent' ? 'danger' : 'warning'); ?>">
                                        <?php echo ucfirst($record['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($record['remarks']); ?></td>
                                <td><?php echo htmlspecialchars($record['marked_by_username']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px; color: #7f8c8d;">
                                No attendance records found for the selected criteria
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
