<?php
/**
 * School Management System - Database Schema
 * Updated: April 2026
 * Version: 2.0
 * 
 * This file contains the complete database schema for the School Management System
 * including all tables, relationships, indexes, and initial data.
 */

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'school_management';

// Create connection
$conn = new mysqli($host, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS $database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully or already exists<br>";
} else {
    echo "Error creating database: " . $conn->error . "<br>";
}

// Select database
$conn->select_db($database);

// Drop existing tables (for fresh installation)
$tables = [
    'attendance',
    'marks', 
    'announcements',
    'announcement_reads',
    'students',
    'teachers',
    'classes',
    'subjects',
    'users'
];

foreach ($tables as $table) {
    $sql = "DROP TABLE IF EXISTS $table";
    $conn->query($sql);
}

// Create tables
echo "<h3>Creating database tables...</h3>";

// 1. Users Table
$sql = "CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE,
    role ENUM('admin', 'teacher', 'student') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB";

if ($conn->query($sql) === TRUE) {
    echo "✅ Users table created successfully<br>";
} else {
    echo "❌ Error creating users table: " . $conn->error . "<br>";
}

// 2. Classes Table
$sql = "CREATE TABLE classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    section VARCHAR(10),
    teacher_id INT,
    capacity INT DEFAULT 40,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name_section (name, section),
    INDEX idx_teacher_id (teacher_id)
) ENGINE=InnoDB";

if ($conn->query($sql) === TRUE) {
    echo "✅ Classes table created successfully<br>";
} else {
    echo "❌ Error creating classes table: " . $conn->error . "<br>";
}

// 3. Subjects Table
$sql = "CREATE TABLE subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) UNIQUE,
    description TEXT,
    credits INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_code (code)
) ENGINE=InnoDB";

if ($conn->query($sql) === TRUE) {
    echo "✅ Subjects table created successfully<br>";
} else {
    echo "❌ Error creating subjects table: " . $conn->error . "<br>";
}

// 4. Teachers Table
$sql = "CREATE TABLE teachers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    employee_id VARCHAR(20) UNIQUE,
    phone VARCHAR(20),
    address TEXT,
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    blood_group VARCHAR(10),
    qualification TEXT,
    experience INT DEFAULT 0,
    profile_photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_employee_id (employee_id),
    INDEX idx_name (last_name, first_name)
) ENGINE=InnoDB";

if ($conn->query($sql) === TRUE) {
    echo "✅ Teachers table created successfully<br>";
} else {
    echo "❌ Error creating teachers table: " . $conn->error . "<br>";
}

// 5. Students Table
$sql = "CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    roll_number VARCHAR(20) UNIQUE,
    class_id INT,
    phone VARCHAR(20),
    address TEXT,
    date_of_birth DATE,
    age INT,
    gender ENUM('male', 'female', 'other'),
    blood_group VARCHAR(10),
    father_name VARCHAR(100),
    mother_name VARCHAR(100),
    profile_photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
    INDEX idx_roll_number (roll_number),
    INDEX idx_class_id (class_id),
    INDEX idx_name (last_name, first_name)
) ENGINE=InnoDB";

if ($conn->query($sql) === TRUE) {
    echo "✅ Students table created successfully<br>";
} else {
    echo "❌ Error creating students table: " . $conn->error . "<br>";
}

// 6. Attendance Table
$sql = "CREATE TABLE attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('present', 'absent', 'late', 'excused') NOT NULL,
    remarks TEXT,
    marked_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by) REFERENCES users(id),
    UNIQUE KEY unique_student_date (student_id, date),
    INDEX idx_date (date),
    INDEX idx_student_date (student_id, date)
) ENGINE=InnoDB";

if ($conn->query($sql) === TRUE) {
    echo "✅ Attendance table created successfully<br>";
} else {
    echo "❌ Error creating attendance table: " . $conn->error . "<br>";
}

// 7. Marks Table
$sql = "CREATE TABLE marks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    marks DECIMAL(5,2) NOT NULL,
    max_marks DECIMAL(5,2) NOT NULL,
    exam_type ENUM('quiz', 'midterm', 'final', 'assignment') NOT NULL,
    semester VARCHAR(20),
    graded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (graded_by) REFERENCES users(id),
    INDEX idx_student_subject (student_id, subject_id),
    INDEX idx_exam_type (exam_type)
) ENGINE=InnoDB";

if ($conn->query($sql) === TRUE) {
    echo "✅ Marks table created successfully<br>";
} else {
    echo "❌ Error creating marks table: " . $conn->error . "<br>";
}

