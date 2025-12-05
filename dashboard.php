<?php
session_start();
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user info
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_type = $_SESSION['user_type'];
$profile_image = $_SESSION['profile_image'] ?? 'default.png';

// Initialize variables
$total_income = 0;
$total_expenses = 0;
$current_balance = 0;
$savings_rate = 0;
$streak_days = 0;

// Get user's current balance - SIMPLIFIED QUERY
$balance_query = "SELECT 
    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expenses
    FROM transactions 
    WHERE user_id = $user_id";
$balance_result = $conn->query($balance_query);
if ($balance_result) {
    $balance_data = $balance_result->fetch_assoc();
    $total_income = $balance_data['total_income'] ?? 0;
    $total_expenses = $balance_data['total_expenses'] ?? 0;
    $current_balance = $total_income - $total_expenses;
    $savings_rate = $total_income > 0 ? (($total_income - $total_expenses) / $total_income) * 100 : 0;
}

// Get recent transactions (last 5) - SIMPLIFIED QUERY
$recent_transactions = [];
$recent_query = "SELECT * FROM transactions 
                 WHERE user_id = $user_id 
                 ORDER BY transaction_date DESC, created_at DESC 
                 LIMIT 5";
$recent_result = $conn->query($recent_query);
if ($recent_result) {
    while ($row = $recent_result->fetch_assoc()) {
        $recent_transactions[] = $row;
    }
}

// Get active goals - SIMPLIFIED QUERY
$active_goals = [];
$goals_query = "SELECT * FROM goals 
                WHERE user_id = $user_id AND is_completed = 0 
                ORDER BY deadline ASC 
                LIMIT 3";
$goals_result = $conn->query($goals_query);
if ($goals_result) {
    while ($row = $goals_result->fetch_assoc()) {
        $active_goals[] = $row;
    }
}

// Get streak days - SIMPLIFIED QUERY
$streak_query = "SELECT streak_days FROM users WHERE id = $user_id";
$streak_result = $conn->query($streak_query);
if ($streak_result) {
    $streak_data = $streak_result->fetch_assoc();
    $streak_days = $streak_data['streak_days'] ?? 0;
}

// Welcome message based on user type and time of day
$hour = date('H');
if ($hour < 12) {
    $greeting = "Good morning";
} elseif ($hour < 17) {
    $greeting = "Good afternoon";
} else {
    $greeting = "Good evening";
}

