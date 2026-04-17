<?php
require_once 'db.php';
require_once 'functions.php';

// Check if user is logged in
requireLogin();

// Get user data
$user = getUserData($conn, $_SESSION['user_id']);
$role = getUserRole();

// Get unread notifications count
$unread_count = getUnreadAnnouncementsCount($conn, $_SESSION['user_id'], $role);

// Get user profile photo
$profile_photo = '';
$profile_name = strtoupper(substr($user['username'], 0, 2));

if ($role === 'student') {
    $student_sql = "SELECT profile_photo FROM students WHERE user_id = ?";
    $student = getRow($conn, $student_sql, "i", [$_SESSION['user_id']]);
    if ($student && $student['profile_photo']) {
        $profile_photo = '../uploads/students/' . $student['profile_photo'];
    }
} elseif ($role === 'teacher') {
    $teacher_sql = "SELECT profile_photo FROM teachers WHERE user_id = ?";
    $teacher = getRow($conn, $teacher_sql, "i", [$_SESSION['user_id']]);
    if ($teacher && $teacher['profile_photo']) {
        $profile_photo = '../uploads/students/' . $teacher['profile_photo']; // Using same folder for simplicity
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'School Management System'; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/validation.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>School Management</h2>
            </div>
            
            <nav class="sidebar-menu">
                <ul>
                    <?php if ($role === 'admin'): ?>
                        <li>
                            <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                                <span class="icon">📊</span>
                                Dashboard
                            </a>
                        </li>
                        <li>
                            <a href="students.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'students.php' ? 'active' : ''; ?>">
                                <span class="icon">👥</span>
                                Students
                            </a>
                        </li>
                        <li>
                            <a href="teachers.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'teachers.php' ? 'active' : ''; ?>">
                                <span class="icon">👨‍🏫</span>
                                Teachers
                            </a>
                        </li>
                        <li>
                            <a href="classes.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'classes.php' ? 'active' : ''; ?>">
                                <span class="icon">🏫</span>
                                Classes
                            </a>
                        </li>
                        <li>
                            <a href="subjects.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'subjects.php' ? 'active' : ''; ?>">
                                <span class="icon">📚</span>
                                Subjects
                            </a>
                        </li>
                        <li>
                            <a href="attendance.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'attendance.php' ? 'active' : ''; ?>">
                                <span class="icon">📋</span>
                                Attendance
                            </a>
                        </li>
                        <li>
                            <a href="marks.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'marks.php' ? 'active' : ''; ?>">
                                <span class="icon">📝</span>
                                Marks
                            </a>
                        </li>
                        <li>
                            <a href="announcements.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'announcements.php' ? 'active' : ''; ?>">
                                <span class="icon">📢</span>
                                Announcements
                            </a>
                        </li>
                        <li>
                            <a href="users.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">
                                <span class="icon">👤</span>
                                Users
                            </a>
                        </li>
                        
                    <?php elseif ($role === 'teacher'): ?>
                        <li>
                            <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                                <span class="icon">📊</span>
                                Dashboard
                            </a>
                        </li>
                        <li>
                            <a href="my_classes.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'my_classes.php' ? 'active' : ''; ?>">
                                <span class="icon">🏫</span>
                                My Classes
                            </a>
                        </li>
                        <li>
                            <a href="attendance.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'attendance.php' ? 'active' : ''; ?>">
                                <span class="icon">📋</span>
                                Mark Attendance
                            </a>
                        </li>
                        <li>
                            <a href="marks.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'marks.php' ? 'active' : ''; ?>">
                                <span class="icon">📝</span>
                                Enter Marks
                            </a>
                        </li>
                        <li>
                            <a href="students.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'students.php' ? 'active' : ''; ?>">
                                <span class="icon">👥</span>
                                Students
                            </a>
                        </li>
                        <li>
                            <a href="announcements.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'announcements.php' ? 'active' : ''; ?>">
                                <span class="icon">📢</span>
                                Announcements
                            </a>
                        </li>
                        
                    <?php elseif ($role === 'student'): ?>
                        <li>
                            <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                                <span class="icon">📊</span>
                                Dashboard
                            </a>
                        </li>
                        <li>
                            <a href="profile.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : ''; ?>">
                                <span class="icon">👤</span>
                                My Profile
                            </a>
                        </li>
                        <li>
                            <a href="attendance.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'attendance.php' ? 'active' : ''; ?>">
                                <span class="icon">📋</span>
                                Attendance
                            </a>
                        </li>
                        <li>
                            <a href="marks.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'marks.php' ? 'active' : ''; ?>">
                                <span class="icon">📝</span>
                                Marks & Results
                            </a>
                        </li>
                        <li>
                            <a href="announcements.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'announcements.php' ? 'active' : ''; ?>">
                                <span class="icon">📢</span>
                                Announcements
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </aside>

        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <button class="mobile-menu-toggle" id="mobileMenuToggle">☰</button>
                    <h1><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'Dashboard'; ?></h1>
                </div>
                
                <div class="header-right">
                    <!-- Notifications -->
                    <div class="notification-bell" onclick="toggleNotifications()">
                        <span class="icon">🔔</span>
                        <?php if ($unread_count > 0): ?>
                            <span class="notification-badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- User Profile -->
                    <div class="user-profile" onclick="toggleUserMenu()">
                        <?php if ($profile_photo && file_exists($profile_photo)): ?>
                            <img src="<?php echo $profile_photo; ?>" alt="Profile" class="profile-photo">
                        <?php else: ?>
                            <div class="profile-photo"><?php echo $profile_name; ?></div>
                        <?php endif; ?>
                        
                        <div class="user-info">
                            <div class="user-name"><?php echo htmlspecialchars($user['username']); ?></div>
                            <div class="user-role"><?php echo htmlspecialchars($role); ?></div>
                        </div>
                    </div>
                    
                    <!-- User Menu (Hidden by default) -->
                    <div class="user-menu" id="userMenu" style="display: none; position: absolute; right: 20px; top: 70px; background: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); min-width: 200px; z-index: 1000;">
                        <a href="../logout.php" style="display: block; padding: 12px 20px; color: #2c3e50; text-decoration: none; border-bottom: 1px solid #e1e8ed;">
                            <span class="icon">🚪</span> Logout
                        </a>
                    </div>
                </div>
            </header>

            <!-- Content Area -->
            <div class="content">
                <?php
                // Display messages
                $messages = getMessages();
                if (!empty($messages)):
                    foreach ($messages as $type => $message):
                        ?>
                        <div class="alert alert-<?php echo $type; ?>">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                        <?php
                    endforeach;
                endif;
                ?>
