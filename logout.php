<?php
// logout.php
session_start();
session_destroy();

// Clear any cookies
setcookie('budgetbuddy_remember', '', time() - 3600, '/');

// Redirect to login with success message
header("Location: login.php?logout=success");
exit();
?>