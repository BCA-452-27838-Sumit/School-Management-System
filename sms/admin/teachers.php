<?php
$page_title = 'Teacher Management';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/validation.php';

// Handle form submissions BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        // Sanitize all input data
        $form_data = [
            'first_name' => sanitizeInput($_POST['first_name'] ?? ''),
            'last_name' => sanitizeInput($_POST['last_name'] ?? ''),
            'phone' => sanitizeInput($_POST['phone'] ?? ''),
            'address' => sanitizeInput($_POST['address'] ?? ''),
            'qualification' => sanitizeInput($_POST['qualification'] ?? ''),
            'experience' => sanitizeInput($_POST['experience'] ?? ''),
            'username' => sanitizeInput($_POST['username'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'email' => sanitizeInput($_POST['email'] ?? ''),
            'action' => 'add'
        ];
        
        // Validate form data
        $validation_errors = validateTeacherForm($form_data);
        
        if (!empty($validation_errors)) {
            $_SESSION['error'] = getValidationErrorMessage($validation_errors);
            $_SESSION['form_data'] = $form_data;
            $_SESSION['field_errors'] = $validation_errors;
        } else {
            // Extract validated data
            extract($form_data);
            // Check if username already exists
            $check_sql = "SELECT id FROM users WHERE username = ?";
            $existing = getRow($conn, $check_sql, "s", [$username]);
            
            if ($existing) {
                $_SESSION['error'] = 'Username already exists';
            } else {
                // Create user account
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $user_sql = "INSERT INTO users (username, password, role, email) VALUES (?, ?, 'teacher', ?)";
                $user_id = insertData($conn, $user_sql, "sss", [$username, $hashed_password, $email]);
                
                if ($user_id) {
                    // Handle profile photo upload
                    $profile_photo = '';
                    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
                        if (isValidImage($_FILES['profile_photo']) && isValidFileSize($_FILES['profile_photo'])) {
                            $profile_photo = generateUniqueFilename($_FILES['profile_photo']['name']);
                            $upload_path = '../uploads/students/' . $profile_photo;
                            move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path);
                        }
                    }
                    
                    // Create teacher record
                    $teacher_sql = "INSERT INTO teachers (user_id, first_name, last_name, phone, address, qualification, experience, profile_photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $teacher_id = insertData($conn, $teacher_sql, "isssssss", [
                        $user_id, $first_name, $last_name, $phone, $address, $qualification, $experience, $profile_photo
                    ]);
                    
                    if ($teacher_id) {
                        $_SESSION['success'] = 'Teacher added successfully';
                        header('Location: teachers.php');
                        exit();
                    } else {
                        $_SESSION['error'] = 'Failed to add teacher';
                    }
                } else {
                    $_SESSION['error'] = 'Failed to create user account';
                }
            }
        }
        header('Location: teachers.php');
        exit();
    } elseif ($action === 'edit') {
        // Sanitize all input data
        $form_data = [
            'teacher_id' => sanitizeInput($_POST['teacher_id'] ?? ''),
            'first_name' => sanitizeInput($_POST['first_name'] ?? ''),
            'last_name' => sanitizeInput($_POST['last_name'] ?? ''),
            'phone' => sanitizeInput($_POST['phone'] ?? ''),
            'address' => sanitizeInput($_POST['address'] ?? ''),
            'qualification' => sanitizeInput($_POST['qualification'] ?? ''),
            'experience' => sanitizeInput($_POST['experience'] ?? ''),
            'email' => sanitizeInput($_POST['email'] ?? ''),
            'action' => 'edit'
        ];
        
        // Validate form data (password not required for edit)
        $validation_errors = validateTeacherForm($form_data);
        
        if (!empty($validation_errors)) {
            $_SESSION['error'] = getValidationErrorMessage($validation_errors);
            $_SESSION['form_data'] = $form_data;
            $_SESSION['field_errors'] = $validation_errors;
        } else {
            // Extract validated data
            extract($form_data);
            // Update teacher record
            $teacher_sql = "UPDATE teachers SET first_name = ?, last_name = ?, phone = ?, address = ?, qualification = ?, experience = ? WHERE id = ?";
            $result = updateData($conn, $teacher_sql, "ssssssi", [
                $first_name, $last_name, $phone, $address, $qualification, $experience, $teacher_id
            ]);
            
            // Update user email
            if ($email) {
                $get_user_sql = "SELECT user_id FROM teachers WHERE id = ?";
                $teacher = getRow($conn, $get_user_sql, "i", [$teacher_id]);
                if ($teacher) {
                    $user_sql = "UPDATE users SET email = ? WHERE id = ?";
                    updateData($conn, $user_sql, "si", [$email, $teacher['user_id']]);
                }
            }
            
            // Handle profile photo update
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
                if (isValidImage($_FILES['profile_photo']) && isValidFileSize($_FILES['profile_photo'])) {
                    // Get old photo
                    $old_photo_sql = "SELECT profile_photo FROM teachers WHERE id = ?";
                    $old_teacher = getRow($conn, $old_photo_sql, "i", [$teacher_id]);
                    
                    // Delete old photo if exists
                    if ($old_teacher && $old_teacher['profile_photo']) {
                        $old_path = '../uploads/students/' . $old_teacher['profile_photo'];
                        if (file_exists($old_path)) {
                            unlink($old_path);
                        }
                    }
                    
                    // Upload new photo
                    $profile_photo = generateUniqueFilename($_FILES['profile_photo']['name']);
                    $upload_path = '../uploads/students/' . $profile_photo;
                    move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path);
                    
                    // Update database
                    $photo_sql = "UPDATE teachers SET profile_photo = ? WHERE id = ?";
                    updateData($conn, $photo_sql, "si", [$profile_photo, $teacher_id]);
                }
            }
            
            $_SESSION['success'] = 'Teacher updated successfully';
        }
        header('Location: teachers.php');
        exit();
    } elseif ($action === 'delete') {
        $teacher_id = cleanInput($_POST['teacher_id'] ?? '');
        
        if ($teacher_id) {
            // Get teacher info including user_id and profile photo
            $teacher_sql = "SELECT user_id, profile_photo FROM teachers WHERE id = ?";
            $teacher = getRow($conn, $teacher_sql, "i", [$teacher_id]);
            
            if ($teacher) {
                // Delete profile photo if exists
                if ($teacher['profile_photo']) {
                    $photo_path = '../uploads/students/' . $teacher['profile_photo'];
                    if (file_exists($photo_path)) {
                        unlink($photo_path);
                    }
                }
                
                // Delete teacher record
                deleteData($conn, "DELETE FROM teachers WHERE id = ?", "i", [$teacher_id]);
                
                // Delete user account
                deleteData($conn, "DELETE FROM users WHERE id = ?", "i", [$teacher['user_id']]);
                
                $_SESSION['success'] = 'Teacher deleted successfully';
            }
        }
        
        header('Location: teachers.php');
        exit();
    }
}

