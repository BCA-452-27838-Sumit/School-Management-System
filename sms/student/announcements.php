<?php
$page_title = 'Announcements';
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

// Get announcements for this student
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build WHERE conditions for student
$where_conditions = ["a.status = 'active'"];
$params = ["", []];

// General announcements for all users
$where_conditions[] = "(a.target_role = 'all' OR a.target_role = 'student')";

// Class-specific announcements
if ($student['class_id']) {
    $where_conditions[] = "(a.target_class_id IS NULL OR a.target_class_id = ?)";
    $params[0] .= "i";
    $params[1][] = $student['class_id'];
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get total count
$total_sql = "SELECT COUNT(*) as count FROM announcements a $where_clause";
$total_result = getRow($conn, $total_sql, $params[0], $params[1]);
$total_announcements = $total_result['count'];

// Get announcements with pagination
$announcements_sql = "SELECT a.*, u.username as created_by_username, c.name as class_name, c.section,
                      ar.read_at
                      FROM announcements a 
                      JOIN users u ON a.created_by = u.id 
                      LEFT JOIN classes c ON a.target_class_id = c.id 
                      LEFT JOIN announcement_reads ar ON a.id = ar.announcement_id AND ar.user_id = ?
                      $where_clause 
                      ORDER BY a.created_at DESC 
                      LIMIT ? OFFSET ?";
$announcement_params = array_merge([$_SESSION['user_id']], $params[1], [$per_page, $offset]);
$announcement_types = "i" . $params[0] . "ii";
$announcements = getRows($conn, $announcements_sql, $announcement_types, $announcement_params);

$pagination = getPagination($total_announcements, $per_page, $page);

// Mark announcements as read
foreach ($announcements as $announcement) {
    if (!$announcement['read_at']) {
        markAnnouncementAsRead($conn, $announcement['id'], $_SESSION['user_id']);
    }
}
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Announcements</h3>
        <span style="font-size: 14px; color: #7f8c8d;">
            <?php echo $total_announcements; ?> announcements available
        </span>
    </div>
    <div class="card-body">
        <?php if (!empty($announcements)): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Target</th>
                            <th>Class</th>
                            <th>Created By</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($announcements as $announcement): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($announcement['title']); ?></strong>
                                        <div style="font-size: 12px; color: #7f8c8d; margin-top: 5px;">
                                            <?php 
                                            $message = $announcement['message'];
                                            if (strlen($message) > 120) {
                                                echo htmlspecialchars(substr($message, 0, 120)) . '...';
                                            } else {
                                                echo htmlspecialchars($message);
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $announcement['target_role'] === 'all' ? 'info' : 'success'; ?>">
                                        <?php echo ucfirst($announcement['target_role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($announcement['class_name']): ?>
                                        <?php echo htmlspecialchars($announcement['class_name'] . ' - ' . $announcement['section']); ?>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">All Classes</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($announcement['created_by_username']); ?></td>
                                <td><?php echo formatDate($announcement['created_at']); ?></td>
                                <td>
                                    <?php if ($announcement['read_at']): ?>
                                        <span class="badge badge-success">Read</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">New</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($pagination['total_pages'] > 1): ?>
                <div style="margin-top: 20px;">
                    <?php echo generatePaginationHTML($pagination, 'announcements.php'); ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                No announcements found.
            </p>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Announcements -->
<div class="card" style="margin-top: 30px;">
    <div class="card-header">
        <h3 class="card-title">Recent Announcements</h3>
    </div>
    <div class="card-body">
        <?php
        // Get recent announcements (last 5)
        $recent_sql = "SELECT a.*, u.username as created_by_username, c.name as class_name, c.section,
                      ar.read_at
                      FROM announcements a 
                      JOIN users u ON a.created_by = u.id 
                      LEFT JOIN classes c ON a.target_class_id = c.id 
                      LEFT JOIN announcement_reads ar ON a.id = ar.announcement_id AND ar.user_id = ?
                      $where_clause 
                      ORDER BY a.created_at DESC 
                      LIMIT 5";
        $recent_params = array_merge([$_SESSION['user_id']], $params[1]);
        $recent_announcements = getRows($conn, $recent_sql, "i" . $params[0], $recent_params);
        ?>
        
        <?php if (!empty($recent_announcements)): ?>
            <?php foreach ($recent_announcements as $announcement): ?>
                <div style="padding: 20px; border-bottom: 1px solid #e1e8ed; <?php echo !$announcement['read_at'] ? 'background: #f8f9fa;' : ''; ?>">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                        <h4 style="color: #2c3e50; margin: 0;">
                            <?php echo htmlspecialchars($announcement['title']); ?>
                            <?php if (!$announcement['read_at']): ?>
                                <span class="badge badge-warning" style="margin-left: 10px;">New</span>
                            <?php endif; ?>
                        </h4>
                        <div style="font-size: 12px; color: #95a5a6;">
                            <?php echo formatDate($announcement['created_at']); ?>
                        </div>
                    </div>
                    
                    <div style="color: #7f8c8d; line-height: 1.6; margin-bottom: 15px;">
                        <?php echo nl2br(htmlspecialchars($announcement['message'])); ?>
                    </div>
                    
                    <div style="display: flex; gap: 15px; font-size: 12px; color: #95a5a6;">
                        <span>🎯 <?php echo ucfirst($announcement['target_role']); ?></span>
                        <?php if ($announcement['class_name']): ?>
                            <span>🏫 <?php echo htmlspecialchars($announcement['class_name'] . ' - ' . $announcement['section']); ?></span>
                        <?php endif; ?>
                        <span>👤 <?php echo htmlspecialchars($announcement['created_by_username']); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                No recent announcements found.
            </p>
        <?php endif; ?>
    </div>
</div>

<!-- Important Announcements -->
<div class="card" style="margin-top: 30px;">
    <div class="card-header">
        <h3 class="card-title">Important Information</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <div style="padding: 15px; background: #e3f2fd; border-radius: 8px; border-left: 4px solid #2196f3;">
                <h5 style="margin-bottom: 10px; color: #1976d2;">📚 Academic Updates</h5>
                <p style="font-size: 14px; color: #555; margin: 0;">
                    Check regularly for exam schedules, result announcements, and academic calendar updates.
                </p>
            </div>
            
            <div style="padding: 15px; background: #f3e5f5; border-radius: 8px; border-left: 4px solid #9c27b0;">
                <h5 style="margin-bottom: 10px; color: #7b1fa2;">📅 Events & Activities</h5>
                <p style="font-size: 14px; color: #555; margin: 0;">
                    Stay informed about school events, competitions, holidays, and extracurricular activities.
                </p>
            </div>
            
            <div style="padding: 15px; background: #e8f5e8; border-radius: 8px; border-left: 4px solid #4caf50;">
                <h5 style="margin-bottom: 10px; color: #388e3c;">📢 Class Notifications</h5>
                <p style="font-size: 14px; color: #555; margin: 0;">
                    Class-specific announcements including schedule changes, assignments, and teacher messages.
                </p>
            </div>
        </div>
        
        <div style="margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 8px; border-left: 4px solid #ffc107;">
            <h5 style="margin-bottom: 10px; color: #856404;">💡 Tips for Students</h5>
            <ul style="font-size: 14px; color: #555; margin: 0; padding-left: 20px;">
                <li>Read announcements daily to stay updated</li>
                <li>Mark important dates in your calendar</li>
                <li>Contact teachers if you have questions about announcements</li>
                <li>Check your class section for specific information</li>
                <li>Share relevant announcements with parents/guardians</li>
            </ul>
        </div>
    </div>
</div>

<!-- Quick Stats -->
<div class="card" style="margin-top: 30px;">
    <div class="card-header">
        <h3 class="card-title">Announcement Statistics</h3>
    </div>
    <div class="card-body">
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-icon">📊</div>
                <div class="stat-value"><?php echo $total_announcements; ?></div>
                <div class="stat-label">Total Announcements</div>
            </div>
            
            <?php
            // Get unread count
            $unread_sql = "SELECT COUNT(*) as count 
                           FROM announcements a 
                           LEFT JOIN announcement_reads ar ON a.id = ar.announcement_id AND ar.user_id = ?
                           $where_clause AND ar.read_at IS NULL";
            $unread_result = getRow($conn, $unread_sql, "i" . $params[0], array_merge([$_SESSION['user_id']], $params[1]));
            $unread_count = $unread_result['count'];
            ?>
            
            <div class="stat-card warning">
                <div class="stat-icon">🔔</div>
                <div class="stat-value"><?php echo $unread_count; ?></div>
                <div class="stat-label">Unread</div>
            </div>
            
            <?php
            // Get this week's announcements
            $week_start = date('Y-m-d', strtotime('monday this week'));
            $week_sql = "SELECT COUNT(*) as count 
                         FROM announcements a 
                         $where_clause AND a.created_at >= ?";
            $week_result = getRow($conn, $week_sql, $params[0] . "s", array_merge($params[1], [$week_start]));
            $week_count = $week_result['count'];
            ?>
            
            <div class="stat-card success">
                <div class="stat-icon">📅</div>
                <div class="stat-value"><?php echo $week_count; ?></div>
                <div class="stat-label">This Week</div>
            </div>
            
            <?php
            // Get general vs class-specific
            $general_sql = "SELECT COUNT(*) as count 
                            FROM announcements a 
                            WHERE a.status = 'active' 
                            AND (a.target_role = 'all' OR a.target_role = 'student') 
                            AND a.target_class_id IS NULL";
            $general_result = getRow($conn, $general_sql, "", []);
            $general_count = $general_result['count'];
            ?>
            
            <div class="stat-card danger">
                <div class="stat-icon">🌐</div>
                <div class="stat-value"><?php echo $general_count; ?></div>
                <div class="stat-label">General Announcements</div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
