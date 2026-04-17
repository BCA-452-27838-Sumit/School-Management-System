<?php
$page_title = 'Class Management';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/validation.php';

// Handle form submissions BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = sanitizeInput($_POST['name'] ?? '');
        $section = sanitizeInput($_POST['section'] ?? '');
        $teacher_id = sanitizeInput($_POST['teacher_id'] ?? '');
        
        // Validate class name - only letters, numbers, and spaces allowed
        if (empty($name)) {
            $_SESSION['error'] = 'Class name is required';
        } elseif (!preg_match('/^[a-zA-Z0-9\s]+$/', $name)) {
            $_SESSION['error'] = 'Class name can only contain letters, numbers, and spaces (no special characters or negative values)';
        } elseif (strlen(trim($name)) < 2) {
            $_SESSION['error'] = 'Class name must be at least 2 characters long';
        } elseif (strlen($name) > 50) {
            $_SESSION['error'] = 'Class name must not exceed 50 characters';
        } elseif (!empty($section) && !preg_match('/^[a-zA-Z0-9]+$/', $section)) {
            $_SESSION['error'] = 'Section can only contain letters or numbers (no special characters)';
        } elseif (!empty($section) && strlen($section) > 5) {
            $_SESSION['error'] = 'Section must not exceed 5 characters';
        } else {
            $sql = "INSERT INTO classes (name, section, teacher_id) VALUES (?, ?, ?)";
            $class_id = insertData($conn, $sql, "ssi", [$name, $section, $teacher_id ?: null]);
            
            if ($class_id) {
                $_SESSION['success'] = 'Class added successfully';
                header('Location: classes.php');
                exit();
            } else {
                $_SESSION['error'] = 'Failed to add class';
            }
        }
        header('Location: classes.php');
        exit();
    } elseif ($action === 'edit') {
        $class_id = sanitizeInput($_POST['class_id'] ?? '');
        $name = sanitizeInput($_POST['name'] ?? '');
        $section = sanitizeInput($_POST['section'] ?? '');
        $teacher_id = sanitizeInput($_POST['teacher_id'] ?? '');
        
        // Validate class name - only letters, numbers, and spaces allowed
        if (empty($name)) {
            $_SESSION['error'] = 'Class name is required';
        } elseif (!preg_match('/^[a-zA-Z0-9\s]+$/', $name)) {
            $_SESSION['error'] = 'Class name can only contain letters, numbers, and spaces (no special characters or negative values)';
        } elseif (strlen(trim($name)) < 2) {
            $_SESSION['error'] = 'Class name must be at least 2 characters long';
        } elseif (strlen($name) > 50) {
            $_SESSION['error'] = 'Class name must not exceed 50 characters';
        } elseif (!empty($section) && !preg_match('/^[a-zA-Z0-9]+$/', $section)) {
            $_SESSION['error'] = 'Section can only contain letters or numbers (no special characters)';
        } elseif (!empty($section) && strlen($section) > 5) {
            $_SESSION['error'] = 'Section must not exceed 5 characters';
        } else {
            // Validate teacher_id if provided
            if ($teacher_id) {
                $teacher_check_sql = "SELECT u.id FROM users u WHERE u.id = ? AND u.role = 'teacher'";
                $teacher_exists = getRow($conn, $teacher_check_sql, "i", [$teacher_id]);
                
                if (!$teacher_exists) {
                    $_SESSION['error'] = 'Invalid teacher selected';
                } else {
                    $sql = "UPDATE classes SET name = ?, section = ?, teacher_id = ? WHERE id = ?";
                    $result = updateData($conn, $sql, "ssii", [$name, $section, $teacher_id, $class_id]);
                    
                    if ($result) {
                        $_SESSION['success'] = 'Class updated successfully';
                    } else {
                        $_SESSION['error'] = 'Failed to update class';
                    }
                }
            } else {
                // No teacher selected, set to NULL
                $sql = "UPDATE classes SET name = ?, section = ?, teacher_id = NULL WHERE id = ?";
                $result = updateData($conn, $sql, "ssi", [$name, $section, $class_id]);
                
                if ($result) {
                    $_SESSION['success'] = 'Class updated successfully';
                } else {
                    $_SESSION['error'] = 'Failed to update class';
                }
            }
        }
        header('Location: classes.php');
        exit();
    } elseif ($action === 'delete') {
        $class_id = cleanInput($_POST['class_id'] ?? '');
        
        if ($class_id) {
            // Check if class has students
            $check_sql = "SELECT COUNT(*) as count FROM students WHERE class_id = ?";
            $result = getRow($conn, $check_sql, "i", [$class_id]);
            
            if ($result['count'] > 0) {
                $_SESSION['error'] = 'Cannot delete class with assigned students';
            } else {
                // Delete class
                deleteData($conn, "DELETE FROM classes WHERE id = ?", "i", [$class_id]);
                $_SESSION['success'] = 'Class deleted successfully';
            }
        }
        
        header('Location: classes.php');
        exit();
    }
}

