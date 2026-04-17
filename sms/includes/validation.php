<?php
// Validation functions for School Management System

/**
 * Validate name field (first name, last name, father's name, mother's name)
 * Should accept only alphabets and spaces
 * No numbers or special characters allowed
 */
function validateName($name, $field_name = 'Name') {
    if (empty($name)) {
        return "$field_name is required";
    }
    
    // Remove extra spaces and check length
    $name = trim($name);
    if (strlen($name) < 2) {
        return "$field_name must be at least 2 characters long";
    }
    
    if (strlen($name) > 50) {
        return "$field_name must not exceed 50 characters";
    }
    
    // Check if name contains only letters and spaces
    if (!preg_match('/^[a-zA-Z\s]+$/', $name)) {
        return "$field_name can only contain letters and spaces (no numbers or special characters)";
    }
    
    // Check if name starts with a letter
    if (!preg_match('/^[a-zA-Z]/', $name)) {
        return "$field_name must start with a letter";
    }
    
    return true;
}

/**
 * Validate parent name (optional but strict validation if provided)
 * Should only contain letters and spaces
 */
function validateParentName($name, $field_name = 'Parent name') {
    // Remove extra spaces and check length
    $name = trim($name);
    
    if (strlen($name) < 2) {
        return "$field_name must be at least 2 characters long";
    }
    
    if (strlen($name) > 50) {
        return "$field_name must not exceed 50 characters";
    }
    
    // Check if name contains only letters and spaces
    if (!preg_match('/^[a-zA-Z\s]+$/', $name)) {
        return "$field_name can only contain letters and spaces (no numbers, special characters, or negative values)";
    }
    
    // Check if name starts with a letter
    if (!preg_match('/^[a-zA-Z]/', $name)) {
        return "$field_name must start with a letter";
    }
    
    return true;
}

/**
 * Validate Date of Birth with comprehensive checks
 * Prevents today's date, future dates, and ensures minimum age
 */
function validateDateOfBirth($dob) {
    // Check if empty
    if (empty($dob)) {
        return 'Date of Birth is required';
    }
    
    // Validate date format
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
        return 'Invalid date format. Please use YYYY-MM-DD format';
    }
    
    // Create DateTime objects
    try {
        $dob_date = new DateTime($dob);
        $today = new DateTime();
        $today->setTime(0, 0, 0); // Set to start of day for accurate comparison
        
        // Check if date is valid (e.g., not 2023-02-30)
        $errors = DateTime::getLastErrors();
        if ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return 'Invalid date entered';
        }
        
        // Check if date is in the future
        if ($dob_date > $today) {
            return 'Date of Birth cannot be in the future';
        }
        
        // Check if date is today
        if ($dob_date == $today) {
            return 'Date of Birth cannot be today (student must be at least 1 day old)';
        }
        
        // Calculate age
        $age = calculateAgeFromDOB($dob);
        
        // Check minimum age (5 years for school)
        if ($age < 5) {
            return "Student must be at least 5 years old. Current age: $age years";
        }
        
        // Check maximum reasonable age (e.g., 100 years)
        if ($age > 100) {
            return "Invalid age: $age years. Please enter a valid date of birth";
        }
        
        return true;
        
    } catch (Exception $e) {
        return 'Invalid date entered';
    }
}

/**
 * Calculate age from date of birth
 * @param string $dob Date of birth in Y-m-d format
 * @return int Age in years
 */
function calculateAgeFromDOB($dob) {
    $dob_date = new DateTime($dob);
    $today = new DateTime();
    
    $age = $today->diff($dob_date);
    return $age->y;
}

/**
 * Get maximum allowed date for HTML input (yesterday's date)
 * @return string Date in Y-m-d format
 */
function getMaxAllowedDate() {
    $yesterday = new DateTime();
    $yesterday->modify('-1 day');
    return $yesterday->format('Y-m-d');
}

/**
 * Validate phone number
 * Should accept only digits (0-9)
 * Must be exactly 10 digits
 * No alphabets or special characters allowed
 */
