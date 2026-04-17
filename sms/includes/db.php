<?php
// Database configuration for School Management System
// Uses MySQLi with prepared statements for security

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'school_management';

// Create database connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to UTF8
$conn->set_charset("utf8mb4");

// Function to execute prepared statements safely
function executeQuery($conn, $sql, $types = null, $params = []) {
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }
    
    if ($types && $params) {
        $stmt->bind_param($types, ...$params);
    }
    
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $stmt->close();
        return $result;
    } else {
        die("Error executing statement: " . $stmt->error);
    }
}

// Function to get single row
function getRow($conn, $sql, $types = null, $params = []) {
    $result = executeQuery($conn, $sql, $types, $params);
    return $result->fetch_assoc();
}

// Function to get multiple rows
function getRows($conn, $sql, $types = null, $params = []) {
    $result = executeQuery($conn, $sql, $types, $params);
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

// Function to insert data
function insertData($conn, $sql, $types, $params) {
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }
    
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        $inserted_id = $stmt->insert_id;
        $stmt->close();
        return $inserted_id;
    } else {
        die("Error executing statement: " . $stmt->error);
    }
}

// Function to update data
function updateData($conn, $sql, $types, $params) {
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }
    
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        return $affected_rows;
    } else {
        die("Error executing statement: " . $stmt->error);
    }
}

// Function to delete data
function deleteData($conn, $sql, $types, $params) {
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }
    
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        return $affected_rows;
    } else {
        die("Error executing statement: " . $stmt->error);
    }
}

// Start session for authentication
session_start();

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check user role
function getUserRole() {
    return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Redirect based on role
function redirectByRole() {
    $role = getUserRole();
    switch($role) {
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        case 'teacher':
            header("Location: teacher/dashboard.php");
            break;
        case 'student':
            header("Location: student/dashboard.php");
            break;
        default:
            header("Location: login.php");
    }
    exit();
}

// Get user data
function getUserData($conn, $user_id) {
    $sql = "SELECT id, username, role, email FROM users WHERE id = ?";
    return getRow($conn, $sql, "i", [$user_id]);
}


// Display success message
function showSuccess($message) {
    $_SESSION['success'] = $message;
}

// Display error message
function showError($message) {
    $_SESSION['error'] = $message;
}

// Get and clear messages
function getMessages() {
    $messages = [];
    if (isset($_SESSION['success'])) {
        $messages['success'] = $_SESSION['success'];
        unset($_SESSION['success']);
    }
    if (isset($_SESSION['error'])) {
        $messages['error'] = $_SESSION['error'];
        unset($_SESSION['error']);
    }
    return $messages;
}


// Format time
function formatTime($time) {
    return date('h:i A', strtotime($time));
}

// Generate unique filename for uploads
function generateUniqueFilename($filename) {
    $extension = pathinfo($filename, PATHINFO_EXTENSION);
    $basename = pathinfo($filename, PATHINFO_FILENAME);
    $timestamp = time();
    $random = rand(1000, 9999);
    return $basename . '_' . $timestamp . '_' . $random . '.' . $extension;
}

// Check if file is valid image
function isValidImage($file) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
    $allowed_extensions = ['jpg', 'jpeg', 'png'];
    
    $file_type = mime_content_type($file['tmp_name']);
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    return in_array($file_type, $allowed_types) && in_array($file_extension, $allowed_extensions);
}

// Check file size (max 2MB)
function isValidFileSize($file) {
    return $file['size'] <= 2 * 1024 * 1024; // 2MB
}

?>
