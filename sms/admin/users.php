<?php
$page_title = 'User Management';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Handle form submissions BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'reset_password') {
        $user_id = cleanInput($_POST['user_id'] ?? '');
        $new_password = $_POST['new_password'] ?? '';
        
        if (empty($user_id) || empty($new_password)) {
            $_SESSION['error'] = 'Please provide a user ID and new password';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET password = ? WHERE id = ?";
            $result = updateData($conn, $sql, "si", [$hashed_password, $user_id]);
            
            if ($result) {
                $_SESSION['success'] = 'Password reset successfully';
            } else {
                $_SESSION['error'] = 'Failed to reset password';
            }
        }
        
        header('Location: users.php');
        exit();
    } elseif ($action === 'toggle_status') {
        $user_id = cleanInput($_POST['user_id'] ?? '');
        $current_status = cleanInput($_POST['current_status'] ?? '');
        $new_status = $current_status === 'active' ? 'inactive' : 'active';
        
        if ($user_id) {
            // Prevent deactivating own account
            if ($user_id == $_SESSION['user_id']) {
                $_SESSION['error'] = 'You cannot deactivate your own account';
            } else {
                $sql = "UPDATE users SET status = ? WHERE id = ?";
                $result = updateData($conn, $sql, "si", [$new_status, $user_id]);
                
                if ($result) {
                    $_SESSION['success'] = 'User status updated successfully';
                } else {
                    $_SESSION['error'] = 'Failed to update user status';
                }
            }
        }
        
        header('Location: users.php');
        exit();
    }
}

// Now include header after all redirects are handled
require_once '../includes/header.php';

// Show users list
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total count
$total_sql = "SELECT COUNT(*) as count FROM users";
$total_result = getRow($conn, $total_sql);
$total_users = $total_result['count'];

// Get users with pagination
$users_sql = "SELECT u.id, u.username, u.email, u.role, u.status, u.created_at, u.username as full_name
                 FROM users u 
                 ORDER BY u.created_at DESC 
                 LIMIT ? OFFSET ?";
$users = getRows($conn, $users_sql, "ii", [$per_page, $offset]);

$pagination = getPagination($total_users, $per_page, $page);
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">User Management</h3>
    </div>
    <div class="card-body">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'teacher' ? 'warning' : 'success'); ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($user['created_at']); ?></td>
                                <td>
                                    <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                        <!-- Password Reset Modal Trigger -->
                                        <button type="button" class="btn btn-sm btn-outline" 
                                                onclick="document.getElementById('resetModal-<?php echo $user['id']; ?>').style.display='block'">
                                            Reset Password
                                        </button>
                                        
                                        <!-- Status Toggle -->
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Are you sure you want to change this user\\'s status?');">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo $user['status']; ?>">
                                                <button type="submit" class="btn btn-sm btn-<?php echo $user['status'] === 'active' ? 'danger' : 'success'; ?>">
                                                    <?php echo $user['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px; color: #7f8c8d;">
                                No users found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($pagination['total_pages'] > 1): ?>
            <div style="margin-top: 20px;">
                <?php echo generatePaginationHTML($pagination, 'users.php'); ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Password Reset Modal -->
<?php foreach ($users as $user): ?>
    <div id="resetModal-<?php echo $user['id']; ?>" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Reset Password for <?php echo htmlspecialchars($user['full_name']); ?></h3>
                <button type="button" class="modal-close" onclick="document.getElementById('resetModal-<?php echo $user['id']; ?>').style.display='none'">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                    
                    <div class="form-group">
                        <label for="new_password-<?php echo $user['id']; ?>">New Password *</label>
                        <input type="password" id="new_password-<?php echo $user['id']; ?>" name="new_password" required>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Reset Password</button>
                        <button type="button" class="btn btn-secondary" onclick="document.getElementById('resetModal-<?php echo $user['id']; ?>').style.display='none'">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once '../includes/footer.php'; ?>