// Now include header after all redirects are handled
require_once '../includes/header.php';

// Display success/error messages
if (isset($_SESSION['success'])) {
    echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success']) . '</div>';
    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    echo '<div class="alert alert-danger">' . htmlspecialchars($_SESSION['error']) . '</div>';
    unset($_SESSION['error']);
}

// Handle GET actions
$action = $_GET['action'] ?? '';
$teacher_id = $_GET['id'] ?? '';

if ($action === 'edit' && $teacher_id) {
    // Get teacher data for editing
    $teacher_sql = "SELECT t.*, u.username, u.email FROM teachers t 
                    JOIN users u ON t.user_id = u.id 
                    WHERE t.id = ?";
    $teacher = getRow($conn, $teacher_sql, "i", [$teacher_id]);
    
    if (!$teacher) {
        $_SESSION['error'] = 'Teacher not found';
        header('Location: teachers.php');
        exit();
    }
    
    // Get teachers for dropdown
    $teachers = getRows($conn, "SELECT t.id, t.first_name, t.last_name FROM teachers t 
                                JOIN users u ON t.user_id = u.id 
                                ORDER BY t.first_name, t.last_name");
    
    // Show edit form
    ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Edit Teacher</h3>
            <a href="teachers.php" class="btn btn-secondary">Cancel</a>
        </div>
        <div class="card-body">
            <form id="editTeacherForm" method="POST" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="teacher_id" value="<?php echo $teacher['id']; ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" required 
                               pattern="[a-zA-Z\s]+"
                               maxlength="50"
                               title="First name can only contain letters and spaces (e.g., Rahul)"
                               value="<?php echo htmlspecialchars($teacher['first_name']); ?>">
                        <?php if (isset($_SESSION['field_errors']['first_name'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['first_name']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" required 
                               pattern="[a-zA-Z\s]+"
                               maxlength="50"
                               title="Last name can only contain letters and spaces (e.g., Kumar)"
                               value="<?php echo htmlspecialchars($teacher['last_name']); ?>">
                        <?php if (isset($_SESSION['field_errors']['last_name'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['last_name']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="tel" id="phone" name="phone" 
                           pattern="[0-9]{10}"
                           maxlength="10"
                           title="Phone number must contain exactly 10 digits starting with 6,7,8, or 9"
                           placeholder="e.g., 9876543210"
                           value="<?php echo htmlspecialchars($teacher['phone']); ?>">
                    <?php if (isset($_SESSION['field_errors']['phone'])): ?>
                        <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                            <?php echo htmlspecialchars($_SESSION['field_errors']['phone']); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" 
                           maxlength="100"
                           pattern="[a-zA-Z0-9._\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}"
                           title="Please enter a valid email address without special characters like #%"
                           placeholder="e.g., teacher@example.com"
                           value="<?php echo htmlspecialchars($teacher['email']); ?>">
                    <?php if (isset($_SESSION['field_errors']['email'])): ?>
                        <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                            <?php echo htmlspecialchars($_SESSION['field_errors']['email']); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="3"
                              maxlength="200"
                              title="Address must be at least 5 characters long"><?php echo htmlspecialchars($teacher['address']); ?></textarea>
                    <?php if (isset($_SESSION['field_errors']['address'])): ?>
                        <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                            <?php echo htmlspecialchars($_SESSION['field_errors']['address']); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="qualification">Qualification</label>
                        <input type="text" id="qualification" name="qualification" 
                               pattern="[a-zA-Z0-9\s\.\,\-]+"
                               maxlength="100"
                               title="Qualification can only contain letters, numbers, spaces, dots, commas, and hyphens"
                               placeholder="e.g., M.Sc., B.Ed"
                               value="<?php echo htmlspecialchars($teacher['qualification']); ?>">
                        <?php if (isset($_SESSION['field_errors']['qualification'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['qualification']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="experience">Experience</label>
                        <input type="text" id="experience" name="experience" 
                               pattern="[a-zA-Z0-9\s\+\-]+"
                               maxlength="50"
                               title="Experience can only contain letters, numbers, spaces, plus, and hyphens"
                               placeholder="e.g., 5 years, 10+ years"
                               value="<?php echo htmlspecialchars($teacher['experience']); ?>">
                        <?php if (isset($_SESSION['field_errors']['experience'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['experience']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="profile_photo">Profile Photo</label>
                    <input type="file" id="profile_photo" name="profile_photo" accept="image/*">
                    <?php if ($teacher['profile_photo']): ?>
                        <div style="margin-top: 10px;">
                            <img src="../uploads/students/<?php echo htmlspecialchars($teacher['profile_photo']); ?>" 
                                 alt="Current Profile" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover;">
                            <p style="font-size: 12px; color: #7f8c8d;">Current photo</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Teacher</button>
                    <a href="teachers.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/validation.js"></script>
    <script>
        // Initialize validation for this form
        document.addEventListener('DOMContentLoaded', function() {
            ValidationHelper.setupFormValidation('editTeacherForm');
        });
    </script>
    
    <?php
    require_once '../includes/footer.php';
    exit();
}

if ($action === 'add') {
    // Show add form
    ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Add New Teacher</h3>
            <a href="teachers.php" class="btn btn-secondary">Cancel</a>
        </div>
        <div class="card-body">
            <form id="addTeacherForm" method="POST" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="action" value="add">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" required 
                               pattern="[a-zA-Z\s]+"
                               maxlength="50"
                               title="First name can only contain letters and spaces (e.g., Rahul)"
                               value="<?php echo htmlspecialchars($form_data['first_name'] ?? ''); ?>">
                        <?php if (isset($_SESSION['field_errors']['first_name'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['first_name']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" required 
                               pattern="[a-zA-Z\s]+"
                               maxlength="50"
                               title="Last name can only contain letters and spaces (e.g., Kumar)"
                               value="<?php echo htmlspecialchars($form_data['last_name'] ?? ''); ?>">
                        <?php if (isset($_SESSION['field_errors']['last_name'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['last_name']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" id="username" name="username" required 
                               pattern="[a-zA-Z0-9_\-]+"
                               minlength="3"
                               maxlength="20"
                               title="Username can only contain letters, numbers, underscores, and hyphens"
                               value="<?php echo htmlspecialchars($form_data['username'] ?? ''); ?>">
                        <?php if (isset($_SESSION['field_errors']['username'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['username']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" required 
                               minlength="6"
                               maxlength="50"
                               title="Password must be at least 6 characters long">
                        <?php if (isset($_SESSION['field_errors']['password'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['password']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" 
                               pattern="[0-9]{10}"
                               maxlength="10"
                               title="Phone number must contain exactly 10 digits starting with 6,7,8, or 9"
                               placeholder="e.g., 9876543210"
                               value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>">
                        <?php if (isset($_SESSION['field_errors']['phone'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['phone']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" 
                               maxlength="100"
                               pattern="[a-zA-Z0-9._\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}"
                               title="Please enter a valid email address without special characters like #%"
                               placeholder="e.g., teacher@example.com"
                               value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>">
                        <?php if (isset($_SESSION['field_errors']['email'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['email']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="3"
                              maxlength="200"
                              title="Address must be at least 5 characters long"><?php echo htmlspecialchars($form_data['address'] ?? ''); ?></textarea>
                        <?php if (isset($_SESSION['field_errors']['address'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['address']); ?>
                            </div>
                        <?php endif; ?>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="qualification">Qualification</label>
                        <input type="text" id="qualification" name="qualification" 
                               pattern="[a-zA-Z0-9\s\.\,\-]+"
                               maxlength="100"
                               title="Qualification can only contain letters, numbers, spaces, dots, commas, and hyphens"
                               placeholder="e.g., M.Sc., B.Ed"
                               value="<?php echo htmlspecialchars($form_data['qualification'] ?? ''); ?>">
                        <?php if (isset($_SESSION['field_errors']['qualification'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['qualification']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="experience">Experience</label>
                        <input type="text" id="experience" name="experience" 
                               pattern="[a-zA-Z0-9\s\+\-]+"
                               maxlength="50"
                               title="Experience can only contain letters, numbers, spaces, plus, and hyphens"
                               placeholder="e.g., 5 years, 10+ years"
                               value="<?php echo htmlspecialchars($form_data['experience'] ?? ''); ?>">
                        <?php if (isset($_SESSION['field_errors']['experience'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['experience']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="profile_photo">Profile Photo</label>
                    <input type="file" id="profile_photo" name="profile_photo" accept="image/*">
                    <p style="font-size: 12px; color: #7f8c8d; margin-top: 5px;">
                        Allowed formats: JPG, PNG. Maximum size: 2MB
                    </p>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Add Teacher</button>
                    <a href="teachers.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/validation.js"></script>
    <script>
        // Initialize validation for this form
        document.addEventListener('DOMContentLoaded', function() {
            ValidationHelper.setupFormValidation('addTeacherForm');
        });
    </script>
    
    <?php
    require_once '../includes/footer.php';
    exit();
}

// Show teachers list
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total count
$total_sql = "SELECT COUNT(*) as count FROM teachers t JOIN users u ON t.user_id = u.id";
$total_result = getRow($conn, $total_sql);
$total_teachers = $total_result['count'];

// Get teachers with pagination
$teachers_sql = "SELECT t.*, u.username, u.email FROM teachers t 
                 JOIN users u ON t.user_id = u.id 
                 ORDER BY t.created_at DESC 
                 LIMIT ? OFFSET ?";
$teachers = getRows($conn, $teachers_sql, "ii", [$per_page, $offset]);

$pagination = getPagination($total_teachers, $per_page, $page);
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Teachers Management</h3>
        <a href="teachers.php?action=add" class="btn btn-primary">Add Teacher</a>
    </div>
    <div class="card-body">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Phone</th>
                        <th>Qualification</th>
                        <th>Experience</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($teachers)): ?>
                        <?php foreach ($teachers as $teacher): ?>
                            <tr>
                                <td>
                                    <?php if ($teacher['profile_photo'] && file_exists('../uploads/students/' . $teacher['profile_photo'])): ?>
                                        <img src="../uploads/students/<?php echo htmlspecialchars($teacher['profile_photo']); ?>" 
                                             alt="Profile" class="profile-photo">
                                    <?php else: ?>
                                        <div class="profile-photo"><?php echo strtoupper(substr($teacher['first_name'], 0, 1) . substr($teacher['last_name'], 0, 1)); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($teacher['username']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['phone']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['qualification']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['experience']); ?></td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <a href="teachers.php?action=edit&id=<?php echo $teacher['id']; ?>" 
                                           class="btn btn-sm btn-outline">Edit</a>
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to delete this teacher?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="teacher_id" value="<?php echo $teacher['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px; color: #7f8c8d;">
                                No teachers found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($pagination['total_pages'] > 1): ?>
            <div style="margin-top: 20px;">
                <?php echo generatePaginationHTML($pagination, 'teachers.php'); ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
