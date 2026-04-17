<?php
require_once 'includes/db.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    redirectByRole();
}

// If not logged in, redirect to login page
header("Location: login.php");
exit();
?>
