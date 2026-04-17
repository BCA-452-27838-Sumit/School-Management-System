<?php
require_once 'db.php';
require_once 'functions.php';

// Check if user is logged in
requireLogin();

$announcement_id = $_GET['id'] ?? 0;

if ($announcement_id) {
    $sql = "SELECT a.*, c.name as class_name 
            FROM announcements a 
            LEFT JOIN classes c ON a.target_class_id = c.id 
            WHERE a.id = ? AND a.status = 'active'";
    
    $announcement = getRow($conn, $sql, "i", [$announcement_id]);
    
    if ($announcement) {
        // Mark as read
        markAnnouncementAsRead($conn, $announcement_id, $_SESSION['user_id']);
        
        // Format the announcement data
        $announcement['created_at'] = formatDate($announcement['created_at']);
        
        echo json_encode([
            'success' => true,
            'announcement' => $announcement
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Announcement not found'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid announcement ID'
    ]);
}
?>
