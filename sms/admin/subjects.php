<?php
$page_title = 'Subject Management';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/validation.php';

// Handle form submissions BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = sanitizeInput($_POST['name'] ?? '');
        $code = sanitizeInput($_POST['code'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        
        // Validate subject name - only letters and spaces allowed
        if (empty($name)) {
            $_SESSION['error'] = 'Subject name is required';
        } elseif (!preg_match('/^[a-zA-Z\s]+$/', $name)) {
            $_SESSION['error'] = 'Subject name can only contain letters and spaces (no numbers, special characters, or negative values)';
        } elseif (strlen(trim($name)) < 2) {
            $_SESSION['error'] = 'Subject name must be at least 2 characters long';
        } elseif (strlen($name) > 100) {
            $_SESSION['error'] = 'Subject name must not exceed 100 characters';
        } elseif (empty($code)) {
            $_SESSION['error'] = 'Subject code is required';
        } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $code)) {
            $_SESSION['error'] = 'Subject code can only contain letters and numbers';
        } else {
            // Check if code already exists
            $check_sql = "SELECT id FROM subjects WHERE code = ?";
            $existing = getRow($conn, $check_sql, "s", [$code]);
            
            if ($existing) {
                $_SESSION['error'] = 'Subject code already exists';
            } else {
                $sql = "INSERT INTO subjects (name, code, description) VALUES (?, ?, ?)";
                $subject_id = insertData($conn, $sql, "sss", [$name, $code, $description]);
                
                if ($subject_id) {
                    $_SESSION['success'] = 'Subject added successfully';
                    header('Location: subjects.php');
                    exit();
                } else {
                    $_SESSION['error'] = 'Failed to add subject';
                }
            }
        }
        header('Location: subjects.php');
        exit();
    } elseif ($action === 'edit') {
        $subject_id = sanitizeInput($_POST['subject_id'] ?? '');
        $name = sanitizeInput($_POST['name'] ?? '');
        $code = sanitizeInput($_POST['code'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        
        // Validate subject name - only letters and spaces allowed
        if (empty($name)) {
            $_SESSION['error'] = 'Subject name is required';
        } elseif (!preg_match('/^[a-zA-Z\s]+$/', $name)) {
            $_SESSION['error'] = 'Subject name can only contain letters and spaces (no numbers, special characters, or negative values)';
        } elseif (strlen(trim($name)) < 2) {
            $_SESSION['error'] = 'Subject name must be at least 2 characters long';
        } elseif (strlen($name) > 100) {
            $_SESSION['error'] = 'Subject name must not exceed 100 characters';
        } elseif (empty($code)) {
            $_SESSION['error'] = 'Subject code is required';
        } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $code)) {
            $_SESSION['error'] = 'Subject code can only contain letters and numbers';
        } else {
            // Check if code already exists (excluding current subject)
            $check_sql = "SELECT id FROM subjects WHERE code = ? AND id != ?";
            $existing = getRow($conn, $check_sql, "si", [$code, $subject_id]);
            
            if ($existing) {
                $_SESSION['error'] = 'Subject code already exists';
            } else {
                $sql = "UPDATE subjects SET name = ?, code = ?, description = ? WHERE id = ?";
                $result = updateData($conn, $sql, "sssi", [$name, $code, $description, $subject_id]);
                
                if ($result) {
                    $_SESSION['success'] = 'Subject updated successfully';
                    header('Location: subjects.php');
                    exit();
                } else {
                    $_SESSION['error'] = 'Failed to update subject';
                }
            }
        }
        header('Location: subjects.php');
        exit();
    } elseif ($action === 'delete') {
        $subject_id = cleanInput($_POST['subject_id'] ?? '');
        
        if ($subject_id) {
            // Check if subject has marks
            $check_marks_sql = "SELECT COUNT(*) as count FROM marks WHERE subject_id = ?";
            $marks_result = getRow($conn, $check_marks_sql, "i", [$subject_id]);
            
            if ($marks_result['count'] > 0) {
                $_SESSION['error'] = 'Cannot delete subject that has marks recorded';
            } else {
                // Delete subject
                deleteData($conn, "DELETE FROM subjects WHERE id = ?", "i", [$subject_id]);
                $_SESSION['success'] = 'Subject deleted successfully';
            }
        }
        
        header('Location: subjects.php');
        exit();
    } elseif ($action === 'assign') {
        $subject_id = cleanInput($_POST['subject_id'] ?? '');
        $teacher_id = cleanInput($_POST['teacher_id'] ?? '');
        $class_id = cleanInput($_POST['class_id'] ?? '');
        
        if (empty($teacher_id)) {
            $_SESSION['error'] = 'Please select a teacher';
        } elseif (empty($class_id)) {
            $_SESSION['error'] = 'Please select a class';
        } else {
            $success_count = 0;
            $error_count = 0;
            
            if ($class_id === 'all') {
                // Assign to all classes
                $classes_sql = "SELECT id FROM classes";
                $all_classes = getRows($conn, $classes_sql);
                
                foreach ($all_classes as $class) {
                    // Check if assignment already exists for this class
                    $check_sql = "SELECT id FROM teacher_subjects WHERE subject_id = ? AND teacher_id = ? AND class_id = ?";
                    $existing = getRow($conn, $check_sql, "iii", [$subject_id, $teacher_id, $class['id']]);
                    
                    if (!$existing) {
                        // Insert new assignment for this class
                        $insert_sql = "INSERT INTO teacher_subjects (subject_id, teacher_id, class_id) VALUES (?, ?, ?)";
                        $result = insertData($conn, $insert_sql, "iii", [$subject_id, $teacher_id, $class['id']]);
                        
                        if ($result) {
                            $success_count++;
                        } else {
                            $error_count++;
                        }
                    }
                }
                
                if ($success_count > 0) {
                    $_SESSION['success'] = "Subject assigned to {$success_count} classes successfully";
                } else {
                    $_SESSION['error'] = 'Subject already assigned to all classes for this teacher';
                }
            } else {
                // Assign to specific class
                $check_sql = "SELECT id FROM teacher_subjects WHERE subject_id = ? AND teacher_id = ? AND class_id = ?";
                $existing = getRow($conn, $check_sql, "iii", [$subject_id, $teacher_id, $class_id]);
                
                if ($existing) {
                    $_SESSION['error'] = 'Subject already assigned to this teacher for this class';
                } else {
                    // Insert new assignment
                    $insert_sql = "INSERT INTO teacher_subjects (subject_id, teacher_id, class_id) VALUES (?, ?, ?)";
                    $result = insertData($conn, $insert_sql, "iii", [$subject_id, $teacher_id, $class_id]);
                    
                    if ($result) {
                        $_SESSION['success'] = 'Subject assigned to teacher successfully';
                    } else {
                        $_SESSION['error'] = 'Failed to assign subject to teacher';
                    }
                }
            }
        }
        
        header('Location: subjects.php');
        exit();
    }
}

