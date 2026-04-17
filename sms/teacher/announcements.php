<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in
requireLogin();

// Get user data
$user = getUserData($conn, $_SESSION['user_id']);
$role = getUserRole();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $title = cleanInput($_POST['title'] ?? '');
        $message = cleanInput($_POST['message'] ?? '');
        $target_class_id = cleanInput($_POST['target_class_id'] ?? '');
        
        if (empty($title) || empty($message)) {
            showError('Please fill all required fields');
        } else {
            // Teachers can only send to students or specific classes
            $target_role = 'student';
            
            $sql = "INSERT INTO announcements (title, message, target_role, target_class_id, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?)";
            $announcement_id = insertData($conn, $sql, "sssiii", [
                $title, $message, $target_role, $target_class_id ?: null, $_SESSION['user_id'], time()
            ]);
            
            if ($announcement_id) {
                showSuccess('Announcement created successfully');
                header('Location: announcements.php');
                exit();
            } else {
                showError('Failed to create announcement');
            }
        }
    } elseif ($action === 'delete') {
        $announcement_id = cleanInput($_POST['announcement_id'] ?? '');
        
        if ($announcement_id) {
            // Check if announcement was created by this teacher
            $check_sql = "SELECT created_by FROM announcements WHERE id = ?";
            $announcement = getRow($conn, $check_sql, "i", [$announcement_id]);
            
            if ($announcement && $announcement['created_by'] == $_SESSION['user_id']) {
                // Delete announcement reads first
                deleteData($conn, "DELETE FROM announcement_reads WHERE announcement_id = ?", "i", [$announcement_id]);
                
                // Delete announcement
                deleteData($conn, "DELETE FROM announcements WHERE id = ?", "i", [$announcement_id]);
                
                showSuccess('Announcement deleted successfully');
            } else {
                showError('You can only delete announcements you created');
            }
        }
        
        header('Location: announcements.php');
        exit();
    } elseif ($action === 'toggle_status') {
        $announcement_id = cleanInput($_POST['announcement_id'] ?? '');
        $current_status = cleanInput($_POST['current_status'] ?? '');
        $new_status = $current_status === 'active' ? 'inactive' : 'active';
        
        if ($announcement_id) {
            // Check if announcement was created by this teacher
            $check_sql = "SELECT created_by FROM announcements WHERE id = ?";
            $announcement = getRow($conn, $check_sql, "i", [$announcement_id]);
            
            if ($announcement && $announcement['created_by'] == $_SESSION['user_id']) {
                $sql = "UPDATE announcements SET status = ? WHERE id = ?";
                $result = updateData($conn, $sql, "si", [$new_status, $announcement_id]);
                
                if ($result) {
                    showSuccess('Announcement status updated successfully');
                } else {
                    showError('Failed to update announcement status');
                }
            } else {
                showError('You can only modify announcements you created');
            }
        }
        
        header('Location: announcements.php');
        exit();
    }
}

$page_title = 'Announcements';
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
$classes = getTeacherClasses($conn, $teacher['id']);

// Handle GET actions
$action = $_GET['action'] ?? '';

if ($action === 'add') {
    // Show add form
    ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Create New Announcement</h3>
            <a href="announcements.php" class="btn btn-secondary">Cancel</a>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label for="title">Title *</label>
                    <input type="text" id="title" name="title" required placeholder="Enter announcement title">
                </div>
                
                <div class="form-group">
                    <label for="message">Message *</label>
                    <textarea id="message" name="message" rows="6" required placeholder="Enter your announcement message..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="target_class_id">Target Class (Optional)</label>
                    <select id="target_class_id" name="target_class_id">
                        <option value="">All Students</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>">
                                <?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p style="font-size: 12px; color: #7f8c8d; margin-top: 5px;">
                        Leave empty to send to all students. Select a specific class to target only that class.
                    </p>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Create Announcement</button>
                    <a href="announcements.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php
    require_once '../includes/footer.php';
    exit();
}

// Show announcements list
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total count for announcements visible to this teacher
$total_sql = "SELECT COUNT(*) as count FROM announcements a 
              WHERE (a.target_role = 'all' OR a.target_role = 'teacher' OR a.target_role = 'student') 
              AND a.status = 'active'";