// Now include header after all redirects are handled
require_once '../includes/header.php';

// Handle GET actions
$action = $_GET['action'] ?? '';
$class_id = $_GET['id'] ?? '';

if ($action === 'edit' && $class_id) {
    // Get class data for editing
    $class_sql = "SELECT c.*, u.username as teacher_name FROM classes c 
                  LEFT JOIN users u ON c.teacher_id = u.id 
                  WHERE c.id = ?";
    $class = getRow($conn, $class_sql, "i", [$class_id]);
    
    if (!$class) {
        $_SESSION['error'] = 'Class not found';
        header('Location: classes.php');
        exit();
    }
    
    // Get teachers for dropdown
    $teachers = getRows($conn, "SELECT u.id, t.first_name, t.last_name FROM teachers t 
                                JOIN users u ON t.user_id = u.id 
                                WHERE u.role = 'teacher'
                                ORDER BY t.first_name, t.last_name");
    
    // Show edit form
    ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Edit Class</h3>
            <a href="classes.php" class="btn btn-secondary">Cancel</a>
        </div>
        <div class="card-body">
            <form id="editClassForm" method="POST" novalidate>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Class Name *</label>
                        <input type="text" id="name" name="name" required 
                               pattern="[a-zA-Z0-9\s]+"
                               maxlength="50"
                               title="Class name can only contain letters, numbers, and spaces (e.g., 10th Grade, Class 12, First Year)"
                               placeholder="Enter class name..."
                               value="<?php echo htmlspecialchars($class['name']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="section">Section</label>
                        <input type="text" id="section" name="section" 
                               pattern="[a-zA-Z0-9]"
                               maxlength="5"
                               title="Section can only contain letters or numbers (e.g., A, B, C, 1, 2, 3)"
                               placeholder="e.g., A, B, C"
                               value="<?php echo htmlspecialchars($class['section']); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="teacher_id">Class Teacher</label>
                    <select id="teacher_id" name="teacher_id">
                        <option value="">No Teacher Assigned</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>" 
                                    <?php echo $class['teacher_id'] == $teacher['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                                </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Class</button>
                    <a href="classes.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/validation.js"></script>
    <script>
        // Custom validation for class fields (edit form)
        document.addEventListener('DOMContentLoaded', function() {
            const editForm = document.getElementById('editClassForm');
            if (editForm) {
                // Add real-time validation for class fields
                const nameInput = editForm.querySelector('#name');
                const sectionInput = editForm.querySelector('#section');
                
                function validateClassName(input) {
                    const value = input.value.trim();
                    const pattern = /^[a-zA-Z0-9\s]+$/;
                    
                    if (!value) {
                        showFieldError(input, 'Class name is required');
                        return false;
                    } else if (!pattern.test(value)) {
                        showFieldError(input, 'Class name can only contain letters, numbers, and spaces (no special characters or negative values)');
                        return false;
                    } else if (value.length < 2) {
                        showFieldError(input, 'Class name must be at least 2 characters long');
                        return false;
                    } else if (value.length > 50) {
                        showFieldError(input, 'Class name must not exceed 50 characters');
                        return false;
                    } else {
                        clearFieldError(input);
                        return true;
                    }
                }
                
                function validateSection(input) {
                    const value = input.value.trim();
                    const pattern = /^[a-zA-Z0-9]+$/;
                    
                    if (value && !pattern.test(value)) {
                        showFieldError(input, 'Section can only contain letters or numbers (no special characters)');
                        return false;
                    } else if (value && value.length > 5) {
                        showFieldError(input, 'Section must not exceed 5 characters');
                        return false;
                    } else {
                        clearFieldError(input);
                        return true;
                    }
                }
                
                // Real-time validation
                nameInput.addEventListener('input', function() {
                    validateClassName(this);
                });
                
                sectionInput.addEventListener('input', function() {
                    validateSection(this);
                });
                
                // Form submission validation
                editForm.addEventListener('submit', function(e) {
                    const nameValid = validateClassName(nameInput);
                    const sectionValid = validateSection(sectionInput);
                    
                    if (!nameValid || !sectionValid) {
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }
                });
            }
        });
        
        function showFieldError(input, message) {
            clearFieldError(input);
            input.classList.add('is-invalid');
            input.style.borderColor = '#dc3545';
            
            const errorDiv = document.createElement('div');
            errorDiv.className = 'invalid-feedback';
            errorDiv.style.color = '#dc3545';
            errorDiv.style.fontSize = '0.875rem';
            errorDiv.style.marginTop = '0.25rem';
            errorDiv.textContent = message;
            
            input.parentNode.appendChild(errorDiv);
        }
        
        function clearFieldError(input) {
            input.classList.remove('is-invalid');
            input.style.borderColor = '';
            
            const existingError = input.parentNode.querySelector('.invalid-feedback');
            if (existingError) {
                existingError.remove();
            }
        }
    </script>
    
    <?php
    require_once '../includes/footer.php';
    exit();
}

if ($action === 'add') {
    // Show add form
    $teachers = getRows($conn, "SELECT u.id, t.first_name, t.last_name FROM teachers t 
                                JOIN users u ON t.user_id = u.id 
                                ORDER BY t.first_name, t.last_name");
    ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Add New Class</h3>
            <a href="classes.php" class="btn btn-secondary">Cancel</a>
        </div>
        <div class="card-body">
            <form id="addClassForm" method="POST" novalidate>
                <input type="hidden" name="action" value="add">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Class Name *</label>
                        <input type="text" id="name" name="name" required 
                               pattern="[a-zA-Z0-9\s]+"
                               maxlength="50"
                               title="Class name can only contain letters, numbers, and spaces (e.g., 10th Grade, Class 12, First Year)"
                               placeholder="Enter class name...">
                    </div>
                    
                    <div class="form-group">
                        <label for="section">Section</label>
                        <input type="text" id="section" name="section" 
                               pattern="[a-zA-Z0-9]"
                               maxlength="5"
                               title="Section can only contain letters or numbers (e.g., A, B, C, 1, 2, 3)"
                               placeholder="e.g., A, B, C">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="teacher_id">Class Teacher</label>
                    <select id="teacher_id" name="teacher_id">
                        <option value="">No Teacher Assigned</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>">
                                <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Add Class</button>
                    <a href="classes.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/validation.js"></script>
    <script>
        // Custom validation for class fields
        document.addEventListener('DOMContentLoaded', function() {
            const addForm = document.getElementById('addClassForm');
            if (addForm) {
                // Add real-time validation for class fields
                const nameInput = addForm.querySelector('#name');
                const sectionInput = addForm.querySelector('#section');
                
                function validateClassName(input) {
                    const value = input.value.trim();
                    const pattern = /^[a-zA-Z0-9\s]+$/;
                    
                    if (!value) {
                        showFieldError(input, 'Class name is required');
                        return false;
                    } else if (!pattern.test(value)) {
                        showFieldError(input, 'Class name can only contain letters, numbers, and spaces (no special characters or negative values)');
                        return false;
                    } else if (value.length < 2) {
                        showFieldError(input, 'Class name must be at least 2 characters long');
                        return false;
                    } else if (value.length > 50) {
                        showFieldError(input, 'Class name must not exceed 50 characters');
                        return false;
                    } else {
                        clearFieldError(input);
                        return true;
                    }
                }
                
                function validateSection(input) {
                    const value = input.value.trim();
                    const pattern = /^[a-zA-Z0-9]+$/;
                    
                    if (value && !pattern.test(value)) {
                        showFieldError(input, 'Section can only contain letters or numbers (no special characters)');
                        return false;
                    } else if (value && value.length > 5) {
                        showFieldError(input, 'Section must not exceed 5 characters');
                        return false;
                    } else {
                        clearFieldError(input);
                        return true;
                    }
                }
                
                // Real-time validation
                nameInput.addEventListener('input', function() {
                    validateClassName(this);
                });
                
                sectionInput.addEventListener('input', function() {
                    validateSection(this);
                });
                
                // Form submission validation
                addForm.addEventListener('submit', function(e) {
                    const nameValid = validateClassName(nameInput);
                    const sectionValid = validateSection(sectionInput);
                    
                    if (!nameValid || !sectionValid) {
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }
                });
            }
        });
        
        function showFieldError(input, message) {
            clearFieldError(input);
            input.classList.add('is-invalid');
            input.style.borderColor = '#dc3545';
            
            const errorDiv = document.createElement('div');
            errorDiv.className = 'invalid-feedback';
            errorDiv.style.color = '#dc3545';
            errorDiv.style.fontSize = '0.875rem';
            errorDiv.style.marginTop = '0.25rem';
            errorDiv.textContent = message;
            
            input.parentNode.appendChild(errorDiv);
        }
        
        function clearFieldError(input) {
            input.classList.remove('is-invalid');
            input.style.borderColor = '';
            
            const existingError = input.parentNode.querySelector('.invalid-feedback');
            if (existingError) {
                existingError.remove();
            }
        }
    </script>
    
    <?php
    require_once '../includes/footer.php';
    exit();
}

// Show classes list
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total count
$total_sql = "SELECT COUNT(*) as count FROM classes c LEFT JOIN users u ON c.teacher_id = u.id";
$total_result = getRow($conn, $total_sql);
$total_classes = $total_result['count'];

// Get classes with pagination
$classes_sql = "SELECT c.*, u.username as teacher_name, t.first_name as teacher_first_name, t.last_name as teacher_last_name 
                 FROM classes c 
                 LEFT JOIN users u ON c.teacher_id = u.id 
                 LEFT JOIN teachers t ON u.id = t.user_id 
                 ORDER BY c.created_at DESC 
                 LIMIT ? OFFSET ?";
$classes = getRows($conn, $classes_sql, "ii", [$per_page, $offset]);

$pagination = getPagination($total_classes, $per_page, $page);
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Classes Management</h3>
        <a href="classes.php?action=add" class="btn btn-primary">Add Class</a>
    </div>
    <div class="card-body">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Class Name</th>
                        <th>Section</th>
                        <th>Class Teacher</th>
                        <th>Students</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($classes)): ?>
                        <?php foreach ($classes as $class): ?>
                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($class['section']); ?>
                                </td>
                                <td>
                                    <?php if ($class['teacher_first_name']): ?>
                                        <?php echo htmlspecialchars($class['teacher_first_name'] . ' ' . $class['teacher_last_name']); ?>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Not Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $student_count_sql = "SELECT COUNT(*) as count FROM students WHERE class_id = ?";
                                    $student_count = getRow($conn, $student_count_sql, "i", [$class['id']]);
                                    echo $student_count['count'];
                                    ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <a href="classes.php?action=edit&id=<?php echo $class['id']; ?>" 
                                           class="btn btn-sm btn-outline">Edit</a>
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to delete this class?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 30px; color: #7f8c8d;">
                                No classes found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($pagination['total_pages'] > 1): ?>
            <div style="margin-top: 20px;">
                <?php echo generatePaginationHTML($pagination, 'classes.php'); ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
