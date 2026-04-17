<?php
// Additional helper functions for School Management System

// Get total count for dashboard
function getTotalCount($conn, $table, $condition = '') {
    $sql = "SELECT COUNT(*) as count FROM $table";
    if ($condition) {
        $sql .= " WHERE " . $condition;
    }
    $result = getRow($conn, $sql);
    return $result['count'] ?? 0;
}

// Get student count by class
function getStudentCountByClass($conn, $class_id) {
    $sql = "SELECT COUNT(*) as count FROM students WHERE class_id = ?";
    $result = getRow($conn, $sql, "i", [$class_id]);
    return $result['count'] ?? 0;
}

// Get teacher's assigned classes
function getTeacherClasses($conn, $teacher_id) {
    // The teacher_id parameter is actually the user_id from session
    // Classes are assigned using user_id (like in assign_class.php)
    $sql = "SELECT DISTINCT c.* FROM classes c 
            WHERE c.teacher_id = ?";
    return getRows($conn, $sql, "i", [$teacher_id]);
}

// Get teacher's assigned subjects
function getTeacherSubjects($conn, $teacher_id, $class_id = null) {
    $sql = "SELECT DISTINCT s.* FROM subjects s 
            JOIN teacher_subjects ts ON s.id = ts.subject_id 
            WHERE ts.teacher_id = ?";
    $types = "i";
    $params = [$teacher_id];
    
    if ($class_id) {
        $sql .= " AND ts.class_id = ?";
        $types .= "i";
        $params[] = $class_id;
    }
    
    return getRows($conn, $sql, $types, $params);
}

// Get student attendance percentage
function getAttendancePercentage($conn, $student_id, $start_date = null, $end_date = null) {
    $sql = "SELECT 
            COUNT(*) as total_days,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days
            FROM attendance WHERE student_id = ?";
    
    $params = ["i", [$student_id]];
    
    if ($start_date) {
        $sql .= " AND date >= ?";
        $params[0] .= "s";
        $params[1][] = $start_date;
    }
    
    if ($end_date) {
        $sql .= " AND date <= ?";
        $params[0] .= "s";
        $params[1][] = $end_date;
    }
    
    $result = getRow($conn, $sql, $params[0], $params[1]);
    
    if ($result['total_days'] > 0) {
        return round(($result['present_days'] / $result['total_days']) * 100, 2);
    }
    
    return 0;
}

// Get student marks average
function getStudentAverage($conn, $student_id, $subject_id = null) {
    $sql = "SELECT AVG((obtained_marks / max_marks) * 100) as average 
            FROM marks WHERE student_id = ?";
    
    $params = ["i", [$student_id]];
    
    if ($subject_id) {
        $sql .= " AND subject_id = ?";
        $params[0] .= "i";
        $params[1][] = $subject_id;
    }
    
    $result = getRow($conn, $sql, $params[0], $params[1]);
    return round($result['average'] ?? 0, 2);
}

// Get unread announcements count
function getUnreadAnnouncementsCount($conn, $user_id, $user_role) {
    $sql = "SELECT COUNT(*) as count FROM announcements a 
            WHERE a.status = 'active' 
            AND a.id NOT IN (
                SELECT announcement_id FROM announcement_reads WHERE user_id = ?
            )
            AND (a.target_role = 'all' OR a.target_role = ?)";
    
    $params = ["is", [$user_id, $user_role]];
    
    // If student, check class-specific announcements
    if ($user_role === 'student') {
        $student_sql = "SELECT class_id FROM students WHERE user_id = ?";
        $student = getRow($conn, $student_sql, "i", [$user_id]);
        
        if ($student && $student['class_id']) {
            $sql .= " OR (a.target_role = 'student' AND a.target_class_id = ?)";
            $params[0] .= "i";
            $params[1][] = $student['class_id'];
        }
    }
    
    $result = getRow($conn, $sql, $params[0], $params[1]);
    return $result['count'] ?? 0;
}

