<?php
$page_title = 'Student Management';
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
            'roll_number' => sanitizeInput($_POST['roll_number'] ?? ''),
            'class_id' => sanitizeInput($_POST['class_id'] ?? ''),
            'phone' => sanitizeInput($_POST['phone'] ?? ''),
            'address' => sanitizeInput($_POST['address'] ?? ''),
            'date_of_birth' => sanitizeInput($_POST['date_of_birth'] ?? ''),
            'gender' => sanitizeInput($_POST['gender'] ?? ''),
            'blood_group' => sanitizeInput($_POST['blood_group'] ?? ''),
            'father_name' => sanitizeInput($_POST['father_name'] ?? ''),
            'mother_name' => sanitizeInput($_POST['mother_name'] ?? ''),
            'username' => sanitizeInput($_POST['username'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'email' => sanitizeInput($_POST['email'] ?? '')
        ];
        
        // Validate form data
        $validation_errors = validateStudentForm($form_data);
        
        if (!empty($validation_errors)) {
            $_SESSION['error'] = getValidationErrorMessage($validation_errors);
            $_SESSION['form_data'] = $form_data;
            $_SESSION['field_errors'] = $validation_errors;
            header('Location: students.php');
            exit();
        } else {
            // Extract validated data
            extract($form_data);
            // Check if username already exists
            $check_sql = "SELECT id FROM users WHERE username = ?";
            $existing = getRow($conn, $check_sql, "s", [$username]);
            
            if ($existing) {
                // Generate alternative username suggestions
                $suggested_username = $username . rand(1, 999);
                $_SESSION['error'] = "Username '$username' already exists. Try: '$suggested_username' or choose another username.";
                $_SESSION['form_data'] = $_POST; // Preserve form data
            } else {
                // Check if roll number already exists (if provided)
                if ($roll_number) {
                    $roll_check_sql = "SELECT id FROM students WHERE roll_number = ?";
                    $existing_roll = getRow($conn, $roll_check_sql, "s", [$roll_number]);
                    
                    if ($existing_roll) {
                        $_SESSION['error'] = "Roll number '$roll_number' already exists. Please use a different roll number.";
                        $_SESSION['form_data'] = $_POST; // Preserve form data
                        header('Location: students.php');
                        exit();
                    }
                }
                
                // Create user account
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $user_sql = "INSERT INTO users (username, password, role, email) VALUES (?, ?, 'student', ?)";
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
                    
                    // Calculate age from date of birth
                    $age = 0;
                    if (!empty($date_of_birth)) {
                        $age = calculateAgeFromDOB($date_of_birth);
                    }
                    
                    // Create student record
                    $student_sql = "INSERT INTO students (user_id, first_name, last_name, roll_number, class_id, phone, address, date_of_birth, age, gender, blood_group, father_name, mother_name, profile_photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $student_id = insertData($conn, $student_sql, "isssisssisssss", [
                        $user_id, $first_name, $last_name, $roll_number, 
                        (int)$class_id, $phone, $address, $date_of_birth, $age, $gender, 
                        $blood_group, $father_name, $mother_name, $profile_photo
                    ]);
                    
                    if ($student_id) {
                        $_SESSION['success'] = 'Student added successfully';
                        header('Location: students.php');
                        exit();
                    } else {
                        $_SESSION['error'] = 'Failed to add student';
                    }
                } else {
                    $_SESSION['error'] = 'Failed to create user account';
                }
            }
        }
        header('Location: students.php');
        exit();
    } elseif ($action === 'edit') {
        // Sanitize all input data
        $form_data = [
            'student_id' => sanitizeInput($_POST['student_id'] ?? ''),
            'first_name' => sanitizeInput($_POST['first_name'] ?? ''),
            'last_name' => sanitizeInput($_POST['last_name'] ?? ''),
            'roll_number' => sanitizeInput($_POST['roll_number'] ?? ''),
            'class_id' => sanitizeInput($_POST['class_id'] ?? ''),
            'phone' => sanitizeInput($_POST['phone'] ?? ''),
            'address' => sanitizeInput($_POST['address'] ?? ''),
            'date_of_birth' => sanitizeInput($_POST['date_of_birth'] ?? ''),
            'gender' => sanitizeInput($_POST['gender'] ?? ''),
            'blood_group' => sanitizeInput($_POST['blood_group'] ?? ''),
            'father_name' => sanitizeInput($_POST['father_name'] ?? ''),
            'mother_name' => sanitizeInput($_POST['mother_name'] ?? ''),
            'email' => sanitizeInput($_POST['email'] ?? '')
        ];
        
        // Validate form data (password not required for edit)
        $validation_errors = validateStudentForm($form_data);
        
        if (!empty($validation_errors)) {
            $_SESSION['error'] = getValidationErrorMessage($validation_errors);
            $_SESSION['form_data'] = $form_data;
            $_SESSION['field_errors'] = $validation_errors;
            header('Location: students.php?action=edit&student_id=' . $form_data['student_id']);
            exit();
        } else {
            // Extract validated data
            extract($form_data);
            // Check if roll number already exists for another student (if provided)
            if ($roll_number) {
                $roll_check_sql = "SELECT id FROM students WHERE roll_number = ? AND id != ?";
                $existing_roll = getRow($conn, $roll_check_sql, "si", [$roll_number, $student_id]);
                
                if ($existing_roll) {
                    $_SESSION['error'] = "Roll number '$roll_number' already exists for another student. Please use a different roll number.";
                    $_SESSION['form_data'] = $_POST; // Preserve form data
                    header('Location: students.php');
                    exit();
                }
            }
            
            // Calculate age from date of birth
            $age = 0;
            if (!empty($date_of_birth)) {
                $age = calculateAgeFromDOB($date_of_birth);
            }
            
            // Update student record
            $student_sql = "UPDATE students SET first_name = ?, last_name = ?, roll_number = ?, class_id = ?, phone = ?, address = ?, date_of_birth = ?, age = ?, gender = ?, blood_group = ?, father_name = ?, mother_name = ? WHERE id = ?";
            $result = updateData($conn, $student_sql, "sssisssissssi", [
                $first_name, $last_name, $roll_number, (int)$class_id, 
                $phone, $address, $date_of_birth, $age, $gender, $blood_group, 
                $father_name, $mother_name, $student_id
            ]);
            
            // Update user email
            if ($email) {
                $get_user_sql = "SELECT user_id FROM students WHERE id = ?";
                $student = getRow($conn, $get_user_sql, "i", [$student_id]);
                if ($student) {
                    $user_sql = "UPDATE users SET email = ? WHERE id = ?";
                    updateData($conn, $user_sql, "si", [$email, $student['user_id']]);
                }
            }
            
            // Handle profile photo update
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
                if (isValidImage($_FILES['profile_photo']) && isValidFileSize($_FILES['profile_photo'])) {
                    // Get old photo
                    $old_photo_sql = "SELECT profile_photo FROM students WHERE id = ?";
                    $old_student = getRow($conn, $old_photo_sql, "i", [$student_id]);
                    
                    // Delete old photo if exists
                    if ($old_student && $old_student['profile_photo']) {
                        $old_path = '../uploads/students/' . $old_student['profile_photo'];
                        if (file_exists($old_path)) {
                            unlink($old_path);
                        }
                    }
                    
                    // Upload new photo
                    $profile_photo = generateUniqueFilename($_FILES['profile_photo']['name']);
                    $upload_path = '../uploads/students/' . $profile_photo;
                    move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path);
                    
                    // Update database
                    $photo_sql = "UPDATE students SET profile_photo = ? WHERE id = ?";
                    updateData($conn, $photo_sql, "si", [$profile_photo, $student_id]);
                }
            }
            
            $_SESSION['success'] = 'Student updated successfully';
        }
        header('Location: students.php');
        exit();
    } elseif ($action === 'delete') {
        $student_id = cleanInput($_POST['student_id'] ?? '');
        
        if ($student_id) {
            // Get student info including user_id and profile photo
            $student_sql = "SELECT user_id, profile_photo FROM students WHERE id = ?";
            $student = getRow($conn, $student_sql, "i", [$student_id]);
            
            if ($student) {
                // Delete profile photo if exists
                if ($student['profile_photo']) {
                    $photo_path = '../uploads/students/' . $student['profile_photo'];
                    if (file_exists($photo_path)) {
                        unlink($photo_path);
                    }
                }
                
                // Delete student record
                deleteData($conn, "DELETE FROM students WHERE id = ?", "i", [$student_id]);
                
                // Delete user account
                deleteData($conn, "DELETE FROM users WHERE id = ?", "i", [$student['user_id']]);
                
                $_SESSION['success'] = 'Student deleted successfully';
            }
        }
        
        header('Location: students.php');
        exit();
    }
}

