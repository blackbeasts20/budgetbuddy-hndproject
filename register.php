<?php
session_start();
require_once 'includes/db.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = clean_input($_POST['full_name']);
    $user_type = clean_input($_POST['user_type']);
    $terms = isset($_POST['terms']) ? true : false;
    
    // Validation
    $errors = [];
    $success = null;
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }
    
    // Validate password
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain both letters and numbers";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Validate name
    if (strlen($full_name) < 2) {
        $errors[] = "Please enter your full name";
    }
    
    // Validate user type
    if (!in_array($user_type, ['youth', 'student', 'adult'])) {
        $errors[] = "Please select a valid user type";
    }
    
    // Validate terms
    if (!$terms) {
        $errors[] = "You must agree to the Terms of Service";
    }
    
    // Check if email exists
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $errors[] = "This email is already registered. <a href='login.php' style='color: var(--primary-orange);'>Login here</a>";
        }
        $stmt->close();
    }
    
    // If no errors, register user
    if (empty($errors)) {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (email, password_hash, full_name, user_type) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $email, $hashed_password, $full_name, $user_type);
        
        if ($stmt->execute()) {
            // Get user ID
            $user_id = $stmt->insert_id;
            $stmt->close();
            
            // SIMPLIFIED: Create only basic categories
            createBasicCategories($conn, $user_id);
            
            // Auto-login user after registration
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_name'] = $full_name;
            $_SESSION['user_type'] = $user_type;
            $_SESSION['profile_image'] = 'default.png';
            $_SESSION['logged_in'] = true;
            
            // Update last login
            $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $update_stmt->bind_param("i", $user_id);
            $update_stmt->execute();
            $update_stmt->close();
            
            // Set success message
            $success = "🎉 Registration successful! Welcome to BudgetBuddy!";
            
            // Redirect to dashboard after 3 seconds
            header("refresh:3;url=dashboard.php");
        } else {
            $errors[] = "Registration failed. Please try again.";
            if ($stmt) $stmt->close();
        }
    }
}

