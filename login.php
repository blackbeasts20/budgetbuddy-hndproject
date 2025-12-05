<?php
session_start();
require_once 'includes/db.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;
    
    // Validation
    $errors = [];
    
    if (empty($email) || empty($password)) {
        $errors[] = "Please fill in all fields";
    } else {
        // Check user exists
        $stmt = $conn->prepare("SELECT id, email, password_hash, full_name, user_type, profile_image FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $errors[] = "Invalid email or password";
        } else {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password_hash'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['profile_image'] = $user['profile_image'];
                $_SESSION['logged_in'] = true;
                
                // Update last login
                $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $update_stmt->bind_param("i", $user['id']);
                $update_stmt->execute();
                
                // Set remember me cookie (30 days)
                if ($remember) {
                    $cookie_token = bin2hex(random_bytes(32));
                    setcookie('budgetbuddy_remember', $cookie_token, time() + (30 * 24 * 60 * 60), "/");
                    
                    // Store token in database
                    $token_stmt = $conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                    $token_stmt->bind_param("si", $cookie_token, $user['id']);
                    $token_stmt->execute();
                }
                
                // Redirect to dashboard
                header("Location: dashboard.php");
                exit();
            } else {
                $errors[] = "Invalid email or password";
            }
        }
    }
}

// Check for success message from registration
$success_message = isset($_SESSION['success']) ? $_SESSION['success'] : '';
if (isset($_SESSION['success'])) {
    unset($_SESSION['success']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BudgetBuddy</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Nunito:wght@400;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Login Page Specific Styles */
        .login-hero {
            min-height: 100vh;
            background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
            display: flex;
            align-items: center;
            padding: 2rem 0;
        }
        
        .login-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .login-left {
            padding: 2rem;
        }
        
        .login-left h1 {
            font-size: 3rem;
            color: var(--primary-blue);
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .login-left .highlight {
            color: var(--primary-orange);
            background: linear-gradient(135deg, var(--primary-orange), var(--pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .login-left p {
            font-size: 1.1rem;
            color: var(--dark-gray);
            margin-bottom: 2rem;
        }
        
        .login-features {
            margin-top: 2rem;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.8);
            border-radius: var(--border-radius);
            transition: var(--transition);
        }
        
        .feature-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-light);
        }
        
        .feature-icon {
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
        
        /* Login Form Styles */
        .login-form-container {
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
        }
        
        .form-input::placeholder {
            color: var(--gray-medium);
        }
        
        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .remember {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .remember input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary-green);
        }
        
        .forgot-link {
            color: var(--primary-orange);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .forgot-link:hover {
            color: var(--primary-blue);
            text-decoration: underline;
        }
        
        .btn-login {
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
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .divider {
            text-align: center;
            margin: 2rem 0;
            position: relative;
        }
        
        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: var(--medium-gray);
        }
        
        .divider span {
            background: var(--white);
            padding: 0 1rem;
            color: var(--dark-gray);
            position: relative;
        }
        
        .register-link {
            text-align: center;
            margin-top: 1.5rem;
        }
        
        .register-link a {
            color: var(--primary-orange);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .register-link a:hover {
            color: var(--primary-blue);
            text-decoration: underline;
        }
        
        /* Alerts */
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: slideIn 0.3s ease-out;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #ffeaea, #ffcccc);
            border-left: 4px solid var(--pink);
            color: #cc0000;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #e8f7e8, #ccffcc);
            border-left: 4px solid var(--primary-green);
            color: #006600;
        }
        
        /* Demo Credentials */
        .demo-credentials {
            background: var(--light-gray);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin-top: 2rem;
            border-left: 4px solid var(--yellow);
        }
        
        .demo-credentials h4 {
            color: var(--primary-blue);
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .demo-credentials p {
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            color: var(--dark-gray);
        }
        
        .demo-credentials strong {
            color: var(--primary-orange);
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .login-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .login-left {
                text-align: center;
            }
            
            .login-left h1 {
                font-size: 2.5rem;
            }
        }
        
        @media (max-width: 576px) {
            .login-form-container {
                padding: 2rem;
            }
            
            .login-left h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body class="login-page">
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <i class="fas fa-piggy-bank"></i>
                <h1>BudgetBuddy</h1>
            </div>
            <div class="nav-links">
                <a href="index.php"><i class="fas fa-home"></i> Home</a>
                <a href="register.php" class="btn-primary">Sign Up Free</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <section class="login-hero">
        <div class="login-container">
            <!-- Left Side: Welcome & Features -->
            <div class="login-left">
                <h1>Welcome back to <span class="highlight">BudgetBuddy</span> </h1>
                <p>Track your expenses, achieve your goals, and manage your FCFA smarter with your personal finance companion.</p>
                
                <div class="login-features">
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div>
                            <h4>Smart Analytics</h4>
                            <p>Visualize your spending with beautiful charts</p>
                        </div>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-bullseye"></i>
                        </div>
                        <div>
                            <h4>Goal Tracking</h4>
                            <p>Save for what matters with friends & family</p>
                        </div>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <div>
                            <h4>Access Anywhere</h4>
                            <p>Use on mobile, tablet, or desktop</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side: Login Form -->
            <div class="login-form-container">
                <div class="form-header">
                    <h2>Login to Your Account</h2>
                    <p>Enter your credentials to continue</p>
                </div>

                <!-- Success Message from Registration -->
                <?php if ($success_message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo $success_message; ?></span>
                    </div>
                <?php endif; ?>

                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <div>
                            <?php foreach($errors as $error): ?>
                                <p><?php echo $error; ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="loginForm">
                    <div class="form-group">
                        <label class="form-label" for="email">
                            <i class="fas fa-envelope"></i> Email Address
                        </label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="form-input" 
                               placeholder="your@email.com"
                               value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">
                            <i class="fas fa-lock"></i> Password
                        </label>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               class="form-input" 
                               placeholder="Enter your password"
                               required>
                    </div>

                    <div class="remember-forgot">
                        <label class="remember">
                            <input type="checkbox" name="remember" id="remember">
                            <span>Remember me</span>
                        </label>
                        <a href="forgot-password.php" class="forgot-link">
                            Forgot Password?
                        </a>
                    </div>

                    <button type="submit" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>

                <div class="divider">
                    <span>New to BudgetBuddy?</span>
                </div>

                <div class="register-link">
                    <p>Don't have an account? <a href="register.php">Create one now</a></p>
                </div>

                <!-- Demo Credentials (For Testing/HND Defense) 
                <div class="demo-credentials">
                    <h4><i class="fas fa-vial"></i> Demo Credentials (For Testing)</h4>
                    <p><strong>Email:</strong> student@budgetbuddy.com</p>
                    <p><strong>Password:</strong> password123</p>
                    <p><small>Use these to quickly test the login functionality</small></p>
                </div>-->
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
                    <a href="register.php">Register</a>
                    <a href="forgot-password.php">Forgot Password</a>
                </div>
            </div>
            <p class="copyright">© 2024 BudgetBuddy. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Form Validation Animation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            if (!email || !password) {
                e.preventDefault();
                
                // Add shake animation to empty fields
                const inputs = document.querySelectorAll('.form-input');
                inputs.forEach(input => {
                    if (!input.value) {
                        input.style.borderColor = '#EF476F';
                        input.classList.add('shake');
                        
                        setTimeout(() => {
                            input.classList.remove('shake');
                        }, 500);
                    }
                });
                
                // Show error message
                if (!document.querySelector('.alert-error')) {
                    const errorDiv = document.createElement('div');
                    errorDiv.className = 'alert alert-error';
                    errorDiv.innerHTML = `
                        <i class="fas fa-exclamation-circle"></i>
                        <span>Please fill in all fields</span>
                    `;
                    document.querySelector('.form-header').after(errorDiv);
                }
            }
        });

        // Add CSS for shake animation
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
            
            /* Focus animation for inputs */
            .form-input:focus {
                animation: pulse 2s infinite;
            }
            
            @keyframes pulse {
                0% { box-shadow: 0 0 0 0 rgba(0, 201, 177, 0.1); }
                70% { box-shadow: 0 0 0 10px rgba(0, 201, 177, 0); }
                100% { box-shadow: 0 0 0 0 rgba(0, 201, 177, 0); }
            }
        `;
        document.head.appendChild(style);

        // Auto-fill demo credentials on double-click
        document.addEventListener('dblclick', function(e) {
            if (e.target.type !== 'password' && e.target.type !== 'email') {
                document.getElementById('email').value = 'student@budgetbuddy.com';
                document.getElementById('password').value = 'password123';
                
                // Show success message
                const successDiv = document.createElement('div');
                successDiv.className = 'alert alert-success';
                successDiv.innerHTML = `
                    <i class="fas fa-magic"></i>
                    <span>Demo credentials filled! Click Login to test.</span>
                `;
                
                const existingAlert = document.querySelector('.alert-error');
                if (existingAlert) {
                    existingAlert.replaceWith(successDiv);
                } else if (!document.querySelector('.alert-success')) {
                    const form = document.querySelector('.form-header');
                    form.after(successDiv);
                }
            }
        });
    </script>
</body>
</html>