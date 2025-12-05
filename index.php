<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: register.php");
    exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BudgetBuddy - Smart Finance for Everyone</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Nunito:wght@400;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="landing-page">
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <i class="fas fa-piggy-bank"></i>
                <h1>BudgetBuddy</h1>
            </div>
            <div class="nav-links">
                <a href="#features">Features</a>
                <a href="#about">About</a>
                <a href="login.php" class="btn-outline">Login</a>
                <a href="register.php" class="btn-primary">Get Started</a>
            </div>
        </div>
    </nav>

    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1>Your Personal <span class="highlight">Finance Companion</span></h1>
                <p class="subtitle">Track expenses, set budgets, achieve goals – all in one beautiful app designed for everyone.</p>
                <div class="hero-stats">
                    <div class="stat">
                        <h3>Smart Tracking</h3>
                        <p>Monitor every expenditure</p>
                    </div>
                    <div class="stat">
                        <h3> Goal Setting</h3>
                        <p>Save for what matters</p>
                    </div>
                    <div class="stat">
                        <h3> Collaborative</h3>
                        <p>Share goals with friends</p>
                    </div>
                </div>
                <div class="cta-buttons">
                    <a href="register.php" class="btn-primary btn-large">
                        <i class="fas fa-rocket"></i> Start Free
                    </a>
                    <a href="#features" class="btn-outline btn-large">
                        <i class="fas fa-play-circle"></i> See Features
                    </a>
                </div>
            </div>
            <div class="hero-image">
                <div class="dashboard-preview">
                    <!-- Dashboard preview image/illustration -->
                    <div class="preview-card">
                        <div class="preview-header">
                            <span class="preview-balance">500,000 FCFA</span>
                            <span class="preview-badge"> Balance</span>
                        </div>
                        <div class="preview-chart"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="features" class="features">
        <div class="container">
            <h2 class="section-title">Why Choose BudgetBuddy?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <h3>CEMAC Focused</h3>
                    <p>Built specifically for FCFA currency with local pricing insights.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>For Everyone</h3>
                    <p>Youth, Students, Adults – personalized experience for all.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <h3>Goal Tracking</h3>
                    <p>Save together for trips, gadgets, or big purchases with friends.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <h3>Visual Reports</h3>
                    <p>Beautiful charts to understand your spending patterns.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="about" class="about">
        <div class="container">
            <h2 class="section-title">Start Your Financial Journey</h2>
            <div class="user-types">
                <div class="type-card">
                    <div class="type-icon youth">
                        <i class="fas fa-child"></i>
                    </div>
                    <h3>For Youth (13-17)</h3>
                    <p>Learn to manage allowance and build saving habits early.</p>
                </div>
                <div class="type-card">
                    <div class="type-icon student">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3>For Students</h3>
                    <p>Track campus expenses, textbooks, and part-time income.</p>
                </div>
                <div class="type-card">
                    <div class="type-icon adult">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <h3>For Adults</h3>
                    <p>Manage salary, bills, investments, and family budgets.</p>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-logo">
                    <i class="fas fa-piggy-bank"></i>
                    <h2>BudgetBuddy</h2>
                    <p>Your smart finance companion</p>
                </div>
                <div class="footer-links">
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                    <a href="forgot-password.php">Forgot Password</a>
                </div>
            </div>
            <p class="copyright">© 2024 BudgetBuddy. All rights reserved.</p>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>