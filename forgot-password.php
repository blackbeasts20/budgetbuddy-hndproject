<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$message = '';
$message_type = ''; // success or error
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = clean_input($_POST['email']);
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address";
        $message_type = 'error';
    } else {
        // Check if email exists in database
        $stmt = $conn->prepare("SELECT id, email, full_name FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            // For security, don't reveal if email exists or not
            $message = "If an account exists with this email, you will receive a password reset link shortly.";
            $message_type = 'success';
        } else {
            $user = $result->fetch_assoc();
            
            // Generate unique reset token
            $reset_token = bin2hex(random_bytes(32));
            $expiry_time = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store token in database
            $update_stmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
            $update_stmt->bind_param("ssi", $reset_token, $expiry_time, $user['id']);
            
            if ($update_stmt->execute()) {
                // Create reset link
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/budgetbuddy/reset-password.php?token=" . $reset_token;
                
                // Prepare email (In real app, you would send via PHPMailer)
                $subject = "Password Reset Request - BudgetBuddy";
                $body = "
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: linear-gradient(135deg, #0055A4, #00C9B1); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
                        .btn { display: inline-block; background: #FF6B35; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold; }
                        .footer { text-align: center; margin-top: 20px; color: #6c757d; font-size: 12px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>BudgetBuddy</h1>
                            <p>Password Reset Request</p>
                        </div>
                        <div class='content'>
                            <h2>Hello {$user['full_name']},</h2>
                            <p>You recently requested to reset your password for your BudgetBuddy account.</p>
                            <p>Click the button below to reset your password:</p>
                            <p style='text-align: center; margin: 30px 0;'>
                                <a href='{$reset_link}' class='btn'>Reset Password</a>
                            </p>
                            <p>If you didn't request this, please ignore this email. Your password will remain unchanged.</p>
                            <p><strong>Note:</strong> This link will expire in 1 hour for security reasons.</p>
                            <hr>
                            <p>If the button doesn't work, copy and paste this link into your browser:</p>
                            <p style='background: #e9ecef; padding: 10px; border-radius: 5px; word-break: break-all;'>
                                {$reset_link}
                            </p>
                        </div>
                        <div class='footer'>
                            <p>© 2024 BudgetBuddy. All rights reserved.</p>
                            <p>This is an automated message, please do not reply to this email.</p>
                        </div>
                    </div>
                </body>
                </html>
                ";
                
                // For HND demonstration, we'll show the link instead of sending email
                // In production, use PHPMailer to send actual email
                
                $message = "Password reset link has been generated. For demonstration purposes:<br><br>
                           <strong>Reset Link:</strong> <code style='background: #f8f9fa; padding: 5px 10px; border-radius: 5px;'>$reset_link</code><br><br>
                           <small>In the actual application, this would be sent to your email via Gmail SMTP.</small>";
                $message_type = 'success';
                
                // Store token in session for demo purposes
                $_SESSION['demo_reset_token'] = $reset_token;
                $_SESSION['demo_reset_email'] = $email;
                
            } else {
                $message = "An error occurred. Please try again.";
                $message_type = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - BudgetBuddy</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Nunito:wght@400;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Forgot Password Page Specific Styles */
        .forgot-hero {
            min-height: 100vh;
            background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
            display: flex;
            align-items: center;
            padding: 2rem 0;
        }
        
        .forgot-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .forgot-left {
            padding: 2rem;
        }
        
        .forgot-left h1 {
            font-size: 3rem;
            color: var(--primary-blue);
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .forgot-left .highlight {
            color: var(--primary-orange);
            background: linear-gradient(135deg, var(--primary-orange), var(--pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .forgot-left p {
            font-size: 1.1rem;
            color: var(--dark-gray);
            margin-bottom: 2rem;
        }
        
        .security-features {
            margin-top: 2rem;
        }
        
        .security-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.8);
            border-radius: var(--border-radius);
            transition: var(--transition);
        }
        
        .security-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-light);
        }
        
        .security-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-blue));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }
        
        /* Form Styles */
        .forgot-form-container {
            background: var(--white);
            padding: 3rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-medium);
            animation: slideIn 0.5s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .form-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .form-header h2 {
            color: var(--primary-blue);
            margin-bottom: 0.5rem;
        }
        
        .form-header p {
            color: var(--dark-gray);
        }
        
        .form-header .icon-large {
            font-size: 4rem;
            color: var(--primary-orange);
            margin-bottom: 1rem;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            color: var(--primary-blue);
            font-weight: 500;
        }
        
        .form-label i {
            color: var(--primary-orange);
        }
        
        .form-input {
            width: 100%;
            padding: 1rem;
            border: 2px solid var(--medium-gray);
            border-radius: var(--border-radius);
            font-family: 'Nunito', sans-serif;
            font-size: 1rem;
            transition: var(--transition);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(0, 201, 177, 0.1);
            transform: scale(1.02);
        }
        
        .form-input::placeholder {
            color: var(--gray-medium);
        }
        
        /* Message Styles */
        .message-container {
            margin-bottom: 2rem;
            animation: slideDown 0.5s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .message {
            padding: 1.5rem;
            border-radius: var(--border-radius);
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            animation: slideDown 0.5s ease-out;
        }
        
        .message-success {
            background: linear-gradient(135deg, rgba(6, 214, 160, 0.1), rgba(17, 138, 178, 0.1));
            border-left: 4px solid var(--primary-green);
            color: #00695C;
        }
        
        .message-error {
            background: linear-gradient(135deg, rgba(239, 71, 111, 0.1), rgba(255, 107, 53, 0.1));
            border-left: 4px solid var(--pink);
            color: #B71C1C;
        }
        
        .message-icon {
            font-size: 1.5rem;
            flex-shrink: 0;
        }
        
        .message-content h4 {
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .message-content p {
            margin: 0;
            line-height: 1.6;
        }
        
        .message-content code {
            background: rgba(0, 0, 0, 0.05);
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            word-break: break-all;
            display: inline-block;
            margin: 5px 0;
        }
        
        /* Button Styles */
        .btn-reset {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-green));
            color: white;
            border: none;
            border-radius: var(--border-radius);
            font-family: 'Poppins', sans-serif;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
            background: linear-gradient(135deg, var(--primary-green), var(--primary-blue));
        }
        
        .btn-reset:active {
            transform: translateY(0);
        }
        
        /* Back to Login */
        .back-links {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--medium-gray);
        }
        
        .back-links p {
            color: var(--dark-gray);
            margin-bottom: 0.5rem;
        }
        
        .back-links a {
            color: var(--primary-orange);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .back-links a:hover {
            color: var(--primary-blue);
            text-decoration: underline;
        }
        
        /* Demo Info */
        .demo-info {
            background: var(--light-gray);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin-top: 2rem;
            border-left: 4px solid var(--yellow);
        }
        
        .demo-info h4 {
            color: var(--primary-blue);
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .demo-info p {
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            color: var(--dark-gray);
        }
        
        .demo-info strong {
            color: var(--primary-orange);
        }
        
        /* Steps */
        .steps {
            display: flex;
            justify-content: space-between;
            margin: 2rem 0;
            position: relative;
        }
        
        .steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 10%;
            right: 10%;
            height: 2px;
            background: var(--medium-gray);
            z-index: 1;
        }
        
        .step {
            text-align: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            background: var(--white);
            border: 2px solid var(--medium-gray);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.5rem;
            font-weight: bold;
            color: var(--dark-gray);
            transition: var(--transition);
        }
        
        .step.active .step-number {
            background: var(--primary-green);
            border-color: var(--primary-green);
            color: white;
            transform: scale(1.1);
        }
        
        .step-label {
            font-size: 0.9rem;
            color: var(--dark-gray);
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .forgot-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .forgot-left {
                text-align: center;
            }
            
            .forgot-left h1 {
                font-size: 2.5rem;
            }
            
            .steps {
                flex-direction: column;
                gap: 1rem;
            }
            
            .steps::before {
                display: none;
            }
        }
        
        @media (max-width: 576px) {
            .forgot-form-container {
                padding: 2rem;
            }
            
            .forgot-left h1 {
                font-size: 2rem;
            }
            
            .form-header .icon-large {
                font-size: 3rem;
            }
        }
    </style>
</head>
<body class="forgot-page">
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <i class="fas fa-piggy-bank"></i>
                <h1>BudgetBuddy</h1>
            </div>
            <div class="nav-links">
                <a href="index.php"><i class="fas fa-home"></i> Home</a>
                <a href="login.php" class="btn-primary">Login</a>
                <a href="register.php" class="btn-outline">Sign Up</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <section class="forgot-hero">
        <div class="forgot-container">
            <!-- Left Side: Information -->
            <div class="forgot-left">
                <h1>Reset Your <span class="highlight">Password</span> 🔐</h1>
                <p>Don't worry! Enter your email address and we'll send you a link to reset your password.</p>
                
                <div class="security-features">
                    <div class="security-item">
                        <div class="security-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div>
                            <h4>Secure Process</h4>
                            <p>Reset links expire after 1 hour for security</p>
                        </div>
                    </div>
                    
                    <div class="security-item">
                        <div class="security-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <h4>Email Verification</h4>
                            <p>Link sent to your registered email address</p>
                        </div>
                    </div>
                    
                    <div class="security-item">
                        <div class="security-icon">
                            <i class="fas fa-lock"></i>
                        </div>
                        <div>
                            <h4>Privacy Protected</h4>
                            <p>We never share your personal information</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side: Reset Form -->
            <div class="forgot-form-container">
                <div class="form-header">
                    <div class="icon-large">
                        <i class="fas fa-key"></i>
                    </div>
                    <h2>Forgot Password?</h2>
                    <p>Enter your email to reset your password</p>
                </div>

                <!-- Steps Indicator -->
                <div class="steps">
                    <div class="step active">
                        <div class="step-number">1</div>
                        <div class="step-label">Enter Email</div>
                    </div>
                    <div class="step <?php echo $message_type == 'success' ? 'active' : ''; ?>">
                        <div class="step-number">2</div>
                        <div class="step-label">Check Email</div>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <div class="step-label">Reset Password</div>
                    </div>
                </div>

                <!-- Message Display -->
                <?php if ($message): ?>
                    <div class="message-container">
                        <div class="message message-<?php echo $message_type; ?>">
                            <div class="message-icon">
                                <?php if ($message_type == 'success'): ?>
                                    <i class="fas fa-check-circle"></i>
                                <?php else: ?>
                                    <i class="fas fa-exclamation-circle"></i>
                                <?php endif; ?>
                            </div>
                            <div class="message-content">
                                <h4>
                                    <?php echo $message_type == 'success' ? 'Success!' : 'Attention!'; ?>
                                </h4>
                                <p><?php echo $message; ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Reset Form -->
                <?php if ($message_type !== 'success'): ?>
                    <form method="POST" action="" id="forgotForm">
                        <div class="form-group">
                            <label class="form-label" for="email">
                                <i class="fas fa-envelope"></i> Email Address
                            </label>
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   class="form-input" 
                                   placeholder="your@email.com"
                                   value="<?php echo htmlspecialchars($email); ?>"
                                   required
                                   autofocus>
                        </div>

                        <button type="submit" class="btn-reset" id="submitBtn">
                            <i class="fas fa-paper-plane"></i> Send Reset Link
                        </button>
                    </form>
                <?php endif; ?>

                <div class="back-links">
                    <?php if ($message_type == 'success'): ?>
                        <p>Didn't receive the email? <a href="#" id="resendLink">Click here to resend</a></p>
                    <?php endif; ?>
                    <p><a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a></p>
                </div>

                <!-- Demo Information -->
                <div class="demo-info">
                    <h4><i class="fas fa-info-circle"></i> For HND Demonstration</h4>
                    <p><strong>How it works:</strong></p>
                    <p>1. Enter any email (real or test)</p>
                    <p>2. System generates a reset token</p>
                    <p>3. Reset link is displayed on screen (in real app, sent via Gmail)</p>
                    <p>4. Click the link to go to reset password page</p>
                    <?php if (isset($_SESSION['demo_reset_token'])): ?>
                        <p><strong>Current demo token:</strong> <?php echo substr($_SESSION['demo_reset_token'], 0, 20); ?>...</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-logo">
                    <i class="fas fa-piggy-bank"></i>
                    <h2>BudgetBuddy</h2>
                    <p>Your smart finance companion</p>
                </div>
                <div class="footer-links">
                    <a href="index.php">Home</a>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                </div>
            </div>
            <p class="copyright">© 2024 BudgetBuddy. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Form Validation
        document.getElementById('forgotForm')?.addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const submitBtn = document.getElementById('submitBtn');
            
            if (!email) {
                e.preventDefault();
                
                // Add shake animation
                const input = document.getElementById('email');
                input.style.borderColor = '#EF476F';
                input.classList.add('shake');
                
                setTimeout(() => {
                    input.classList.remove('shake');
                }, 500);
                
                // Show error message
                if (!document.querySelector('.message-error')) {
                    const messageDiv = document.createElement('div');
                    messageDiv.className = 'message message-error';
                    messageDiv.innerHTML = `
                        <div class="message-icon">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <div class="message-content">
                            <h4>Error!</h4>
                            <p>Please enter your email address.</p>
                        </div>
                    `;
                    
                    const steps = document.querySelector('.steps');
                    steps.after(messageDiv);
                    
                    // Scroll to error
                    messageDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            } else {
                // Add loading animation
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<div class="loading"></div> Sending...';
                submitBtn.disabled = true;
                
                // Simulate API call (for demo)
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 2000);
            }
        });
        
        // Resend link functionality
        document.getElementById('resendLink')?.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Show loading state
            const link = this;
            const originalText = link.innerHTML;
            link.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Resending...';
            link.style.pointerEvents = 'none';
            
            // Simulate resend
            setTimeout(() => {
                link.innerHTML = originalText;
                link.style.pointerEvents = 'auto';
                
                // Show success message
                const successDiv = document.createElement('div');
                successDiv.className = 'message message-success';
                successDiv.innerHTML = `
                    <div class="message-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="message-content">
                        <h4>Resent!</h4>
                        <p>Reset link has been resent to your email.</p>
                    </div>
                `;
                
                const messageContainer = document.querySelector('.message-container');
                if (messageContainer) {
                    messageContainer.innerHTML = '';
                    messageContainer.appendChild(successDiv);
                }
            }, 1500);
        });
        
        // Email validation on blur
        document.getElementById('email')?.addEventListener('blur', function() {
            const email = this.value;
            if (email && !isValidEmail(email)) {
                this.style.borderColor = '#EF476F';
                
                // Show validation error
                let errorSpan = this.nextElementSibling;
                if (!errorSpan || !errorSpan.classList.contains('validation-error')) {
                    errorSpan = document.createElement('span');
                    errorSpan.className = 'validation-error';
                    errorSpan.style.cssText = 'display: block; font-size: 0.85rem; color: #EF476F; margin-top: 0.25rem;';
                    errorSpan.textContent = 'Please enter a valid email address';
                    this.parentNode.appendChild(errorSpan);
                }
            } else {
                this.style.borderColor = '';
                const errorSpan = this.nextElementSibling;
                if (errorSpan && errorSpan.classList.contains('validation-error')) {
                    errorSpan.remove();
                }
            }
        });
        
        function isValidEmail(email) {
            const re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
            return re.test(String(email).toLowerCase());
        }
        
        // Auto-fill demo email on double-click
        document.addEventListener('dblclick', function(e) {
            if (e.target.id !== 'email') {
                const emailInput = document.getElementById('email');
                if (emailInput && !emailInput.value) {
                    emailInput.value = 'demo@budgetbuddy.com';
                    
                    // Trigger input event
                    emailInput.dispatchEvent(new Event('input'));
                    
                    // Show notification
                    const notification = document.createElement('div');
                    notification.className = 'message message-success';
                    notification.style.marginTop = '1rem';
                    notification.innerHTML = `
                        <div class="message-icon">
                            <i class="fas fa-magic"></i>
                        </div>
                        <div class="message-content">
                            <h4>Demo Email Filled!</h4>
                            <p>Demo email has been auto-filled. Click "Send Reset Link" to test.</p>
                        </div>
                    `;
                    
                    const form = document.querySelector('form');
                    if (form) {
                        form.before(notification);
                        
                        // Remove notification after 3 seconds
                        setTimeout(() => {
                            notification.remove();
                        }, 3000);
                    }
                }
            }
        });
        
        // Add loading animation CSS
        const style = document.createElement('style');
        style.textContent = `
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
                20%, 40%, 60%, 80% { transform: translateX(5px); }
            }
            
            .shake {
                animation: shake 0.5s ease-in-out;
            }
            
            .loading {
                display: inline-block;
                width: 20px;
                height: 20px;
                border: 3px solid rgba(255, 255, 255, 0.3);
                border-radius: 50%;
                border-top-color: white;
                animation: spin 1s ease-in-out infinite;
            }
            
            @keyframes spin {
                to { transform: rotate(360deg); }
            }
            
            .fa-spin {
                animation: spin 1s linear infinite;
            }
            
            /* Smooth transitions */
            .form-input, .btn-reset, .step-number {
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }
            
            /* Focus effects */
            .form-input:focus {
                animation: inputFocus 0.3s ease-out;
            }
            
            @keyframes inputFocus {
                0% {
                    transform: scale(1);
                    box-shadow: 0 0 0 0 rgba(0, 201, 177, 0.1);
                }
                100% {
                    transform: scale(1.02);
                    box-shadow: 0 0 0 3px rgba(0, 201, 177, 0.1);
                }
            }
        `;
        document.head.appendChild(style);
        
        // Animate steps when message is success
        <?php if ($message_type == 'success'): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const steps = document.querySelectorAll('.step');
            steps.forEach((step, index) => {
                setTimeout(() => {
                    step.classList.add('active');
                }, index * 500);
            });
        });
        <?php endif; ?>
    </script>
</body>
</html>