// Get announcements for user
function getUserAnnouncements($conn, $user_id, $user_role, $limit = 10) {
    $sql = "SELECT a.*, ar.read_at FROM announcements a 
            LEFT JOIN announcement_reads ar ON a.id = ar.announcement_id AND ar.user_id = ?
            WHERE a.status = 'active' 
            AND (a.target_role = 'all' OR a.target_role = ?)";
    
    $params = ["is", [$user_id, $user_role]];
    
    // If student, include class-specific announcements
    if ($user_role === 'student') {
        $student_sql = "SELECT class_id FROM students WHERE user_id = ?";
        $student = getRow($conn, $student_sql, "i", [$user_id]);
        
        if ($student && $student['class_id']) {
            $sql .= " OR (a.target_role = 'student' AND a.target_class_id = ?)";
            $params[0] .= "i";
            $params[1][] = $student['class_id'];
        }
    }
    
    $sql .= " ORDER BY a.created_at DESC LIMIT ?";
    $params[0] .= "i";
    $params[1][] = $limit;
    
    return getRows($conn, $sql, $params[0], $params[1]);
}

// Mark announcement as read
function markAnnouncementAsRead($conn, $announcement_id, $user_id) {
    $check_sql = "SELECT id FROM announcement_reads WHERE announcement_id = ? AND user_id = ?";
    $exists = getRow($conn, $check_sql, "ii", [$announcement_id, $user_id]);
    
    if (!$exists) {
        $sql = "INSERT INTO announcement_reads (announcement_id, user_id) VALUES (?, ?)";
        insertData($conn, $sql, "ii", [$announcement_id, $user_id]);
    }
}

// Get class details with teacher
function getClassDetails($conn, $class_id) {
    $sql = "SELECT c.*, t.first_name, t.last_name 
            FROM classes c 
            LEFT JOIN teachers t ON c.teacher_id = t.id 
            WHERE c.id = ?";
    return getRow($conn, $sql, "i", [$class_id]);
}

// Get student details with class
function getStudentDetails($conn, $student_id) {
    $sql = "SELECT s.*, c.name as class_name, c.section 
            FROM students s 
            LEFT JOIN classes c ON s.class_id = c.id 
            WHERE s.id = ?";
    return getRow($conn, $sql, "i", [$student_id]);
}

// Get teacher details
function getTeacherDetails($conn, $teacher_id) {
    $sql = "SELECT t.*, u.username, u.email 
            FROM teachers t 
            JOIN users u ON t.user_id = u.id 
            WHERE t.id = ?";
    return getRow($conn, $sql, "i", [$teacher_id]);
}

// Pagination helper
function getPagination($total_records, $per_page = 10, $current_page = 1) {
    $total_pages = ceil($total_records / $per_page);
    $offset = ($current_page - 1) * $per_page;
    
    return [
        'total_records' => $total_records,
        'per_page' => $per_page,
        'total_pages' => $total_pages,
        'current_page' => $current_page,
        'offset' => $offset,
        'has_next' => $current_page < $total_pages,
        'has_prev' => $current_page > 1
    ];
}

// Generate pagination HTML
function generatePaginationHTML($pagination, $base_url) {
    $html = '<div class="pagination">';
    
    if ($pagination['has_prev']) {
        $html .= '<a href="' . $base_url . '?page=' . ($pagination['current_page'] - 1) . '" class="prev">« Previous</a>';
    }
    
    for ($i = 1; $i <= $pagination['total_pages']; $i++) {
        $active = $i == $pagination['current_page'] ? 'active' : '';
        $html .= '<a href="' . $base_url . '?page=' . $i . '" class="' . $active . '">' . $i . '</a>';
    }
    
    if ($pagination['has_next']) {
        $html .= '<a href="' . $base_url . '?page=' . ($pagination['current_page'] + 1) . '" class="next">Next »</a>';
    }
    
    $html .= '</div>';
    return $html;
}

// Export to CSV helper
function exportToCSV($data, $filename, $headers = []) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    if (!empty($headers)) {
        fputcsv($output, $headers);
    }
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}

// Format date function
function formatDate($date) {
    if (empty($date)) {
        return 'N/A';
    }
    $timestamp = strtotime($date);
    return date('M d, Y', $timestamp);
}

// Clean input function
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

?>