// SIMPLIFIED: Function to create only basic categories
function createBasicCategories($conn, $user_id) {
    // Check if categories table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'categories'");
    if ($table_check->num_rows == 0) {
        // Create categories table if it doesn't exist
        $create_table = "CREATE TABLE categories (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            icon VARCHAR(20) NOT NULL,
            color VARCHAR(20) NOT NULL,
            type ENUM('income', 'expense') NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $conn->query($create_table);
    }
    
    // Insert only 3 basic categories
    $basic_categories = [
        ['Food & Dining', '🍔', '#EF476F', 'expense'],
        ['Transportation', '🚗', '#0055A4', 'expense'],
        ['Income', '💼', '#4CAF50', 'income']
    ];
    
    $stmt = $conn->prepare("INSERT INTO categories (user_id, name, icon, color, type) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt) {
        foreach ($basic_categories as $category) {
            $stmt->bind_param("issss", $user_id, $category[0], $category[1], $category[2], $category[3]);
            $stmt->execute();
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - BudgetBuddy</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Nunito:wght@400;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Registration Page Specific Styles */
        .register-hero {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            padding: 2rem 0;
        }
        
        .register-container {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 4rem;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .register-left {
            color: white;
            padding: 2rem;
        }
        
        .register-left h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .register-left .highlight {
            background: linear-gradient(135deg, #FFD166, #FF9E00);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .register-left p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 2rem;
        }
        
        .benefits-list {
            margin-top: 3rem;
        }
        
        .benefit-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            backdrop-filter: blur(10px);
        }
        
        .benefit-icon {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        
        /* Registration Form Styles */
        .register-form-container {
            background: white;
            padding: 3rem;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .form-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .form-header h2 {
            color: #0055A4;
            margin-bottom: 0.5rem;
            font-size: 2rem;
        }
        
        .form-header p {
            color: #6C757D;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            color: #0055A4;
            font-weight: 500;
        }
        
        .form-input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #E9ECEF;
            border-radius: 12px;
            font-family: 'Nunito', sans-serif;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #00C9B1;
            box-shadow: 0 0 0 3px rgba(0, 201, 177, 0.2);
        }
        
        /* User Type Selection */
        .user-type-selector {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .type-option {
            position: relative;
            cursor: pointer;
        }
        
        .type-option input[type="radio"] {
            display: none;
        }
        
        .type-card {
            border: 2px solid #E9ECEF;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
            background: #F8F9FA;
        }
        
        .type-card:hover {
            transform: translateY(-5px);
            border-color: #FF6B35;
            box-shadow: 0 4px 12px rgba(0, 85, 164, 0.1);
        }
        
        .type-option input[type="radio"]:checked + .type-card {
            border-color: #0055A4;
            background: linear-gradient(135deg, rgba(0, 85, 164, 0.1), rgba(0, 201, 177, 0.1));
        }
        
        .type-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
            color: white;
        }
        
        .type-youth .type-icon {
            background: linear-gradient(135deg, #9B5DE5, #7B1FA2);
        }
        
        .type-student .type-icon {
            background: linear-gradient(135deg, #00C9B1, #009688);
        }
        
        .type-adult .type-icon {
            background: linear-gradient(135deg, #0055A4, #003366);
        }
        
        .type-card h4 {
            margin-bottom: 0.5rem;
            color: #0055A4;
        }
        
        /* Terms Checkbox */
        .terms-checkbox {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            margin: 2rem 0;
        }
        
        .terms-checkbox input[type="checkbox"] {
            width: 20px;
            height: 20px;
            margin-top: 0.25rem;
            accent-color: #00C9B1;
        }
        
        /* Register Button */
        .btn-register {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #0055A4, #00C9B1);
            color: white;
            border: none;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 85, 164, 0.3);
        }
        
        /* Login Link */
        .login-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #E9ECEF;
        }
        
        /* Alerts */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #ffeaea, #ffcccc);
            border-left: 4px solid #EF476F;
            color: #cc0000;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #e8f7e8, #ccffcc);
            border-left: 4px solid #06D6A0;
            color: #006600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .register-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
        }
        
        @media (max-width: 768px) {
            .user-type-selector {
                grid-template-columns: 1fr;
            }
            
            .register-form-container {
                padding: 2rem;
            }
            
            .register-left h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body class="register-page">
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <a href="index.php" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-piggy-bank"></i>
                    <h1>BudgetBuddy</h1>
                </a>
            </div>
            <div class="nav-links">
                <a href="index.php"><i class="fas fa-home"></i> Home</a>
                <a href="login.php" class="btn-outline"><i class="fas fa-sign-in-alt"></i> Login</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <section class="register-hero">
        <div class="register-container">
            <!-- Left Side: Benefits & Features -->
            <div class="register-left">
                <h1>Start Your <span class="highlight">Financial Journey</span> Today </h1>
                <p>Join thousands of BudgetBuddy users who are taking control of their finances in FCFA.</p>
                
                <div class="benefits-list">
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                        <div>
                            <h4>Smart Analytics</h4>
                            <p>Visualize your spending with beautiful charts</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <h4>Collaborative Goals</h4>
                            <p>Save together with friends</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side: Registration Form -->
            <div class="register-form-container">
                <div class="form-header">
                    <h2>Create Your Account</h2>
                    <p>Join BudgetBuddy in less than 2 minutes</p>
                </div>

                <!-- Success Message -->
                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <div>
                            <strong><?php echo $success; ?></strong>
                            <p>Redirecting to dashboard...</p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>
                            <?php foreach($errors as $error): ?>
                                <p><?php echo $error; ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="registerForm">
                    <!-- Personal Information -->
                    <div class="form-group">
                        <label class="form-label" for="full_name">
                            <i class="fas fa-user"></i> Full Name
                        </label>
                        <input type="text" 
                               id="full_name" 
                               name="full_name" 
                               class="form-input" 
                               placeholder="Enter your full name"
                               value="<?php echo isset($full_name) ? htmlspecialchars($full_name) : ''; ?>"
                               required>
                    </div>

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

                    <!-- User Type Selection -->
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-users"></i> Who are you?
                        </label>
                        <div class="user-type-selector">
                            <label class="type-option type-youth">
                                <input type="radio" 
                                       name="user_type" 
                                       value="youth" 
                                       <?php echo (isset($user_type) && $user_type == 'youth') ? 'checked' : ''; ?>
                                       required>
                                <div class="type-card">
                                    <div class="type-icon">
                                        <i class="fas fa-child"></i>
                                    </div>
                                    <h4>Youth (13-17)</h4>
                                    <p>Learning finance basics</p>
                                </div>
                            </label>

                            <label class="type-option type-student">
                                <input type="radio" 
                                       name="user_type" 
                                       value="student" 
                                       <?php echo (!isset($user_type) || $user_type == 'student') ? 'checked' : ''; ?>
                                       required>
                                <div class="type-card">
                                    <div class="type-icon">
                                        <i class="fas fa-graduation-cap"></i>
                                    </div>
                                    <h4>Student (18-24)</h4>
                                    <p>Managing campus life</p>
                                </div>
                            </label>

                            <label class="type-option type-adult">
                                <input type="radio" 
                                       name="user_type" 
                                       value="adult" 
                                       <?php echo (isset($user_type) && $user_type == 'adult') ? 'checked' : ''; ?>
                                       required>
                                <div class="type-card">
                                    <div class="type-icon">
                                        <i class="fas fa-briefcase"></i>
                                    </div>
                                    <h4>Adult (25+)</h4>
                                    <p>Managing career & family</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="form-group">
                        <label class="form-label" for="password">
                            <i class="fas fa-lock"></i> Password
                        </label>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               class="form-input" 
                               placeholder="At least 6 characters"
                               minlength="6"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirm_password">
                            <i class="fas fa-lock"></i> Confirm Password
                        </label>
                        <input type="password" 
                               id="confirm_password" 
                               name="confirm_password" 
                               class="form-input" 
                               placeholder="Confirm your password"
                               required>
                    </div>

                    <!-- Terms Agreement -->
                    <div class="terms-checkbox">
                        <input type="checkbox" 
                               id="terms" 
                               name="terms" 
                               <?php echo (isset($terms) && $terms) ? 'checked' : ''; ?>
                               required>
                        <label for="terms">
                            I agree to the Terms of Service and Privacy Policy.
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn-register" id="submitBtn">
                        <i class="fas fa-user-plus"></i> Create My Account
                    </button>
                </form>

                <div class="login-link">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                </div>
            </div>
        </div>
    </section>

    <script>
        // Form Validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                document.getElementById('confirm_password').focus();
            }
        });
    </script>
</body>
</html>