// 8. Announcements Table
$sql = "CREATE TABLE announcements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    type ENUM('general', 'urgent', 'academic', 'event') DEFAULT 'general',
    target_audience ENUM('all', 'students', 'teachers', 'admin') DEFAULT 'all',
    posted_by INT NOT NULL,
    status ENUM('active', 'expired') DEFAULT 'active',
    expires_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by) REFERENCES users(id),
    INDEX idx_type (type),
    INDEX idx_target_audience (target_audience),
    INDEX idx_status (status)
) ENGINE=InnoDB";

if ($conn->query($sql) === TRUE) {
    echo "✅ Announcements table created successfully<br>";
} else {
    echo "❌ Error creating announcements table: " . $conn->error . "<br>";
}

// 9. Announcement Reads Table
$sql = "CREATE TABLE announcement_reads (
    id INT PRIMARY KEY AUTO_INCREMENT,
    announcement_id INT NOT NULL,
    user_id INT NOT NULL,
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_announcement_user (announcement_id, user_id),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB";

if ($conn->query($sql) === TRUE) {
    echo "✅ Announcement reads table created successfully<br>";
} else {
    echo "❌ Error creating announcement reads table: " . $conn->error . "<br>";
}

// Add foreign key constraints
echo "<h3>Adding foreign key constraints...</h3>";

// Classes to Teachers
$sql = "ALTER TABLE classes 
        ADD CONSTRAINT fk_classes_teacher_id 
        FOREIGN KEY (teacher_id) REFERENCES teachers(id) 
        ON DELETE SET NULL";

if ($conn->query($sql) === TRUE) {
    echo "✅ Classes-Teachers foreign key added<br>";
} else {
    echo "❌ Error adding Classes-Teachers foreign key: " . $conn->error . "<br>";
}

// Add check constraints
echo "<h3>Adding check constraints...</h3>";

// Student age constraint
$sql = "ALTER TABLE students 
        ADD CONSTRAINT chk_students_age 
        CHECK (age >= 3 AND age <= 100)";

if ($conn->query($sql) === TRUE) {
    echo "✅ Student age check constraint added<br>";
} else {
    echo "❌ Error adding student age constraint: " . $conn->error . "<br>";
}

// Marks range constraint
$sql = "ALTER TABLE marks 
        ADD CONSTRAINT chk_marks_range 
        CHECK (marks >= 0 AND marks <= max_marks)";

if ($conn->query($sql) === TRUE) {
    echo "✅ Marks range check constraint added<br>";
} else {
    echo "❌ Error adding marks range constraint: " . $conn->error . "<br>";
}

// Create triggers
echo "<h3>Creating triggers...</h3>";

// Age calculation trigger for students
$sql = "DELIMITER //
        CREATE TRIGGER update_student_age 
        BEFORE INSERT ON students
        FOR EACH ROW
        BEGIN
            IF NEW.date_of_birth IS NOT NULL THEN
                SET NEW.age = TIMESTAMPDIFF(YEAR, NEW.date_of_birth, CURDATE());
            END IF;
        END //
        
        CREATE TRIGGER update_student_age_on_update 
        BEFORE UPDATE ON students
        FOR EACH ROW
        BEGIN
            IF NEW.date_of_birth IS NOT NULL THEN
                SET NEW.age = TIMESTAMPDIFF(YEAR, NEW.date_of_birth, CURDATE());
            END IF;
        END //
        DELIMITER ;";

if ($conn->multi_query($sql)) {
    echo "✅ Student age triggers created<br>";
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
} else {
    echo "❌ Error creating triggers: " . $conn->error . "<br>";
}

// Create views
echo "<h3>Creating views...</h3>";

// Student details view
$sql = "CREATE VIEW student_details AS
        SELECT 
            s.id, s.first_name, s.last_name, s.roll_number, 
            s.age, s.gender, s.phone, s.address,
            c.name as class_name, c.section,
            u.username, u.email, u.status as user_status
        FROM students s
        LEFT JOIN classes c ON s.class_id = c.id
        LEFT JOIN users u ON s.user_id = u.id";

if ($conn->query($sql) === TRUE) {
    echo "✅ Student details view created<br>";
} else {
    echo "❌ Error creating student details view: " . $conn->error . "<br>";
}

// Teacher details view
$sql = "CREATE VIEW teacher_details AS
        SELECT 
            t.id, t.first_name, t.last_name, t.employee_id,
            t.qualification, t.experience, t.phone, t.address,
            u.username, u.email, u.status as user_status
        FROM teachers t
        LEFT JOIN users u ON t.user_id = u.id";

