<?php
include 'includes/config.php';

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to login page with message
header("Location: index.php?message=You have been successfully logged out.&type=success");
exit;
?>