// Now include header after all redirects are handled
require_once '../includes/header.php';

// Handle GET actions
$action = $_GET['action'] ?? '';
$subject_id = $_GET['id'] ?? '';

if ($action === 'assign' && $subject_id) {
    // Get subject data
    $subject_sql = "SELECT * FROM subjects WHERE id = ?";
    $subject = getRow($conn, $subject_sql, "i", [$subject_id]);
    
    if (!$subject) {
        $_SESSION['error'] = 'Subject not found';
        header('Location: subjects.php');
        exit();
    }
    
    // Show assignment form
    ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Assign Subject: <?php echo htmlspecialchars($subject['name']); ?></h3>
            <a href="subjects.php" class="btn btn-secondary">Cancel</a>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="assign">
                <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="teacher_id">Select Teacher *</label>
                        <select id="teacher_id" name="teacher_id" required>
                            <option value="">Select Teacher</option>
                            <?php
                            $teachers_sql = "SELECT t.id, t.first_name, t.last_name FROM teachers t 
                                            JOIN users u ON t.user_id = u.id 
                                            WHERE u.role = 'teacher'
                                            ORDER BY t.first_name, t.last_name";
                            $teachers = getRows($conn, $teachers_sql);
                            foreach ($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['id']; ?>">
                                    <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="class_id">Select Class</label>
                        <select id="class_id" name="class_id" required>
                            <option value="">Select Class</option>
                            <option value="all">All Classes</option>
                            <?php
                            $classes_sql = "SELECT id, name, section FROM classes ORDER BY name, section";
                            $classes = getRows($conn, $classes_sql);
                            foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>">
                                    <?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small style="color: #6c757d; display: block; margin-top: 5px;">
                            Choose "All Classes" to assign this subject to all classes, or select a specific class
                        </small>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Assign Subject</button>
                    <a href="subjects.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php
    require_once '../includes/footer.php';
    exit();
}

if ($action === 'edit' && $subject_id) {
    // Get subject data for editing
    $subject_sql = "SELECT * FROM subjects WHERE id = ?";
    $subject = getRow($conn, $subject_sql, "i", [$subject_id]);
    
    if (!$subject) {
        $_SESSION['error'] = 'Subject not found';
        header('Location: subjects.php');
        exit();
    }
    
    // Show edit form
    ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Edit Subject</h3>
            <a href="subjects.php" class="btn btn-secondary">Cancel</a>
        </div>
        <div class="card-body">
            <form id="editSubjectForm" method="POST" novalidate>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Subject Name *</label>
                        <input type="text" id="name" name="name" required 
                               pattern="[a-zA-Z\s]+"
                               maxlength="100"
                               title="Subject name can only contain letters and spaces (e.g., Mathematics, Physics, Chemistry)"
                               placeholder="Enter subject name..."
                               value="<?php echo htmlspecialchars($subject['name']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="code">Subject Code *</label>
                        <input type="text" id="code" name="code" required 
                               pattern="[a-zA-Z0-9]+"
                               maxlength="10"
                               title="Subject code can only contain letters and numbers (e.g., MATH, PHY101)"
                               placeholder="Enter subject code..."
                               value="<?php echo htmlspecialchars($subject['code']); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($subject['description']); ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Subject</button>
                    <a href="subjects.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/validation.js"></script>
    <script>
        // Custom validation for subject name (edit form)
        document.addEventListener('DOMContentLoaded', function() {
            const editForm = document.getElementById('editSubjectForm');
            if (editForm) {
                // Add real-time validation for subject name
                const nameInput = editForm.querySelector('#name');
                const codeInput = editForm.querySelector('#code');
                
                function validateSubjectName(input) {
                    const value = input.value.trim();
                    const pattern = /^[a-zA-Z\s]+$/;
                    
                    if (!value) {
                        showFieldError(input, 'Subject name is required');
                        return false;
                    } else if (!pattern.test(value)) {
                        showFieldError(input, 'Subject name can only contain letters and spaces (no numbers, special characters, or negative values)');
                        return false;
                    } else if (value.length < 2) {
                        showFieldError(input, 'Subject name must be at least 2 characters long');
                        return false;
                    } else if (value.length > 100) {
                        showFieldError(input, 'Subject name must not exceed 100 characters');
                        return false;
                    } else {
                        clearFieldError(input);
                        return true;
                    }
                }
                
                function validateSubjectCode(input) {
                    const value = input.value.trim();
                    const pattern = /^[a-zA-Z0-9]+$/;
                    
                    if (!value) {
                        showFieldError(input, 'Subject code is required');
                        return false;
                    } else if (!pattern.test(value)) {
                        showFieldError(input, 'Subject code can only contain letters and numbers');
                        return false;
                    } else {
                        clearFieldError(input);
                        return true;
                    }
                }
                
                // Real-time validation
                nameInput.addEventListener('input', function() {
                    validateSubjectName(this);
                });
                
                codeInput.addEventListener('input', function() {
                    validateSubjectCode(this);
                });
                
                // Form submission validation
                editForm.addEventListener('submit', function(e) {
                    const nameValid = validateSubjectName(nameInput);
                    const codeValid = validateSubjectCode(codeInput);
                    
                    if (!nameValid || !codeValid) {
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
    ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Add New Subject</h3>
            <a href="subjects.php" class="btn btn-secondary">Cancel</a>
        </div>
        <div class="card-body">
            <form id="addSubjectForm" method="POST" novalidate>
                <input type="hidden" name="action" value="add">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Subject Name *</label>
                        <input type="text" id="name" name="name" required 
                               pattern="[a-zA-Z\s]+"
                               maxlength="100"
                               title="Subject name can only contain letters and spaces (e.g., Mathematics, Physics, Chemistry)"
                               placeholder="Enter subject name...">
                    </div>
                    
                    <div class="form-group">
                        <label for="code">Subject Code *</label>
                        <input type="text" id="code" name="code" required 
                               pattern="[a-zA-Z0-9]+"
                               maxlength="10"
                               title="Subject code can only contain letters and numbers (e.g., MATH, PHY101)"
                               placeholder="Enter subject code...">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" placeholder="Enter subject description..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Add Subject</button>
                    <a href="subjects.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/validation.js"></script>
    <script>
        // Custom validation for subject name
        document.addEventListener('DOMContentLoaded', function() {
            const addForm = document.getElementById('addSubjectForm');
            if (addForm) {
                // Add real-time validation for subject name
                const nameInput = addForm.querySelector('#name');
                const codeInput = addForm.querySelector('#code');
                
                function validateSubjectName(input) {
                    const value = input.value.trim();
                    const pattern = /^[a-zA-Z\s]+$/;
                    
                    if (!value) {
                        showFieldError(input, 'Subject name is required');
                        return false;
                    } else if (!pattern.test(value)) {
                        showFieldError(input, 'Subject name can only contain letters and spaces (no numbers, special characters, or negative values)');
                        return false;
                    } else if (value.length < 2) {
                        showFieldError(input, 'Subject name must be at least 2 characters long');
                        return false;
                    } else if (value.length > 100) {
                        showFieldError(input, 'Subject name must not exceed 100 characters');
                        return false;
                    } else {
                        clearFieldError(input);
                        return true;
                    }
                }
                
                function validateSubjectCode(input) {
                    const value = input.value.trim();
                    const pattern = /^[a-zA-Z0-9]+$/;
                    
                    if (!value) {
                        showFieldError(input, 'Subject code is required');
                        return false;
                    } else if (!pattern.test(value)) {
                        showFieldError(input, 'Subject code can only contain letters and numbers');
                        return false;
                    } else {
                        clearFieldError(input);
                        return true;
                    }
                }
                
                // Real-time validation
                nameInput.addEventListener('input', function() {
                    validateSubjectName(this);
                });
                
                codeInput.addEventListener('input', function() {
                    validateSubjectCode(this);
                });
                
                // Form submission validation
                addForm.addEventListener('submit', function(e) {
                    const nameValid = validateSubjectName(nameInput);
                    const codeValid = validateSubjectCode(codeInput);
                    
                    if (!nameValid || !codeValid) {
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

// Show subjects list
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total count
$total_sql = "SELECT COUNT(*) as count FROM subjects";
$total_result = getRow($conn, $total_sql);
$total_subjects = $total_result['count'];

// Get subjects with pagination and teacher assignments
$subjects_sql = "SELECT s.*, 
                 COUNT(m.id) as marks_count,
                 ROUND(AVG((m.obtained_marks / m.max_marks) * 100), 2) as avg_percentage,
                 GROUP_CONCAT(DISTINCT CONCAT(t.first_name, ' ', t.last_name) ORDER BY t.first_name, t.last_name SEPARATOR ', ') as assigned_teachers
                 FROM subjects s 
                 LEFT JOIN marks m ON s.id = m.subject_id 
                 LEFT JOIN teacher_subjects ts ON s.id = ts.subject_id
                 LEFT JOIN teachers t ON ts.teacher_id = t.id
                 GROUP BY s.id 
                 ORDER BY s.created_at DESC 
                 LIMIT ? OFFSET ?";
$subjects = getRows($conn, $subjects_sql, "ii", [$per_page, $offset]);

$pagination = getPagination($total_subjects, $per_page, $page);
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Subjects Management</h3>
        <a href="subjects.php?action=add" class="btn btn-primary">Add Subject</a>
    </div>
    <div class="card-body">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Subject Name</th>
                        <th>Code</th>
                        <th>Description</th>
                        <th>Assigned Teachers</th>
                        <th>Marks Count</th>
                        <th>Average %</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($subjects)): ?>
                        <?php foreach ($subjects as $subject): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($subject['name']); ?></strong>
                                    <?php if ($subject['description']): ?>
                                        <div style="font-size: 12px; color: #7f8c8d; margin-top: 5px;">
                                            <?php 
                                            $description = $subject['description'];
                                            if (strlen($description) > 80) {
                                                echo htmlspecialchars(substr($description, 0, 80)) . '...';
                                            } else {
                                                echo htmlspecialchars($description);
                                            }
                                            ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?php echo htmlspecialchars($subject['code']); ?></span>
                                </td>
                                <td>
                                    <?php 
                                    $description = $subject['description'];
                                    if (strlen($description) > 50) {
                                        echo htmlspecialchars(substr($description, 0, 50)) . '...';
                                    } else {
                                        echo htmlspecialchars($description);
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if (!empty($subject['assigned_teachers'])): ?>
                                        <span class="badge badge-success" style="font-size: 11px;">
                                            <?php echo htmlspecialchars($subject['assigned_teachers']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary" style="font-size: 11px;">Not Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $subject['marks_count']; ?></td>
                                <td>
                                    <?php if ($subject['avg_percentage']): ?>
                                        <span class="badge badge-<?php echo $subject['avg_percentage'] >= 70 ? 'success' : ($subject['avg_percentage'] >= 50 ? 'warning' : 'danger'); ?>">
                                            <?php echo round($subject['avg_percentage'], 1); ?>%
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <a href="subjects.php?action=edit&id=<?php echo $subject['id']; ?>" 
                                           class="btn btn-sm btn-outline">Edit</a>
                                        <a href="subjects.php?action=assign&id=<?php echo $subject['id']; ?>" 
                                           class="btn btn-sm btn-primary">Assign to Teachers</a>
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to delete this subject?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px; color: #7f8c8d;">
                                No subjects found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($pagination['total_pages'] > 1): ?>
            <div style="margin-top: 20px;">
                <?php echo generatePaginationHTML($pagination, 'subjects.php'); ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
