<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'budgetbuddy');

// App Configuration
define('APP_NAME', 'BudgetBuddy');
define('APP_URL', 'http://localhost/budgetbuddy');
define('APP_ROOT', dirname(dirname(__FILE__)));

// Email Configuration (for Gmail)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password'); // Use App Password, not regular password

// Security
define('SECRET_KEY', 'your-secret-key-here');
?>