// User type specific message
$type_messages = [
    'youth' => "Keep tracking your allowance and savings! ",
    'student' => "Stay on top of your campus expenses! ",
    'adult' => "Manage your finances like a pro! "
];
$user_message = $type_messages[$user_type] ?? "Welcome to BudgetBuddy!";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - BudgetBuddy</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Nunito:wght@400;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Dashboard Styles */
        :root {
            --sidebar-width: 280px;
            --header-height: 70px;
        }
        
        .dashboard-layout {
            display: grid;
            grid-template-columns: var(--sidebar-width) 1fr;
            min-height: 100vh;
            background: #F8F9FA;
        }
        
        /* Sidebar */
        .sidebar {
            background: linear-gradient(180deg, #0055A4, #003366);
            color: white;
            padding: 2rem 1.5rem;
            position: fixed;
            width: var(--sidebar-width);
            height: 100vh;
            overflow-y: auto;
            transition: transform 0.3s ease;
            z-index: 1000;
        }
        
        .sidebar-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-logo {
            font-size: 2rem;
            color: #FFD166;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .user-profile:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(5px);
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #00C9B1, #0055A4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .user-info h4 {
            margin-bottom: 0.25rem;
            font-size: 1.1rem;
        }
        
        .user-info span {
            font-size: 0.85rem;
            opacity: 0.8;
            background: rgba(255, 255, 255, 0.2);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            display: inline-block;
        }
        
        /* Navigation */
        .nav-menu {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .nav-item:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }
        
        .nav-item.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            font-weight: 500;
        }
        
        .nav-item.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 4px;
            height: 60%;
            background: #00C9B1;
            border-radius: 0 4px 4px 0;
        }
        
        .nav-icon {
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
        }
        
        .nav-badge {
            margin-left: auto;
            background: #FF6B35;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: bold;
        }
        
        .nav-divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.1);
            margin: 1rem 0;
        }
        
        .logout-btn {
            margin-top: auto;
            background: rgba(239, 71, 111, 0.2);
            border: 1px solid rgba(239, 71, 111, 0.3);
        }
        
        .logout-btn:hover {
            background: rgba(239, 71, 111, 0.3);
        }
        
        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
        }
        
        /* Header */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #E9ECEF;
        }
        
        .header-left h1 {
            font-size: 2rem;
            color: #0055A4;
            margin-bottom: 0.5rem;
        }
        
        .header-left p {
            color: #6C757D;
            font-size: 1.1rem;
        }
        
        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .quick-add-btn {
            background: linear-gradient(135deg, #00C9B1, #0055A4);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .quick-add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 201, 177, 0.12);
        }
        
        .notification-btn {
            width: 45px;
            height: 45px;
            background: white;
            border: 1px solid #E9ECEF;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            position: relative;
            transition: all 0.3s ease;
        }
        
        .notification-btn:hover {
            background: #F8F9FA;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            width: 20px;
            height: 20px;
            background: #FF6B35;
            color: white;
            border-radius: 50%;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        /* Balance Card */
        .balance-card {
            grid-column: 1 / -1;
            background: linear-gradient(135deg, #0055A4, #003366);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .balance-info h3 {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 0.5rem;
        }
        
        .balance-amount {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-family: 'Courier New', monospace;
        }
        
        .balance-change {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        .balance-change.positive {
            color: #00C9B1;
        }
        
        .balance-change.negative {
            color: #EF476F;
        }
        
        .balance-actions {
            display: flex;
            gap: 1rem;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 85, 164, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0, 201, 177, 0.12);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: #00C9B1;
        }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .income-icon { background: linear-gradient(135deg, #4CAF50, #2E7D32); }
        .expense-icon { background: linear-gradient(135deg, #EF476F, #C2185B); }
        .savings-icon { background: linear-gradient(135deg, #00C9B1, #00796B); }
        .streak-icon { background: linear-gradient(135deg, #FFD166, #FF8F00); }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #0055A4;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #6C757D;
            font-size: 0.9rem;
        }
        
        .stat-change {
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }
        
        /* Quick Actions */
        .quick-actions {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 85, 164, 0.08);
            margin-bottom: 2rem;
        }
        
        .quick-actions h3 {
            margin-bottom: 1.5rem;
            color: #0055A4;
        }
        
        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }
        
        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 1.5rem 1rem;
            background: #F8F9FA;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .action-btn:hover {
            background: #0055A4;
            color: white;
            transform: translateY(-3px);
        }
        
        .action-btn i {
            font-size: 2rem;
            margin-bottom: 0.75rem;
        }
        
        /* Recent Transactions */
        .recent-transactions {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 85, 164, 0.08);
            margin-bottom: 2rem;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .section-header h3 {
            color: #0055A4;
        }
        
        .view-all {
            color: #FF6B35;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .view-all:hover {
            text-decoration: underline;
        }
        
        .transactions-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .transaction-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            background: #F8F9FA;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .transaction-item:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(0, 85, 164, 0.08);
        }
        
        .transaction-icon {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1.2rem;
            color: white;
        }
        
        .transaction-details {
            flex: 1;
        }
        
        .transaction-name {
            font-weight: 500;
            color: #0055A4;
            margin-bottom: 0.25rem;
        }
        
        .transaction-category {
            font-size: 0.85rem;
            color: #6C757D;
        }
        
        .transaction-amount {
            font-weight: 600;
            font-family: 'Courier New', monospace;
        }
        
        .transaction-amount.income {
            color: #4CAF50;
        }
        
        .transaction-amount.expense {
            color: #EF476F;
        }
        
        /* Goals Section */
        .goals-section {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 85, 164, 0.08);
        }
        
        .goals-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .goal-card {
            padding: 1.5rem;
            background: #F8F9FA;
            border-radius: 12px;
            transition: all 0.3s ease;
            border-left: 4px solid #FF6B35;
        }
        
        .goal-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 85, 164, 0.08);
        }
        
        .goal-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .goal-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            background: linear-gradient(135deg, #FF6B35, #FFD166);
            color: white;
        }
        
        .goal-info h4 {
            color: #0055A4;
            margin-bottom: 0.25rem;
        }
        
        .goal-deadline {
            font-size: 0.85rem;
            color: #6C757D;
        }
        
        .goal-progress {
            margin-top: 1rem;
        }
        
        .progress-bar {
            height: 8px;
            background: #E9ECEF;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 0.5rem;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #00C9B1, #0055A4);
            border-radius: 4px;
            transition: width 0.5s ease;
        }
        
        .progress-text {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            color: #6C757D;
        }
        
        /* Chart Container */
        .chart-container {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 85, 164, 0.08);
            margin-bottom: 2rem;
            height: 300px;
        }
        
        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #6C757D;
        }
        
        .empty-state i {
            font-size: 3rem;
            color: #E9ECEF;
            margin-bottom: 1rem;
        }
        
        /* Mobile Menu Toggle */
        .menu-toggle {
            display: none;
            background: #0055A4;
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 12px;
            font-size: 1.2rem;
            cursor: pointer;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .dashboard-layout {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .menu-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
        }
    </style>
</head>
<body class="dashboard-page">
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <i class="fas fa-piggy-bank"></i>
            </div>
            <h2>BudgetBuddy</h2>
        </div>

        <!-- User Profile -->
        <div class="user-profile">
            <div class="user-avatar">
                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
            </div>
            <div class="user-info">
                <h4><?php echo htmlspecialchars($user_name); ?></h4>
                <span><?php echo ucfirst($user_type); ?></span>
            </div>
        </div>

        <!-- Navigation Menu -->
        <nav class="nav-menu">
            <a href="dashboard.php" class="nav-item active">
                <i class="fas fa-home nav-icon"></i>
                <span>Dashboard</span>
            </a>
            
            <a href="transactions.php" class="nav-item">
                <i class="fas fa-exchange-alt nav-icon"></i>
                <span>Transactions</span>
            </a>
            
            <a href="budgets.php" class="nav-item">
                <i class="fas fa-chart-bar nav-icon"></i>
                <span>Budgets</span>
            </a>
            
            <a href="goals.php" class="nav-item">
                <i class="fas fa-bullseye nav-icon"></i>
                <span>Goals</span>
                <span class="nav-badge"><?php echo count($active_goals); ?></span>
            </a>
            
            <a href="reports.php" class="nav-item">
                <i class="fas fa-chart-pie nav-icon"></i>
                <span>Reports</span>
            </a>
            
            <div class="nav-divider"></div>
            
            <a href="profile.php" class="nav-item">
                <i class="fas fa-user nav-icon"></i>
                <span>Profile</span>
            </a>
            
            <a href="settings.php" class="nav-item">
                <i class="fas fa-cog nav-icon"></i>
                <span>Settings</span>
            </a>
            
            <a href="logout.php" class="nav-item logout-btn">
                <i class="fas fa-sign-out-alt nav-icon"></i>
                <span>Logout</span>
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="dashboard-header">
            <div class="header-left">
                <h1><?php echo $greeting; ?>, <?php echo explode(' ', $user_name)[0]; ?>! </h1>
                <p><?php echo $user_message; ?></p>
            </div>
            
            <div class="header-actions">
                <button class="quick-add-btn" onclick="showAddTransactionModal()">
                    <i class="fas fa-plus"></i>
                    Add Transaction
                </button>
                
                <button class="notification-btn">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge">3</span>
                </button>
                
                <button class="menu-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Balance Card -->
        <div class="balance-card">
            <div class="balance-info">
                <h3>Your Current Balance</h3>
                <div class="balance-amount"><?php echo number_format($current_balance, 0, '.', ','); ?> FCFA</div>
                <div class="balance-change <?php echo $current_balance >= 0 ? 'positive' : 'negative'; ?>">
                    <i class="fas fa-arrow-<?php echo $current_balance >= 0 ? 'up' : 'down'; ?>"></i>
                    <?php echo $current_balance >= 0 ? 'Positive cash flow' : 'Negative cash flow'; ?>
                </div>
            </div>
            <div class="balance-actions">
                <button class="btn-outline" style="background: rgba(255,255,255,0.1); border-color: white;" onclick="showAddIncomeModal()">
                    <i class="fas fa-plus-circle"></i> Add Income
                </button>
                <button class="btn-outline" style="background: rgba(255,255,255,0.1); border-color: white;" onclick="showAddExpenseModal()">
                    <i class="fas fa-minus-circle"></i> Add Expense
                </button>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo number_format($total_income, 0, '.', ','); ?> FCFA</div>
                        <div class="stat-label">Total Income</div>
                    </div>
                    <div class="stat-icon income-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
                <div class="stat-change positive">
                    <i class="fas fa-arrow-up"></i> This month
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo number_format($total_expenses, 0, '.', ','); ?> FCFA</div>
                        <div class="stat-label">Total Expenses</div>
                    </div>
                    <div class="stat-icon expense-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
                <div class="stat-change negative">
                    <i class="fas fa-arrow-up"></i> This month
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo number_format($savings_rate, 1); ?>%</div>
                        <div class="stat-label">Savings Rate</div>
                    </div>
                    <div class="stat-icon savings-icon">
                        <i class="fas fa-piggy-bank"></i>
                    </div>
                </div>
                <div class="stat-change <?php echo $savings_rate >= 20 ? 'positive' : 'negative'; ?>">
                    <i class="fas fa-<?php echo $savings_rate >= 20 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                    <?php echo $savings_rate >= 20 ? 'Good job!' : 'Aim for 20%'; ?>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo $streak_days; ?> days</div>
                        <div class="stat-label">Tracking Streak</div>
                    </div>
                    <div class="stat-icon streak-icon">
                        <i class="fas fa-fire"></i>
                    </div>
                </div>
                <div class="stat-change positive">
                    <i class="fas fa-arrow-up"></i> Keep it up!
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h3>Quick Actions</h3>
            <div class="action-buttons">
                <button class="action-btn" onclick="showAddTransactionModal()">
                    <i class="fas fa-plus-circle" style="color: #00C9B1;"></i>
                    <span>Add Transaction</span>
                </button>
                
                <button class="action-btn" onclick="location.href='budgets.php'">
                    <i class="fas fa-chart-bar" style="color: #0055A4;"></i>
                    <span>Set Budget</span>
                </button>
                
                <button class="action-btn" onclick="location.href='goals.php'">
                    <i class="fas fa-bullseye" style="color: #FF6B35;"></i>
                    <span>Create Goal</span>
                </button>
                
                <button class="action-btn" onclick="showQuickTransfer()">
                    <i class="fas fa-exchange-alt" style="color: #EF476F;"></i>
                    <span>Quick Transfer</span>
                </button>
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- Recent Transactions -->
            <div class="recent-transactions">
                <div class="section-header">
                    <h3>Recent Transactions</h3>
                    <a href="transactions.php" class="view-all">View All →</a>
                </div>
                
                <div class="transactions-list">
                    <?php if (count($recent_transactions) > 0): ?>
                        <?php foreach($recent_transactions as $transaction): 
                            $icon = $transaction['type'] == 'income' ;
                            $color = $transaction['type'] == 'income' ? '#4CAF50' : '#EF476F';
                            $date = isset($transaction['transaction_date']) ? date('M d, Y', strtotime($transaction['transaction_date'])) : date('M d, Y');
                        ?>
                            <div class="transaction-item">
                                <div class="transaction-icon" style="background: <?php echo $color; ?>;">
                                    <?php echo $icon; ?>
                                </div>
                                <div class="transaction-details">
                                    <div class="transaction-name"><?php echo htmlspecialchars($transaction['description'] ?? 'Transaction'); ?></div>
                                    <div class="transaction-category"><?php echo $date; ?></div>
                                </div>
                                <div class="transaction-amount <?php echo $transaction['type']; ?>">
                                    <?php echo ($transaction['type'] == 'income' ? '+' : '-'); ?>
                                    <?php echo number_format($transaction['amount'], 0, '.', ','); ?> FCFA
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-exchange-alt"></i>
                            <h4>No transactions yet</h4>
                            <p>Add your first transaction to get started!</p>
                            <button class="btn-primary" onclick="showAddTransactionModal()" style="margin-top: 1rem;">
                                <i class="fas fa-plus"></i> Add Transaction
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Active Goals -->
            <div class="goals-section">
                <div class="section-header">
                    <h3>Active Goals</h3>
                    <a href="goals.php" class="view-all">View All →</a>
                </div>
                
                <div class="goals-grid">
                    <?php if (count($active_goals) > 0): ?>
                        <?php foreach($active_goals as $goal): 
                            $progress = isset($goal['target_amount']) && $goal['target_amount'] > 0 ? ($goal['current_amount'] / $goal['target_amount']) * 100 : 0;
                            $days_left = isset($goal['deadline']) ? ceil((strtotime($goal['deadline']) - time()) / (60 * 60 * 24)) : 0;
                        ?>
                            <div class="goal-card">
                                <div class="goal-header">
                                    <div class="goal-icon">
                                        <i class="fas fa-bullseye"></i>
                                    </div>
                                    <div class="goal-info">
                                        <h4><?php echo htmlspecialchars($goal['name'] ?? 'Goal'); ?></h4>
                                        <div class="goal-deadline">
                                            <?php echo $days_left > 0 ? "$days_left days left" : "No deadline"; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="goal-progress">
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo min($progress, 100); ?>%"></div>
                                    </div>
                                    <div class="progress-text">
                                        <span><?php echo number_format($goal['current_amount'] ?? 0, 0, '.', ','); ?> FCFA</span>
                                        <span><?php echo number_format($goal['target_amount'] ?? 0, 0, '.', ','); ?> FCFA</span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-bullseye"></i>
                            <h4>No active goals</h4>
                            <p>Create your first savings goal!</p>
                            <button class="btn-primary" onclick="location.href='goals.php'" style="margin-top: 1rem;">
                                <i class="fas fa-plus"></i> Create Goal
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Spending Chart -->
        <div class="chart-container">
            <div class="section-header">
                <h3>Spending by Category</h3>
            </div>
            <canvas id="spendingChart"></canvas>
        </div>
    </div>

    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('active');
        }
        
        // Modal functions
        function showAddTransactionModal() {
            alert('Add Transaction Modal - To be implemented!');
        }
        
        function showAddIncomeModal() {
            alert('Add Income Modal - To be implemented!');
        }
        
        function showAddExpenseModal() {
            alert('Add Expense Modal - To be implemented!');
        }
        
        function showQuickTransfer() {
            alert('Quick Transfer Modal - To be implemented!');
        }
    </script>
</body>
</html>