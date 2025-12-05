<?php
// functions.php - Helper functions

// Send email function (for password reset)
function sendPasswordResetEmail($to, $subject, $body) {
    // In production, use PHPMailer or similar
    // For demo purposes, we'll just return true
    
    // Example with PHPMailer (commented out):
    /*
    require 'PHPMailer/PHPMailer.php';
    require 'PHPMailer/SMTP.php';
    
    $mail = new PHPMailer\PHPMailer\PHPMailer();
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'your-email@gmail.com';
    $mail->Password = 'your-app-password';
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;
    
    $mail->setFrom('noreply@budgetbuddy.com', 'BudgetBuddy');
    $mail->addAddress($to);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $body;
    
    return $mail->send();
    */
    
    return true; // For demo
}

// Generate random token
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Validate token expiry
function isTokenExpired($expiry_time) {
    $current_time = date('Y-m-d H:i:s');
    return strtotime($current_time) > strtotime($expiry_time);
}

// Format currency (FCFA)
function formatCurrency($amount) {
    return number_format($amount, 0, '.', ',') . ' FCFA';
}

// Get user type label
function getUserTypeLabel($type) {
    $labels = [
        'youth' => 'Youth (13-17)',
        'student' => 'Student (18-24)',
        'adult' => 'Adult (25+)'
    ];
    
    return $labels[$type] ?? 'Unknown';
}

// Get greeting based on time
function getGreeting() {
    $hour = date('H');
    
    if ($hour < 12) {
        return 'Good morning';
    } elseif ($hour < 18) {
        return 'Good afternoon';
    } else {
        return 'Good evening';
    }
}
?>