// Now include header after all redirects are handled
require_once '../includes/header.php';

// Handle GET actions
$action = $_GET['action'] ?? '';
$student_id = $_GET['id'] ?? '';

if ($action === 'edit' && $student_id) {
    // Get student data for editing
    $student_sql = "SELECT s.*, u.username, u.email FROM students s 
                   JOIN users u ON s.user_id = u.id 
                   WHERE s.id = ?";
    $student = getRow($conn, $student_sql, "i", [$student_id]);
    
    if (!$student) {
        $_SESSION['error'] = 'Student not found';
        header('Location: students.php');
        exit();
    }
    
    // Show edit form
    $classes = getRows($conn, "SELECT * FROM classes ORDER BY name, section");
    ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Edit Student</h3>
            <a href="students.php" class="btn btn-secondary">Cancel</a>
        </div>
        <div class="card-body">
            <form id="editStudentForm" method="POST" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" required 
                               pattern="[a-zA-Z\s\-']+"
                               title="First name can only contain letters, spaces, hyphens, and apostrophes"
                               value="<?php echo htmlspecialchars($student['first_name']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" required 
                               pattern="[a-zA-Z\s\-']+"
                               title="Last name can only contain letters, spaces, hyphens, and apostrophes"
                               value="<?php echo htmlspecialchars($student['last_name']); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="roll_number">Roll Number</label>
                        <input type="text" id="roll_number" name="roll_number" 
                               value="<?php echo htmlspecialchars($student['roll_number']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="class_id">Class</label>
                        <select id="class_id" name="class_id">
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" 
                                        <?php echo $student['class_id'] == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" 
                               pattern="[\d\s\-\+\(\)]+" 
                               maxlength="15"
                               title="Phone number must contain exactly 10 digits"
                               placeholder="e.g., 1234567890 or +1 123-456-7890"
                               value="<?php echo htmlspecialchars($student['phone']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" 
                               maxlength="100"
                               pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}"
                               title="Please enter a valid email address without special characters like #%"
                               placeholder="e.g., student@example.com"
                               value="<?php echo htmlspecialchars($student['email']); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth *</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" 
                               value="<?php echo htmlspecialchars($student['date_of_birth']); ?>"
                               max="<?php echo getMaxAllowedDate(); ?>"
                               min="1920-01-01"
                               title="Select a valid date of birth (must be at least 5 years ago)"
                               required>
                        <div class="age-display" id="age_display_edit" style="margin-top: 5px; color: #666; font-size: 14px;"></div>
                        <?php if (isset($field_errors['date_of_birth'])): ?>
                            <div class="error-message" style="color: #e74c3c; font-size: 14px; margin-top: 5px;">
                                <?php echo htmlspecialchars($field_errors['date_of_birth']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender">
                            <option value="">Select Gender</option>
                            <option value="male" <?php echo $student['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo $student['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo $student['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="blood_group">Blood Group</label>
                        <select id="blood_group" name="blood_group">
                            <option value="">Select Blood Group</option>
                            <option value="A+" <?php echo $student['blood_group'] === 'A+' ? 'selected' : ''; ?>>A+</option>
                            <option value="A-" <?php echo $student['blood_group'] === 'A-' ? 'selected' : ''; ?>>A-</option>
                            <option value="B+" <?php echo $student['blood_group'] === 'B+' ? 'selected' : ''; ?>>B+</option>
                            <option value="B-" <?php echo $student['blood_group'] === 'B-' ? 'selected' : ''; ?>>B-</option>
                            <option value="AB+" <?php echo $student['blood_group'] === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                            <option value="AB-" <?php echo $student['blood_group'] === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                            <option value="O+" <?php echo $student['blood_group'] === 'O+' ? 'selected' : ''; ?>>O+</option>
                            <option value="O-" <?php echo $student['blood_group'] === 'O-' ? 'selected' : ''; ?>>O-</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="father_name">Father's Name</label>
                        <input type="text" id="father_name" name="father_name" 
                               pattern="[a-zA-Z\s]+"
                               maxlength="50"
                               title="Father's name can only contain letters and spaces (no numbers or special characters)"
                               placeholder="Enter father's name..."
                               value="<?php echo htmlspecialchars($student['father_name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="mother_name">Mother's Name</label>
                        <input type="text" id="mother_name" name="mother_name" 
                               pattern="[a-zA-Z\s]+"
                               maxlength="50"
                               title="Mother's name can only contain letters and spaces (no numbers or special characters)"
                               placeholder="Enter mother's name..."
                               value="<?php echo htmlspecialchars($student['mother_name'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($student['address']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="profile_photo">Profile Photo</label>
                    <input type="file" id="profile_photo" name="profile_photo" accept="image/*">
                    <?php if ($student['profile_photo']): ?>
                        <div style="margin-top: 10px;">
                            <img src="../uploads/students/<?php echo htmlspecialchars($student['profile_photo']); ?>" 
                                 alt="Current Profile" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover;">
                            <p style="font-size: 12px; color: #7f8c8d;">Current photo</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Student</button>
                    <a href="students.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/validation.js"></script>
    <script>
        // Initialize validation for this form
        document.addEventListener('DOMContentLoaded', function() {
            ValidationHelper.setupFormValidation('editStudentForm');
            
            // Add DOB validation and age calculation
            const dobInput = document.getElementById('date_of_birth');
            const ageDisplay = document.getElementById('age_display_edit');
            
            if (dobInput && ageDisplay) {
                // Function to calculate and display age
                function calculateAndDisplayAge() {
                    const dobValue = dobInput.value;
                    if (dobValue) {
                        const dob = new Date(dobValue);
                        const today = new Date();
                        
                        let age = today.getFullYear() - dob.getFullYear();
                        const monthDiff = today.getMonth() - dob.getMonth();
                        
                        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
                            age--;
                        }
                        
                        if (age >= 0 && age <= 100) {
                            ageDisplay.textContent = `🎂 Calculated Age: ${age} years`;
                            ageDisplay.style.color = '#27ae60';
                        } else {
                            ageDisplay.textContent = 'Invalid age calculated';
                            ageDisplay.style.color = '#e74c3c';
                        }
                    } else {
                        ageDisplay.textContent = '';
                    }
                }
                
                // Calculate age on input change
                dobInput.addEventListener('change', calculateAndDisplayAge);
                dobInput.addEventListener('blur', calculateAndDisplayAge);
                
                // Calculate initial age if value exists
                if (dobInput.value) {
                    calculateAndDisplayAge();
                }
            }
        });
    </script>
    
    <?php
    require_once '../includes/footer.php';
    exit();
}

if ($action === 'add') {
    // Show add form
    $classes = getRows($conn, "SELECT * FROM classes ORDER BY name, section");
    
    // Get saved form data if there was an error
    $form_data = $_SESSION['form_data'] ?? [];
    unset($_SESSION['form_data']); // Clear after use
    ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Add New Student</h3>
            <a href="students.php" class="btn btn-secondary">Cancel</a>
        </div>
        <div class="card-body">
            <form id="addStudentForm" method="POST" enctype="multipart/form-data" novalidate>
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
                        <label for="roll_number">Roll Number</label>
                        <input type="text" id="roll_number" name="roll_number" 
                               pattern="[a-zA-Z0-9\-]+"
                               maxlength="20"
                               title="Roll number can only contain letters, numbers, and hyphens"
                               value="<?php echo htmlspecialchars($form_data['roll_number'] ?? ''); ?>">
                        <?php if (isset($_SESSION['field_errors']['roll_number'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['roll_number']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="class_id">Class</label>
                        <select id="class_id" name="class_id">
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" 
                                        <?php echo ($form_data['class_id'] ?? '') == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name'] . ' - ' . $class['section']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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
                               placeholder="e.g., student@example.com"
                               value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>">
                        <?php if (isset($_SESSION['field_errors']['email'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['email']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth *</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" 
                               value="<?php echo htmlspecialchars($form_data['date_of_birth'] ?? ''); ?>"
                               max="<?php echo getMaxAllowedDate(); ?>"
                               min="1920-01-01"
                               title="Select a valid date of birth (must be at least 5 years ago)"
                               required>
                        <div class="age-display" id="age_display_add" style="margin-top: 5px; color: #666; font-size: 14px;"></div>
                        <?php if (isset($field_errors['date_of_birth'])): ?>
                            <div class="error-message" style="color: #e74c3c; font-size: 14px; margin-top: 5px;">
                                <?php echo htmlspecialchars($field_errors['date_of_birth']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender">
                            <option value="">Select Gender</option>
                            <option value="male" <?php echo ($form_data['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo ($form_data['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo ($form_data['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="blood_group">Blood Group</label>
                        <select id="blood_group" name="blood_group">
                            <option value="">Select Blood Group</option>
                            <option value="A+" <?php echo ($form_data['blood_group'] ?? '') === 'A+' ? 'selected' : ''; ?>>A+</option>
                            <option value="A-" <?php echo ($form_data['blood_group'] ?? '') === 'A-' ? 'selected' : ''; ?>>A-</option>
                            <option value="B+" <?php echo ($form_data['blood_group'] ?? '') === 'B+' ? 'selected' : ''; ?>>B+</option>
                            <option value="B-" <?php echo ($form_data['blood_group'] ?? '') === 'B-' ? 'selected' : ''; ?>>B-</option>
                            <option value="AB+" <?php echo ($form_data['blood_group'] ?? '') === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                            <option value="AB-" <?php echo ($form_data['blood_group'] ?? '') === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                            <option value="O+" <?php echo ($form_data['blood_group'] ?? '') === 'O+' ? 'selected' : ''; ?>>O+</option>
                            <option value="O-" <?php echo ($form_data['blood_group'] ?? '') === 'O-' ? 'selected' : ''; ?>>O-</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="father_name">Father's Name</label>
                        <input type="text" id="father_name" name="father_name" 
                               pattern="[a-zA-Z\s]+"
                               maxlength="50"
                               title="Father's name can only contain letters and spaces (no numbers or special characters)"
                               placeholder="Enter father's name..."
                               value="<?php echo htmlspecialchars($form_data['father_name'] ?? ''); ?>">
                        <?php if (isset($_SESSION['field_errors']['father_name'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['father_name']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="mother_name">Mother's Name</label>
                        <input type="text" id="mother_name" name="mother_name" 
                               pattern="[a-zA-Z\s]+"
                               maxlength="50"
                               title="Mother's name can only contain letters and spaces (no numbers or special characters)"
                               placeholder="Enter mother's name..."
                               value="<?php echo htmlspecialchars($form_data['mother_name'] ?? ''); ?>">
                        <?php if (isset($_SESSION['field_errors']['mother_name'])): ?>
                            <div class="invalid-feedback" style="color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($_SESSION['field_errors']['mother_name']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($form_data['address'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="profile_photo">Profile Photo</label>
                    <input type="file" id="profile_photo" name="profile_photo" accept="image/*">
                    <p style="font-size: 12px; color: #7f8c8d; margin-top: 5px;">
                        Allowed formats: JPG, PNG. Maximum size: 2MB
                    </p>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Add Student</button>
                    <a href="students.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/validation.js"></script>
    <script>
        // Initialize validation for this form
        document.addEventListener('DOMContentLoaded', function() {
            ValidationHelper.setupFormValidation('addStudentForm');
            
            // Add DOB validation and age calculation
            const dobInput = document.getElementById('date_of_birth');
            const ageDisplay = document.getElementById('age_display_add');
            
            if (dobInput && ageDisplay) {
                // Function to calculate and display age
                function calculateAndDisplayAge() {
                    const dobValue = dobInput.value;
                    if (dobValue) {
                        const dob = new Date(dobValue);
                        const today = new Date();
                        
                        let age = today.getFullYear() - dob.getFullYear();
                        const monthDiff = today.getMonth() - dob.getMonth();
                        
                        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
                            age--;
                        }
                        
                        if (age >= 0 && age <= 100) {
                            ageDisplay.textContent = `🎂 Calculated Age: ${age} years`;
                            ageDisplay.style.color = '#27ae60';
                        } else {
                            ageDisplay.textContent = 'Invalid age calculated';
                            ageDisplay.style.color = '#e74c3c';
                        }
                    } else {
                        ageDisplay.textContent = '';
                    }
                }
                
                // Calculate age on input change
                dobInput.addEventListener('change', calculateAndDisplayAge);
                dobInput.addEventListener('blur', calculateAndDisplayAge);
                
                // Calculate initial age if value exists
                if (dobInput.value) {
                    calculateAndDisplayAge();
                }
            }
        });
    </script>
    
    <?php
    require_once '../includes/footer.php';
    exit();
}

// Show students list
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total count
$total_sql = "SELECT COUNT(*) as count FROM students s JOIN users u ON s.user_id = u.id";
$total_result = getRow($conn, $total_sql);
$total_students = $total_result['count'];

// Get students with pagination
$students_sql = "SELECT s.*, u.username, u.email, c.name as class_name, c.section 
                  FROM students s 
                  JOIN users u ON s.user_id = u.id 
                  LEFT JOIN classes c ON s.class_id = c.id 
                  ORDER BY s.created_at DESC 
                  LIMIT ? OFFSET ?";
$students = getRows($conn, $students_sql, "ii", [$per_page, $offset]);

$pagination = getPagination($total_students, $per_page, $page);
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Students Management</h3>
        <a href="students.php?action=add" class="btn btn-primary">Add Student</a>
    </div>
    <div class="card-body">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Roll Number</th>
                        <th>Class</th>
                        <th>Username</th>
                        <th>Phone</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($students)): ?>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td>
                                    <?php if ($student['profile_photo'] && file_exists('../uploads/students/' . $student['profile_photo'])): ?>
                                        <img src="../uploads/students/<?php echo htmlspecialchars($student['profile_photo']); ?>" 
                                             alt="Profile" class="profile-photo">
                                    <?php else: ?>
                                        <div class="profile-photo"><?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                                <td>
                                    <?php if ($student['class_name']): ?>
                                        <?php echo htmlspecialchars($student['class_name'] . ' - ' . $student['section']); ?>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Not Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($student['username']); ?></td>
                                <td><?php echo htmlspecialchars($student['phone']); ?></td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <a href="students.php?action=edit&id=<?php echo $student['id']; ?>" 
                                           class="btn btn-sm btn-outline">Edit</a>
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to delete this student?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px; color: #7f8c8d;">
                                No students found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($pagination['total_pages'] > 1): ?>
            <div style="margin-top: 20px;">
                <?php echo generatePaginationHTML($pagination, 'students.php'); ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
