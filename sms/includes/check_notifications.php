<?php
require_once 'db.php';
require_once 'functions.php';

// Check if user is logged in
requireLogin();

$role = getUserRole();
$unread_count = getUnreadAnnouncementsCount($conn, $_SESSION['user_id'], $role);

echo json_encode([
    'unread_count' => $unread_count
]);
?>