function validatePhone($phone) {
    if (empty($phone)) {
        return true; // Phone is optional
    }
    
    // Remove any non-digit characters first
    $phone = preg_replace('/\D/', '', $phone);
    
    // Check if exactly 10 digits
    if (strlen($phone) !== 10) {
        return "Phone number must contain exactly 10 digits";
    }
    
    // Check if all characters are digits
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        return "Phone number can only contain digits (0-9)";
    }
    
    // Check if it's a valid Indian mobile number (starts with 6,7,8,9)
    if (!preg_match('/^[6-9]/', $phone)) {
        return "Phone number must start with 6, 7, 8, or 9";
    }
    
    return true;
}

/**
 * Validate email field
 * Must follow a valid email format
 * Should not accept invalid characters like %, #, *
 */
function validateEmail($email) {
    if (empty($email)) {
        return true; // Email is optional
    }
    
    // Check length
    if (strlen($email) > 100) {
        return "Email address must not exceed 100 characters";
    }
    
    // Basic email format validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Please enter a valid email address (e.g., user@example.com)";
    }
    
    // Check for invalid characters
    if (preg_match('/[^a-zA-Z0-9.@_\-]/', $email)) {
        return "Email address contains invalid characters. Only letters, numbers, @, ., _ and - are allowed";
    }
    
    // Check email structure more strictly
    $parts = explode('@', $email);
    if (count($parts) !== 2) {
        return "Email address must have exactly one @ symbol";
    }
    
    $local = $parts[0];
    $domain = $parts[1];
    
    // Local part validation
    if (strlen($local) < 1 || strlen($local) > 64) {
        return "Email local part is invalid";
    }
    
    if (!preg_match('/^[a-zA-Z0-9._\-]+$/', $local)) {
        return "Email local part contains invalid characters";
    }
    
    // Domain part validation
    if (strlen($domain) < 4 || strlen($domain) > 253) {
        return "Email domain is invalid";
    }
    
    if (!preg_match('/^[a-zA-Z0-9.\-]+$/', $domain)) {
        return "Email domain contains invalid characters";
    }
    
    // Check if domain has at least one dot
    if (!strpos($domain, '.')) {
        return "Email domain must contain at least one dot (.)";
    }
    
    return true;
}

/**
 * Validate username
 * Should be alphanumeric with underscores and hyphens allowed
 */
function validateUsername($username) {
    if (empty($username)) {
        return "Username is required";
    }
    
    if (strlen($username) < 3) {
        return "Username must be at least 3 characters long";
    }
    
    if (strlen($username) > 20) {
        return "Username must not exceed 20 characters";
    }
    
    if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $username)) {
        return "Username can only contain letters, numbers, underscores, and hyphens";
    }
    
    return true;
}

/**
 * Validate password
 * Should be at least 6 characters long
 */
function validatePassword($password) {
    if (empty($password)) {
        return "Password is required";
    }
    
    if (strlen($password) < 6) {
        return "Password must be at least 6 characters long";
    }
    
    if (strlen($password) > 50) {
        return "Password must not exceed 50 characters";
    }
    
    return true;
}

/**
 * Validate roll number
 * Can contain letters, numbers, and hyphens
 */
function validateRollNumber($roll_number) {
    if (empty($roll_number)) {
        return true; // Roll number is optional
    }
    
    if (strlen($roll_number) > 20) {
        return "Roll number must not exceed 20 characters";
    }
    
    if (!preg_match('/^[a-zA-Z0-9\-]+$/', $roll_number)) {
        return "Roll number can only contain letters, numbers, and hyphens";
    }
    
    return true;
}

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate form data and return errors if any
 */
