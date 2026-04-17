<?php
$page_title = 'My Profile';
require_once '../includes/header.php';

// Get student information
$student_sql = "SELECT s.*, c.name as class_name, c.section, u.username, u.email 
                FROM students s 
                LEFT JOIN classes c ON s.class_id = c.id 
                LEFT JOIN users u ON s.user_id = u.id 
                WHERE s.user_id = ?";
$student = getRow($conn, $student_sql, "i", [$_SESSION['user_id']]);

if (!$student) {
    showError('Student profile not found');
    header('Location: ../login.php');
    exit();
}

// Handle profile photo update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_photo') {
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
        if (isValidImage($_FILES['profile_photo']) && isValidFileSize($_FILES['profile_photo'])) {
            // Delete old photo if exists
            if ($student['profile_photo']) {
                $old_path = '../uploads/students/' . $student['profile_photo'];
                if (file_exists($old_path)) {
                    unlink($old_path);
                }
            }
            
            // Upload new photo
            $profile_photo = generateUniqueFilename($_FILES['profile_photo']['name']);
            $upload_path = '../uploads/students/' . $profile_photo;
            
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
                // Update database
                $sql = "UPDATE students SET profile_photo = ? WHERE id = ?";
                $result = updateData($conn, $sql, "si", [$profile_photo, $student['id']]);
                
                if ($result) {
                    showSuccess('Profile photo updated successfully');
                    // Refresh student data
                    $student = getRow($conn, $student_sql, "i", [$_SESSION['user_id']]);
                } else {
                    showError('Failed to update profile photo in database');
                }
            } else {
                showError('Failed to upload profile photo');
            }
        } else {
            showError('Invalid file. Please upload a valid image (JPG, PNG) under 2MB.');
        }
    } else {
        showError('Please select a file to upload');
    }
    
    header('Location: profile.php');
    exit();
}
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">My Profile</h3>
    </div>
    <div class="card-body">
        <div style="display: flex; flex-wrap: wrap; gap: 30px;">
            <!-- Profile Photo Section -->
            <div style="flex: 0 0 300px;">
                <div style="text-align: center;">
                    <?php 
                    $profile_photo = '';
                    if ($student['profile_photo'] && file_exists('../uploads/students/' . $student['profile_photo'])) {
                        $profile_photo = '../uploads/students/' . $student['profile_photo'];
                    }
                    
                    if ($profile_photo): ?>
                        <img src="<?php echo $profile_photo; ?>" alt="Profile" style="width: 200px; height: 200px; border-radius: 50%; object-fit: cover; margin-bottom: 20px;">
                    <?php else: ?>
                        <div class="profile-photo" style="width: 200px; height: 200px; font-size: 72px; margin: 0 auto 20px;">
                            <?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Update Profile Photo Form -->
                    <form method="POST" enctype="multipart/form-data" style="margin-bottom: 20px;">
                        <input type="hidden" name="action" value="update_photo">
                        <div class="form-group">
                            <label for="profile_photo">Update Profile Photo</label>
                            <input type="file" id="profile_photo" name="profile_photo" accept="image/*" style="margin-bottom: 10px;">
                            <p style="font-size: 12px; color: #7f8c8d;">
                                Allowed formats: JPG, PNG. Maximum size: 2MB
                            </p>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Update Photo</button>
                    </form>
                </div>
            </div>
            
            <!-- Personal Information Section -->
            <div style="flex: 1; min-width: 300px;">
                <h4 style="margin-bottom: 20px; color: #2c3e50;">Personal Information</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <strong>Full Name:</strong><br>
                        <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                    </div>
                    <div>
                        <strong>Roll Number:</strong><br>
                        <?php echo htmlspecialchars($student['roll_number']); ?>
                    </div>
                    <div>
                        <strong>Username:</strong><br>
                        <?php echo htmlspecialchars($student['username']); ?>
                    </div>
                    <div>
                        <strong>Email:</strong><br>
                        <?php echo htmlspecialchars($student['email'] ?: 'Not provided'); ?>
                    </div>
                    <div>
                        <strong>Gender:</strong><br>
                        <?php echo ucfirst($student['gender']); ?>
                    </div>
                    <div>
                        <strong>Date of Birth:</strong><br>
                        <?php echo $student['date_of_birth'] ? formatDate($student['date_of_birth']) : 'Not provided'; ?>
                    </div>
                    <div>
                        <strong>Phone:</strong><br>
                        <?php echo htmlspecialchars($student['phone'] ?: 'Not provided'); ?>
                    </div>
                    <div>
                        <strong>Address:</strong><br>
                        <?php echo htmlspecialchars($student['address'] ?: 'Not provided'); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Academic Information -->