if ($conn->query($sql) === TRUE) {
    echo "✅ Teacher details view created<br>";
} else {
    echo "❌ Error creating teacher details view: " . $conn->error . "<br>";
}

// Class summary view
$sql = "CREATE VIEW class_summary AS
        SELECT 
            c.id, c.name, c.section, c.capacity,
            t.first_name as teacher_name, t.last_name as teacher_last_name,
            COUNT(s.id) as student_count
        FROM classes c
        LEFT JOIN teachers t ON c.teacher_id = t.id
        LEFT JOIN students s ON c.id = s.class_id
        GROUP BY c.id, c.name, c.section, c.capacity, t.first_name, t.last_name";

if ($conn->query($sql) === TRUE) {
    echo "✅ Class summary view created<br>";
} else {
    echo "❌ Error creating class summary view: " . $conn->error . "<br>";
}

// Insert initial data
echo "<h3>Inserting initial data...</h3>";

// Default admin user
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$sql = "INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssss", $username, $password, $email, $role);

$username = 'admin';
$password = $admin_password;
$email = 'admin@school.com';
$role = 'admin';

if ($stmt->execute()) {
    echo "✅ Default admin user created (Username: admin, Password: admin123)<br>";
} else {
    echo "❌ Error creating admin user: " . $stmt->error . "<br>";
}

// Default classes
$classes = [
    ['Class 1', 'A'],
    ['Class 1', 'B'],
    ['Class 2', 'A'],
    ['Class 2', 'B'],
    ['Class 3', 'A'],
    ['Class 3', 'B'],
    ['Class 4', 'A'],
    ['Class 4', 'B'],
    ['Class 5', 'A'],
    ['Class 5', 'B']
];

$sql = "INSERT INTO classes (name, section) VALUES (?, ?)";
$stmt = $conn->prepare($sql);

foreach ($classes as $class) {
    $stmt->bind_param("ss", $class[0], $class[1]);
    $stmt->execute();
}
echo "✅ Default classes created<br>";

// Default subjects
$subjects = [
    ['Mathematics', 'MATH101', 'Mathematics for primary classes', 5],
    ['English', 'ENG101', 'English language and literature', 4],
    ['Science', 'SCI101', 'General science', 4],
    ['Social Studies', 'SOC101', 'History and geography', 3],
    ['Computer Science', 'CS101', 'Introduction to computers', 2],
    ['Physical Education', 'PE101', 'Sports and physical activities', 1]
];

$sql = "INSERT INTO subjects (name, code, description, credits) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);

foreach ($subjects as $subject) {
    $stmt->bind_param("sssi", $subject[0], $subject[1], $subject[2], $subject[3]);
    $stmt->execute();
}
echo "✅ Default subjects created<br>";

// Create stored procedures
echo "<h3>Creating stored procedures...</h3>";

$sql = "DELIMITER //
        CREATE PROCEDURE GetStudentAttendance(IN student_id INT, IN start_date DATE, IN end_date DATE)
        BEGIN
            SELECT 
                a.date, a.status, a.remarks,
                CASE a.status 
                    WHEN 'present' THEN 1 
                    WHEN 'absent' THEN 0 
                    WHEN 'late' THEN 0.5 
                    ELSE 0 
                END as attendance_points
            FROM attendance a
            WHERE a.student_id = student_id 
            AND a.date BETWEEN start_date AND end_date
            ORDER BY a.date;
        END //
        
        CREATE PROCEDURE GetStudentMarks(IN student_id INT, IN semester VARCHAR(20))
        BEGIN
            SELECT 
                s.name as subject_name, s.code as subject_code,
                m.marks, m.max_marks, m.exam_type,
                ROUND((m.marks / m.max_marks) * 100, 2) as percentage
            FROM marks m
            JOIN subjects s ON m.subject_id = s.id
            WHERE m.student_id = student_id 
            AND (m.semester = semester OR semester IS NULL)
            ORDER BY s.name, m.exam_type;
        END //
        DELIMITER ;";

if ($conn->multi_query($sql)) {
    echo "✅ Stored procedures created<br>";
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
} else {
    echo "❌ Error creating stored procedures: " . $conn->error . "<br>";
}

echo "<h3>✅ Database setup completed successfully!</h3>";
echo "<p><strong>Default Login:</strong></p>";
echo "<ul>";
echo "<li>Username: admin</li>";
echo "<li>Password: admin123</li>";
echo "</ul>";
echo "<p><strong>Database:</strong> $database</p>";
echo "<p><strong>Tables Created:</strong> " . implode(', ', $tables) . "</p>";

$conn->close();
?>