$total_result = getRow($conn, $total_sql);
$total_announcements = $total_result['count'];

// Get announcements with pagination
$announcements_sql = "SELECT a.*, u.username as created_by_username, c.name as class_name, c.section,
                      CASE WHEN a.created_by = ? THEN 1 ELSE 0 END as is_mine
                      FROM announcements a 
                      JOIN users u ON a.created_by = u.id 
                      LEFT JOIN classes c ON a.target_class_id = c.id 
                      WHERE (a.target_role = 'all' OR a.target_role = 'teacher' OR a.target_role = 'student') 
                      AND a.status = 'active'
                      ORDER BY a.created_at DESC 
                      LIMIT ? OFFSET ?";
$announcements = getRows($conn, $announcements_sql, "iii", [$_SESSION['user_id'], $per_page, $offset]);

$pagination = getPagination($total_announcements, $per_page, $page);
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Announcements</h3>
        <a href="announcements.php?action=add" class="btn btn-primary">Create Announcement</a>
    </div>
    <div class="card-body">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Target</th>
                        <th>Class</th>
                        <th>Created By</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($announcements)): ?>
                        <?php foreach ($announcements as $announcement): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($announcement['title']); ?></strong>
                                    <div style="font-size: 12px; color: #7f8c8d; margin-top: 5px;">
                                        <?php 
                                        $message = $announcement['message'];
                                        if (strlen($message) > 100) {
                                            echo htmlspecialchars(substr($message, 0, 100)) . '...';
                                        } else {
                                            echo htmlspecialchars($message);
                                        }
                                        ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $announcement['target_role'] === 'all' ? 'info' : ($announcement['target_role'] === 'student' ? 'success' : 'warning'); ?>">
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
                                <td>
                                    <?php echo htmlspecialchars($announcement['created_by_username']); ?>
                                    <?php if ($announcement['is_mine']): ?>
                                        <span class="badge badge-info" style="margin-left: 5px;">Mine</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatDate($announcement['created_at']); ?></td>
                                <td>
                                    <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                        <?php if ($announcement['is_mine']): ?>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Are you sure you want to delete this announcement?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Read Only</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px; color: #7f8c8d;">
                                No announcements found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($pagination['total_pages'] > 1): ?>
            <div style="margin-top: 20px;">
                <?php echo generatePaginationHTML($pagination, 'announcements.php'); ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- My Announcements Section -->
<div class="card" style="margin-top: 30px;">
    <div class="card-header">
        <h3 class="card-title">My Announcements</h3>
        <a href="announcements.php?action=add" class="btn btn-sm btn-primary">Create New</a>
    </div>
    <div class="card-body">
        <?php
        // Get announcements created by this teacher
        $my_announcements_sql = "SELECT a.*, c.name as class_name, c.section
                                 FROM announcements a 
                                 LEFT JOIN classes c ON a.target_class_id = c.id 
                                 WHERE a.created_by = ? 
                                 ORDER BY a.created_at DESC 
                                 LIMIT 5";
        $my_announcements = getRows($conn, $my_announcements_sql, "i", [$_SESSION['user_id']]);
        ?>
        
        <?php if (!empty($my_announcements)): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Target</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($my_announcements as $announcement): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($announcement['title']); ?></strong>
                                    <div style="font-size: 12px; color: #7f8c8d; margin-top: 5px;">
                                        <?php 
                                        $message = $announcement['message'];
                                        if (strlen($message) > 80) {
                                            echo htmlspecialchars(substr($message, 0, 80)) . '...';
                                        } else {
                                            echo htmlspecialchars($message);
                                        }
                                        ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($announcement['class_name']): ?>
                                        <?php echo htmlspecialchars($announcement['class_name'] . ' - ' . $announcement['section']); ?>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">All Students</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $announcement['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($announcement['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($announcement['created_at']); ?></td>
                                <td>
                                    <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to delete this announcement?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; padding: 30px;">
                You haven't created any announcements yet.
            </p>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