<div class="card" style="margin-top: 30px;">
    <div class="card-header">
        <h3 class="card-title">Academic Information</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <div>
                <strong>Class:</strong><br>
                <?php if ($student['class_name']): ?>
                    <?php echo htmlspecialchars($student['class_name'] . ' - ' . $student['section']); ?>
                <?php else: ?>
                    <span class="badge badge-warning">Not Assigned</span>
                <?php endif; ?>
            </div>
            
            <div>
                <strong>Enrollment Date:</strong><br>
                <?php echo formatDate($student['created_at']); ?>
            </div>
            
            <?php
            // Get attendance statistics
            $attendance_sql = "SELECT 
                              COUNT(*) as total_days,
                              SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                              SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                              SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days
                              FROM attendance 
                              WHERE student_id = ?";
            $attendance_stats = getRow($conn, $attendance_sql, "i", [$student['id']]);
            
            $attendance_percentage = $attendance_stats['total_days'] > 0 
                ? round(($attendance_stats['present_days'] / $attendance_stats['total_days']) * 100, 1) 
                : 0;
            ?>
            
            <div>
                <strong>Overall Attendance:</strong><br>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span><?php echo $attendance_percentage; ?>%</span>
                    <div class="progress" style="width: 100px; height: 8px;">
                        <div class="progress-bar" style="width: <?php echo $attendance_percentage; ?>%; 
                            background: <?php echo $attendance_percentage >= 80 ? '#27ae60' : ($attendance_percentage >= 60 ? '#f39c12' : '#e74c3c'); ?>;">
                        </div>
                    </div>
                </div>
                <div style="font-size: 12px; color: #7f8c8d; margin-top: 5px;">
                    P: <?php echo $attendance_stats['present_days']; ?> | 
                    A: <?php echo $attendance_stats['absent_days']; ?> | 
                    L: <?php echo $attendance_stats['late_days']; ?>
                </div>
            </div>
            
            <?php
            // Get marks statistics
            $marks_sql = "SELECT 
                          COUNT(*) as total_assessments,
                          AVG((obtained_marks / max_marks) * 100) as average_percentage,
                          MAX((obtained_marks / max_marks) * 100) as highest_percentage,
                          MIN((obtained_marks / max_marks) * 100) as lowest_percentage
                          FROM marks 
                          WHERE student_id = ?";
            $marks_stats = getRow($conn, $marks_sql, "i", [$student['id']]);
            ?>
            
            <div>
                <strong>Academic Performance:</strong><br>
                <div style="font-size: 14px;">
                    <div>Average: <?php echo round($marks_stats['average_percentage'], 1); ?>%</div>
                    <div>Highest: <?php echo round($marks_stats['highest_percentage'], 1); ?>%</div>
                    <div>Assessments: <?php echo $marks_stats['total_assessments']; ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="card" style="margin-top: 30px;">
    <div class="card-header">
        <h3 class="card-title">Recent Activity</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px;">
            <!-- Recent Attendance -->
            <div>
                <h5 style="margin-bottom: 15px; color: #2c3e50;">Recent Attendance</h5>
                <?php
                $recent_attendance_sql = "SELECT a.*, c.name as class_name, c.section 
                                         FROM attendance a 
                                         JOIN classes c ON a.class_id = c.id 
                                         WHERE a.student_id = ? 
                                         ORDER BY a.date DESC 
                                         LIMIT 5";
                $recent_attendance = getRows($conn, $recent_attendance_sql, "i", [$student['id']]);
                ?>
                
                <?php if (!empty($recent_attendance)): ?>
                    <div style="font-size: 14px;">
                        <?php foreach ($recent_attendance as $att): ?>
                            <div style="padding: 8px 0; border-bottom: 1px solid #f0f0f0;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span><?php echo formatDate($att['date']); ?></span>
                                    <span class="badge badge-<?php echo $att['status'] === 'present' ? 'success' : ($att['status'] === 'absent' ? 'danger' : 'warning'); ?>">
                                        <?php echo ucfirst($att['status']); ?>
                                    </span>
                                </div>
                                <?php if ($att['remarks']): ?>
                                    <div style="font-size: 12px; color: #7f8c8d; margin-top: 3px;">
                                        <?php echo htmlspecialchars($att['remarks']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color: #7f8c8d; font-size: 14px;">No attendance records found</p>
                <?php endif; ?>
                
                <div style="margin-top: 15px;">
                    <a href="attendance.php" class="btn btn-sm btn-outline">View All Attendance</a>
                </div>
            </div>
            
            <!-- Recent Marks -->
            <div>
                <h5 style="margin-bottom: 15px; color: #2c3e50;">Recent Marks</h5>
                <?php
                $recent_marks_sql = "SELECT m.*, sub.name as subject_name,
                                    ROUND((m.obtained_marks / m.max_marks) * 100, 2) as percentage
                                    FROM marks m 
                                    JOIN subjects sub ON m.subject_id = sub.id 
                                    WHERE m.student_id = ? 
                                    ORDER BY m.created_at DESC 
                                    LIMIT 5";
                $recent_marks = getRows($conn, $recent_marks_sql, "i", [$student['id']]);
                ?>
                
                <?php if (!empty($recent_marks)): ?>
                    <div style="font-size: 14px;">
                        <?php foreach ($recent_marks as $mark): ?>
                            <div style="padding: 8px 0; border-bottom: 1px solid #f0f0f0;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span><?php echo htmlspecialchars($mark['subject_name']); ?></span>
                                    <span><?php echo $mark['percentage']; ?>%</span>
                                </div>
                                <div style="font-size: 12px; color: #7f8c8d; margin-top: 3px;">
                                    <?php echo htmlspecialchars($mark['exam_type']); ?> - 
                                    <?php echo $mark['obtained_marks']; ?>/<?php echo $mark['max_marks']; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color: #7f8c8d; font-size: 14px;">No marks recorded yet</p>
                <?php endif; ?>
                
                <div style="margin-top: 15px;">
                    <a href="marks.php" class="btn btn-sm btn-outline">View All Marks</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Account Information -->
<div class="card" style="margin-top: 30px;">
    <div class="card-header">
        <h3 class="card-title">Account Information</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <div>
                <strong>Account Type:</strong><br>
                <span class="badge badge-success">Student</span>
            </div>
            <div>
                <strong>Username:</strong><br>
                <?php echo htmlspecialchars($student['username']); ?>
            </div>
            <div>
                <strong>Email:</strong><br>
                <?php echo htmlspecialchars($student['email'] ?: 'Not provided'); ?>
            </div>
            <div>
                <strong>Account Status:</strong><br>
                <span class="badge badge-success">Active</span>
            </div>
            <div>
                <strong>Member Since:</strong><br>
                <?php echo formatDate($student['created_at']); ?>
            </div>
            <div>
                <strong>Last Login:</strong><br>
                <?php echo formatDate(date('Y-m-d H:i:s')); // This would ideally come from a last_login field ?>
            </div>
        </div>
        
        <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e1e8ed;">
            <p style="color: #7f8c8d; font-size: 14px;">
                <strong>Note:</strong> If you need to update your personal information or change your password, please contact the school administration.
            </p>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
