<?php
$page_title = 'Announcement Management';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Handle form submissions BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $title = cleanInput($_POST['title'] ?? '');
        $message = cleanInput($_POST['message'] ?? '');
        $target_role = cleanInput($_POST['target_role'] ?? '');
        $target_class_id = cleanInput($_POST['target_class_id'] ?? '');
        
        if (empty($title) || empty($message) || empty($target_role)) {
            $_SESSION['error'] = 'Please fill all required fields';
        } else {
            $sql = "INSERT INTO announcements (title, message, target_role, target_class_id, created_by) VALUES (?, ?, ?, ?, ?)";
            $announcement_id = insertData($conn, $sql, "sssii", [
                $title, $message, $target_role, $target_class_id ?: null, $_SESSION['user_id']
            ]);
            
            if ($announcement_id) {
                $_SESSION['success'] = 'Announcement created successfully';
                header('Location: announcements.php');
                exit();
            } else {
                $_SESSION['error'] = 'Failed to create announcement';
            }
        }
        header('Location: announcements.php');
        exit();
    } elseif ($action === 'edit') {
        $announcement_id = cleanInput($_POST['announcement_id'] ?? '');
        $title = cleanInput($_POST['title'] ?? '');
        $message = cleanInput($_POST['message'] ?? '');
        $target_role = cleanInput($_POST['target_role'] ?? '');
        $target_class_id = cleanInput($_POST['target_class_id'] ?? '');
        $status = cleanInput($_POST['status'] ?? 'active');
        
        if (empty($title) || empty($message) || empty($target_role)) {
            $_SESSION['error'] = 'Please fill all required fields';
        } else {
            $sql = "UPDATE announcements SET title = ?, message = ?, target_role = ?, target_class_id = ?, status = ? WHERE id = ?";
            $result = updateData($conn, $sql, "sssisi", [
                $title, $message, $target_role, $target_class_id ?: null, $status, $announcement_id
            ]);
            
            if ($result) {
                $_SESSION['success'] = 'Announcement updated successfully';
                header('Location: announcements.php');
                exit();
            } else {
                $_SESSION['error'] = 'Failed to update announcement';
            }
        }
        header('Location: announcements.php');
        exit();
    } elseif ($action === 'delete') {
        $announcement_id = cleanInput($_POST['announcement_id'] ?? '');
        
        if ($announcement_id) {
            // Delete announcement reads first
            deleteData($conn, "DELETE FROM announcement_reads WHERE announcement_id = ?", "i", [$announcement_id]);
            
            // Delete announcement
            deleteData($conn, "DELETE FROM announcements WHERE id = ?", "i", [$announcement_id]);
            
            $_SESSION['success'] = 'Announcement deleted successfully';
        }
        
        header('Location: announcements.php');
        exit();
    } elseif ($action === 'toggle_status') {
        $announcement_id = cleanInput($_POST['announcement_id'] ?? '');
        $current_status = cleanInput($_POST['current_status'] ?? '');
        $new_status = $current_status === 'active' ? 'inactive' : 'active';
        
        if ($announcement_id) {
            $sql = "UPDATE announcements SET status = ? WHERE id = ?";
            $result = updateData($conn, $sql, "si", [$new_status, $announcement_id]);
            
            if ($result) {
                $_SESSION['success'] = 'Announcement status updated successfully';
            } else {
                $_SESSION['error'] = 'Failed to update announcement status';
            }
        }
        
        header('Location: announcements.php');
        exit();
    }
}

// Now include header after all redirects are handled
require_once '../includes/header.php';

// Handle GET actions
$action = $_GET['action'] ?? '';
$announcement_id = $_GET['id'] ?? '';

if ($action === 'edit' && $announcement_id) {
    // Get announcement data for editing
    $announcement_sql = "SELECT a.*, u.username as created_by_username FROM announcements a 
                       JOIN users u ON a.created_by = u.id 
                       WHERE a.id = ?";
    $announcement = getRow($conn, $announcement_sql, "i", [$announcement_id]);
    
    if (!$announcement) {
        $_SESSION['error'] = 'Announcement not found';
        header('Location: announcements.php');
        exit();
    }
    
    // Show edit form
    $classes = getRows($conn, "SELECT * FROM classes ORDER BY name, section");
    ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Edit Announcement</h3>
            <a href="announcements.php" class="btn btn-secondary">Cancel</a>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                
                <div class="form-group">
                    <label for="title">Title *</label>
                    <input type="text" id="title" name="title" required 
                           value="<?php echo htmlspecialchars($announcement['title']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="message">Message *</label>
                    <textarea id="message" name="message" rows="6" required><?php echo htmlspecialchars($announcement['message']); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="target_role">Target Audience *</label>
                        <select id="target_role" name="target_role" required>
                            <option value="all" <?php echo $announcement['target_role'] === 'all' ? 'selected' : ''; ?>>All Users</option>
                            <option value="admin" <?php echo $announcement['target_role'] === 'admin' ? 'selected' : ''; ?>>Admin Only</option>
                            <option value="teacher" <?php echo $announcement['target_role'] === 'teacher' ? 'selected' : ''; ?>>Teachers Only</option>
                            <option value="student" <?php echo $announcement['target_role'] === 'student' ? 'selected' : ''; ?>>Students Only</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="target_class_id">Target Class (Optional)</label>
                        <select id="target_class_id" name="target_class_id">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" 
                                        <?php echo $announcement['target_class_id'] == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="active" <?php echo $announcement['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $announcement['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Announcement</button>
                    <a href="announcements.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php
    require_once '../includes/footer.php';
    exit();
}

if ($action === 'add') {
    // Show add form
    $classes = getRows($conn, "SELECT * FROM classes ORDER BY name, section");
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
                    <input type="text" id="title" name="title" required>
                </div>
                
                <div class="form-group">
                    <label for="message">Message *</label>
                    <textarea id="message" name="message" rows="6" required placeholder="Enter your announcement message..."></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="target_role">Target Audience *</label>
                        <select id="target_role" name="target_role" required>
                            <option value="all">All Users</option>
                            <option value="admin">Admin Only</option>
                            <option value="teacher">Teachers Only</option>
                            <option value="student">Students Only</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="target_class_id">Target Class (Optional)</label>
                        <select id="target_class_id" name="target_class_id">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>">
                                    <?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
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

// Get total count
$total_sql = "SELECT COUNT(*) as count FROM announcements a JOIN users u ON a.created_by = u.id";
$total_result = getRow($conn, $total_sql);
$total_announcements = $total_result['count'];

// Get announcements with pagination
$announcements_sql = "SELECT a.*, u.username as created_by_username, c.name as class_name, c.section 
                    FROM announcements a 
                    JOIN users u ON a.created_by = u.id 
                    LEFT JOIN classes c ON a.target_class_id = c.id 
                    ORDER BY a.created_at DESC 
                    LIMIT ? OFFSET ?";
$announcements = getRows($conn, $announcements_sql, "ii", [$per_page, $offset]);

$pagination = getPagination($total_announcements, $per_page, $page);
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Announcements Management</h3>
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
                        <th>Status</th>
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
                                <td><?php echo htmlspecialchars($announcement['created_by_username']); ?></td>
                                <td><?php echo formatDate($announcement['created_at']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $announcement['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($announcement['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                        <a href="announcements.php?action=edit&id=<?php echo $announcement['id']; ?>" 
                                           class="btn btn-sm btn-outline">Edit</a>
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
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 30px; color: #7f8c8d;">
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

<?php require_once '../includes/footer.php'; ?>
