<?php
require_once 'config.php';

// Unset admin session variables
unset($_SESSION['admin_logged_in']);
unset($_SESSION['admin_username']);

// Redirect to main login
header('Location: login.php');
exit();
?>