function validateStudentForm($data) {
    $errors = [];
    
    // Validate required fields
    $first_name_result = validateName($data['first_name'] ?? '', 'First name');
    if ($first_name_result !== true) {
        $errors['first_name'] = $first_name_result;
    }
    
    $last_name_result = validateName($data['last_name'] ?? '', 'Last name');
    if ($last_name_result !== true) {
        $errors['last_name'] = $last_name_result;
    }
    
    $username_result = validateUsername($data['username'] ?? '');
    if ($username_result !== true) {
        $errors['username'] = $username_result;
    }
    
    $password_result = validatePassword($data['password'] ?? '');
    if ($password_result !== true) {
        $errors['password'] = $password_result;
    }
    
    // Validate parent names (optional but strict validation if provided)
    if (isset($data['father_name']) && $data['father_name'] !== '') {
        $father_name_result = validateParentName($data['father_name'], "Father's name");
        if ($father_name_result !== true) {
            $errors['father_name'] = $father_name_result;
        }
    }
    
    if (isset($data['mother_name']) && $data['mother_name'] !== '') {
        $mother_name_result = validateParentName($data['mother_name'], "Mother's name");
        if ($mother_name_result !== true) {
            $errors['mother_name'] = $mother_name_result;
        }
    }
    
    if (!empty($data['phone'])) {
        $phone_result = validatePhone($data['phone']);
        if ($phone_result !== true) {
            $errors['phone'] = $phone_result;
        }
    }
    
    if (!empty($data['email'])) {
        $email_result = validateEmail($data['email']);
        if ($email_result !== true) {
            $errors['email'] = $email_result;
        }
    }
    
    if (!empty($data['roll_number'])) {
        $roll_result = validateRollNumber($data['roll_number']);
        if ($roll_result !== true) {
            $errors['roll_number'] = $roll_result;
        }
    }
    
    // Validate date of birth
    if (!empty($data['date_of_birth'])) {
        $dob_result = validateDateOfBirth($data['date_of_birth']);
        if ($dob_result !== true) {
            $errors['date_of_birth'] = $dob_result;
        }
    }
    
    return $errors;
}

/**
 * Validate teacher form data and return errors if any
 */
function validateTeacherForm($data) {
    $errors = [];
    
    // Validate required fields
    $first_name_result = validateName($data['first_name'] ?? '', 'First name');
    if ($first_name_result !== true) {
        $errors['first_name'] = $first_name_result;
    }
    
    $last_name_result = validateName($data['last_name'] ?? '', 'Last name');
    if ($last_name_result !== true) {
        $errors['last_name'] = $last_name_result;
    }
    
    // Only validate username and password for add action
    if (isset($data['action']) && $data['action'] === 'add') {
        $username_result = validateUsername($data['username'] ?? '');
        if ($username_result !== true) {
            $errors['username'] = $username_result;
        }
        
        $password_result = validatePassword($data['password'] ?? '');
        if ($password_result !== true) {
            $errors['password'] = $password_result;
        }
    }
    
    // Validate optional fields
    if (!empty($data['phone'])) {
        $phone_result = validatePhone($data['phone']);
        if ($phone_result !== true) {
            $errors['phone'] = $phone_result;
        }
    }
    
    if (!empty($data['email'])) {
        $email_result = validateEmail($data['email']);
        if ($email_result !== true) {
            $errors['email'] = $email_result;
        }
    }
    
    // Validate qualification (optional but if provided, should be valid)
    if (!empty($data['qualification'])) {
        $qualification = trim($data['qualification']);
        if (strlen($qualification) < 2) {
            $errors['qualification'] = 'Qualification must be at least 2 characters long';
        } elseif (strlen($qualification) > 100) {
            $errors['qualification'] = 'Qualification must not exceed 100 characters';
        } elseif (!preg_match('/^[a-zA-Z0-9\s\.\,\-]+$/', $qualification)) {
            $errors['qualification'] = 'Qualification can only contain letters, numbers, spaces, dots, commas, and hyphens';
        }
    }
    
    // Validate experience (optional but if provided, should be valid)
    if (!empty($data['experience'])) {
        $experience = trim($data['experience']);
        if (strlen($experience) < 1) {
            $errors['experience'] = 'Experience cannot be empty';
        } elseif (strlen($experience) > 50) {
            $errors['experience'] = 'Experience must not exceed 50 characters';
        } elseif (!preg_match('/^[a-zA-Z0-9\s\+\-]+$/', $experience)) {
            $errors['experience'] = 'Experience can only contain letters, numbers, spaces, plus, and hyphens';
        }
    }
    
    // Validate address (optional but if provided, should be valid)
    if (!empty($data['address'])) {
        $address = trim($data['address']);
        if (strlen($address) < 5) {
            $errors['address'] = 'Address must be at least 5 characters long';
        } elseif (strlen($address) > 200) {
            $errors['address'] = 'Address must not exceed 200 characters';
        }
    }
    
    return $errors;
}

/**
 * Generate validation error message for display
 */
function getValidationErrorMessage($errors) {
    if (empty($errors)) {
        return '';
    }
    
    $error_messages = [];
    foreach ($errors as $field => $message) {
        $error_messages[] = $message;
    }
    
    return implode('<br>', $error_messages);
}

?>
