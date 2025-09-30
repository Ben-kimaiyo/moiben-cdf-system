<?php
include '../includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirectTo('../login.php');
}

// Check if user is admin, redirect if true
if (isAdmin()) {
    redirectTo('../admin/dashboard.php');
}

// Get user data
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($result);

// Get user's active loans that are DISBURSED (adding this condition)
$active_loans_sql = "SELECT l.*, 
                    COALESCE((SELECT SUM(amount) FROM repayments WHERE loan_id = l.id AND status IN ('completed', 'pending')), 0) as total_paid 
                    FROM loans l 
                    WHERE l.user_id = $user_id AND l.status IN ('disbursed', 'repaying') 
                    ORDER BY l.application_date DESC";
$active_loans_result = mysqli_query($conn, $active_loans_sql);

// Get user's repayment history
$repayments_sql = "SELECT r.*, l.loan_amount, l.purpose, l.total_payment FROM repayments r 
                  JOIN loans l ON r.loan_id = l.id 
                  WHERE l.user_id = $user_id 
                  ORDER BY r.payment_date DESC";
$repayments_result = mysqli_query($conn, $repayments_sql);

// Process repayment form
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['make_payment'])) {
    $loan_id = isset($_POST['loan_id']) ? sanitizeInput($_POST['loan_id']) : '';
    $amount = isset($_POST['amount']) ? sanitizeInput($_POST['amount']) : '';
    $payment_method = isset($_POST['payment_method']) ? sanitizeInput($_POST['payment_method']) : '';
    $transaction_id = isset($_POST['transaction_id']) ? sanitizeInput($_POST['transaction_id']) : '';
    $is_full_payment = isset($_POST['pay_full_amount']) ? true : false;
    
    // Validate input
    $errors = [];
    
    if (empty($loan_id) || !is_numeric($loan_id)) {
        $errors[] = "Invalid loan selected";
    }
    
    if (empty($amount) || !is_numeric($amount) || $amount <= 0) {
        $errors[] = "Please enter a valid payment amount";
    }
    
    if (empty($payment_method)) {
        $errors[] = "Please select a payment method";
    }
    
    if ($payment_method != 'cash' && empty($transaction_id)) {
        $errors[] = "Transaction ID is required for mobile money payments";
    }
    
    // Check if loan is disbursed and get remaining balance
    if (empty($errors)) {
        $check_loan_sql = "SELECT l.*, 
                          COALESCE((SELECT SUM(amount) FROM repayments WHERE loan_id = l.id AND status IN ('completed', 'pending')), 0) as total_paid 
                          FROM loans l 
                          WHERE l.id = $loan_id AND l.user_id = $user_id";
        $loan_result = mysqli_query($conn, $check_loan_sql);
        
        if (mysqli_num_rows($loan_result) == 1) {
            $loan = mysqli_fetch_assoc($loan_result);
            $loan_status = $loan['status'];
            $remaining_balance = $loan['total_payment'] - $loan['total_paid'];
            
            // If full payment is selected, update amount to remaining balance
            if ($is_full_payment) {
                $amount = $remaining_balance;
            }
            
            // Check if payment amount exceeds remaining balance
            if ($amount > $remaining_balance) {
                $errors[] = "Payment amount ($amount) exceeds the remaining balance ($remaining_balance). Please enter a valid amount or select 'Pay Full Amount'.";
            }
            
            if ($loan_status != 'disbursed' && $loan_status != 'repaying') {
                $errors[] = "You can only repay loans that have been disbursed. This loan's status is: " . ucfirst($loan_status);
            }
        } else {
            $errors[] = "Invalid loan selected";
        }
    }
    
    // If no errors, process payment
    if (empty($errors)) {
        // Insert payment into database with pending status
        $sql = "INSERT INTO repayments (loan_id, amount, payment_method, transaction_id, status, payment_date) 
                VALUES ($loan_id, $amount, '$payment_method', '$transaction_id', 'pending', NOW())";
        
        if (mysqli_query($conn, $sql)) {
            // Update loan status if needed
            $check_loan_sql = "SELECT l.*, 
                              COALESCE((SELECT SUM(amount) FROM repayments WHERE loan_id = l.id AND status IN ('completed', 'pending')), 0) as total_paid 
                              FROM loans l WHERE l.id = $loan_id";
            $check_loan_result = mysqli_query($conn, $check_loan_sql);
            $loan = mysqli_fetch_assoc($check_loan_result);
            
            $total_paid = $loan['total_paid'] + $amount;
            
            // If loan is not in repaying status, update it
            if ($loan['status'] == 'disbursed') {
                $update_sql = "UPDATE loans SET status = 'repaying' WHERE id = $loan_id";
                mysqli_query($conn, $update_sql);
            }
            
            // If loan is fully paid, update status to completed
            if ($total_paid >= $loan['total_payment']) {
                $update_sql = "UPDATE loans SET status = 'completed' WHERE id = $loan_id";
                mysqli_query($conn, $update_sql);
            }
            
            // Set success message
            $_SESSION['message'] = "Payment of " . formatCurrency($amount) . " submitted successfully! It will be reviewed by the committee for approval.";
            $_SESSION['message_type'] = "success";
            
            // Redirect to refresh page
            redirectTo('repayments.php');
        } else {
            $errors[] = "Error: " . mysqli_error($conn);
        }
    }
}

// Get all loans for dropdown (to show which ones can't be repaid yet)
$all_loans_sql = "SELECT l.*, 
                 COALESCE((SELECT SUM(amount) FROM repayments WHERE loan_id = l.id AND status IN ('completed', 'pending')), 0) as total_paid 
                 FROM loans l 
                 WHERE l.user_id = $user_id 
                 ORDER BY l.application_date DESC";
$all_loans_result = mysqli_query($conn, $all_loans_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Repayments - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        /* Global Styles */
        :root {
            --primary-color: #1e40af; /* Deep blue */
            --secondary-color: #0ea5e9; /* Sky blue */
            --accent-color: #f97316; /* Orange */
            --light-color: #f8fafc;
            --dark-color: #0f172a;
            --success-color: #22c55e;
            --warning-color: #eab308;
            --danger-color: #ef4444;
            --text-color: #334155;
            --border-radius: 8px;
            --box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --mpesa-color: #4cd964; /* M-Pesa green */
            --airtel-color: #ff0000; /* Airtel red */
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: #f1f5f9;
        }

        a {
            text-decoration: none;
            color: var(--secondary-color);
            transition: color 0.3s;
        }

        a:hover {
            color: var(--primary-color);
        }

        ul {
            list-style: none;
        }

        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            text-align: center;
            transition: all 0.3s ease;
        }

        .btn:hover {
            background-color: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: var(--box-shadow);
        }

        .btn-primary {
            background-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: #153e75; /* Darker blue */
        }

        .btn-success {
            background-color: var(--success-color);
        }

        .btn-success:hover {
            background-color: #15803d; /* Darker green */
        }

        .btn-mpesa {
            background-color: var(--mpesa-color);
        }

        .btn-mpesa:hover {
            background-color: #3ab553; /* Darker M-Pesa green */
        }

        .btn-airtel {
            background-color: var(--airtel-color);
        }

        .btn-airtel:hover {
            background-color: #cc0000; /* Darker Airtel red */
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 0.875rem;
        }

        /* Header Styles */
        header {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
        }

        .logo {
            display: flex;
            align-items: center;
        }

        .logo h1 {
            font-size: 1.5rem;
            color: var(--primary-color);
            font-weight: 700;
        }

        nav ul {
            display: flex;
            gap: 20px;
        }

        nav ul li a {
            color: var(--text-color);
            font-weight: 500;
            padding: 8px 12px;
            border-radius: var(--border-radius);
            transition: all 0.3s;
        }

        nav ul li a:hover, 
        nav ul li a.active {
            background-color: var(--primary-color);
            color: white;
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-color);
            cursor: pointer;
        }

        /* Dashboard Layout */
        .dashboard-container {
            display: flex;
            min-height: calc(100vh - 140px);
        }
        
        .sidebar {
            width: 250px;
            background-color: white;
            border-right: 1px solid #e2e8f0;
            padding: 20px 0;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--text-color);
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover, 
        .sidebar-menu a.active {
            background-color: #f1f5f9;
            color: var(--primary-color);
            border-left: 3px solid var(--primary-color);
        }
        
        .sidebar-menu a i {
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        .main-content {
            flex: 1;
            padding: 30px;
            background-color: #f8fafc;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-title {
            font-size: 1.8rem;
            color: var(--dark-color);
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 15px;
        }
        
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .user-info {
            flex: 1;
        }
        
        .user-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .user-email {
            color: #64748b;
            font-size: 0.9rem;
        }
        
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-color);
            cursor: pointer;
        }

        /* Card Styles */
        .card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .card-title {
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #cbd5e1;
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
        }
        
        .form-text {
            font-size: 0.875rem;
            color: #64748b;
            margin-top: 5px;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
        }
        
        .form-col {
            flex: 1;
        }
        
        .alert {
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
        }
        
        .alert-danger {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        
        .alert-success {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        
        .alert-info {
            background-color: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th, 
        table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        table th {
            background-color: #f8fafc;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        table tr:hover {
            background-color: #f1f5f9;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .status-completed {
            background-color: #dcfce7;
            color: #166534;
        }
        
        .status-failed {
            background-color: #fee2e2;
            color: #b91c1c;
        }

        /* Payment Method Styles */
        .payment-methods {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .payment-method {
            flex: 1;
            min-width: 200px;
            border: 2px solid #e2e8f0;
            border-radius: var(--border-radius);
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .payment-method:hover {
            border-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: var(--box-shadow);
        }
        
        .payment-method.active {
            border-color: var(--primary-color);
            background-color: rgba(14, 165, 233, 0.1);
        }
        
        .payment-method-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .payment-method-mpesa .payment-method-icon {
            color: var(--mpesa-color);
        }
        
        .payment-method-airtel .payment-method-icon {
            color: var(--airtel-color);
        }
        
        .payment-instructions {
            background-color: #f8fafc;
            border-radius: var(--border-radius);
            padding: 15px;
            margin-top: 20px;
            display: none;
        }
        
        .payment-instructions.show {
            display: block;
        }
        
        .payment-instructions ol {
            padding-left: 20px;
        }
        
        .payment-instructions li {
            margin-bottom: 10px;
        }

        /* EMI Calculator Styles */
        .emi-details {
            background-color: #f8fafc;
            border-radius: var(--border-radius);
            padding: 20px;
            margin-top: 20px;
        }
        
        .emi-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .emi-row:last-child {
            border-bottom: none;
        }
        
        .emi-label {
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .emi-value {
            color: var(--primary-color);
            font-weight: 600;
        }

        /* Loan Status Styles */
        .loan-status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-left: 10px;
        }
        
        .loan-status-approved {
            background-color: #dbeafe;
            color: #1e40af;
        }
        
        .loan-status-disbursed {
            background-color: #dcfce7;
            color: #166534;
        }
        
        .loan-status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .loan-status-repaying {
            background-color: #e0f2fe;
            color: #0369a1;
        }
        
        .loan-status-completed {
            background-color: #f1f5f9;
            color: #475569;
        }
        
        .loan-status-rejected {
            background-color: #fee2e2;
            color: #b91c1c;
        }

        /* Progress Bar Styles */
        .progress-container {
            width: 100%;
            background-color: #e2e8f0;
            border-radius: 10px;
            margin: 15px 0;
            height: 20px;
            overflow: hidden;
        }
        
        .progress-bar {
            height: 100%;
            background-color: var(--primary-color);
            border-radius: 10px;
            transition: width 0.5s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* Checkbox Styles */
        .checkbox-container {
            display: flex;
            align-items: center;
            margin-top: 10px;
            cursor: pointer;
        }
        
        .checkbox-container input[type="checkbox"] {
            margin-right: 10px;
            cursor: pointer;
            width: 18px;
            height: 18px;
        }
        
        .checkbox-label {
            font-weight: 500;
            cursor: pointer;
        }

        /* Footer */
        footer {
            background-color: var(--dark-color);
            color: white;
            padding: 20px 0;
            margin-top: 60px;
        }
        
        /* Responsive Styles */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                text-align: center;
            }
            
            .logo {
                margin-bottom: 15px;
                justify-content: center;
            }
            
            nav ul {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .mobile-menu-btn {
                display: block;
                position: absolute;
                top: 20px;
                right: 20px;
            }
            
            nav {
                display: none;
                width: 100%;
            }
            
            nav.show {
                display: block;
            }
            
            .header-container {
                position: relative;
                padding-top: 60px;
            }
            
            .dashboard-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                border-right: none;
                border-bottom: 1px solid #e2e8f0;
                padding: 10px 0;
                display: none;
            }
            
            .sidebar.show {
                display: block;
            }
            
            .mobile-menu-toggle {
                display: block;
                margin-bottom: 20px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .payment-methods {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <div class="logo">
                <i class="fas fa-graduation-cap" style="font-size: 2rem; color: var(--primary-color);"></i>
                <h1><?php echo SITE_NAME; ?></h1>
            </div>
            <button class="mobile-menu-btn" id="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
            <nav id="main-nav">
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="../about.php">About Us</a></li>
                    <li><a href="../calculator.php">Loan Calculator</a></li>
                    <li><a href="../contact.php">Contact Us</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Dashboard -->
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="user-profile">
                <div class="user-avatar">
                    <img src="../assets/images/default.jpg" alt="<?php echo $user['full_name']; ?>">
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo $user['full_name']; ?></div>
                    <div class="user-email"><?php echo $user['email']; ?></div>
                </div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="apply.php"><i class="fas fa-hand-holding-usd"></i> Apply for Loan</a></li>
                <li><a href="loans.php"><i class="fas fa-money-check-alt"></i> My Loans</a></li>
                <li><a href="repayments.php" class="active"><i class="fas fa-receipt"></i> Repayments</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> My Profile</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <button class="mobile-menu-toggle" id="mobile-menu-toggle">
                <i class="fas fa-bars"></i> Menu
            </button>
            
            <div class="page-header">
                <h2 class="page-title">Loan Repayments</h2>
                <a href="loans.php" class="btn btn-primary">View All Loans</a>
            </div>
            
            <?php displayMessage(); ?>
            
            <?php if (isset($errors) && !empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul style="margin-bottom: 0; padding-left: 20px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <!-- Loan Status Information Card -->
            <div class="card">
                <h3 class="card-title">Loan Repayment Information</h3>
                <div class="alert alert-info">
                    <p><strong>Note:</strong> You can only make repayments for loans that have been disbursed. Loans with status "Pending" or "Approved" (but not yet disbursed) cannot be repaid. All repayments will be reviewed by the committee for approval.</p>
                </div>
                
                <h4 style="margin-top: 20px; margin-bottom: 10px;">Your Loans Status:</h4>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Loan ID</th>
                                <th>Purpose</th>
                                <th>Amount</th>
                                <th>Total Payable</th>
                                <th>Paid So Far</th>
                                <th>Remaining</th>
                                <th>Status</th>
                                <th>Progress</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($all_loans_result, 0);
                            while ($loan = mysqli_fetch_assoc($all_loans_result)): 
                                $can_repay = ($loan['status'] == 'disbursed' || $loan['status'] == 'repaying');
                                $total_paid = $loan['total_paid'] ?: 0;
                                $remaining = $loan['total_payment'] - $total_paid;
                                $progress_percentage = ($total_paid / $loan['total_payment']) * 100;
                            ?>
                                <tr>
                                    <td>#LOAN-<?php echo $loan['id']; ?></td>
                                    <td><?php echo $loan['purpose']; ?></td>
                                    <td><?php echo formatCurrency($loan['loan_amount']); ?></td>
                                    <td><?php echo formatCurrency($loan['total_payment']); ?></td>
                                    <td><?php echo formatCurrency($total_paid); ?></td>
                                    <td><?php echo formatCurrency($remaining); ?></td>
                                    <td>
                                        <span class="loan-status loan-status-<?php echo strtolower($loan['status']); ?>">
                                            <?php echo ucfirst($loan['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="progress-container">
                                            <div class="progress-bar" style="width: <?php echo min(100, $progress_percentage); ?>%">
                                                <?php echo round($progress_percentage); ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <?php if (mysqli_num_rows($active_loans_result) > 0): ?>
                <div class="card">
                    <h3 class="card-title">Make a Payment</h3>
                    
                    <form method="post" action="repayments.php" id="payment-form">
                        <div class="form-group">
                            <label for="loan_id">Select Loan</label>
                            <select id="loan_id" name="loan_id" class="form-control" required>
                                <option value="" disabled selected>Select a loan to repay</option>
                                <?php 
                                mysqli_data_seek($active_loans_result, 0);
                                while ($loan = mysqli_fetch_assoc($active_loans_result)): 
                                    // Calculate EMI details
                                    $principal = $loan['loan_amount'];
                                    $rate = $loan['interest_rate'] / 100 / 12; // Monthly interest rate
                                    $time = $loan['repayment_period'] * 12; // Total months
                                    $emi = $loan['monthly_payment'];
                                    
                                    // Get total paid amount
                                    $total_paid = $loan['total_paid'] ?: 0;
                                    
                                    // Calculate remaining amount
                                    $remaining = $loan['total_payment'] - $total_paid;
                                    if ($remaining < 0) $remaining = 0;
                                ?>
                                    <option value="<?php echo $loan['id']; ?>" data-amount="<?php echo $emi; ?>" data-total="<?php echo $loan['total_payment']; ?>" data-paid="<?php echo $total_paid; ?>" data-remaining="<?php echo $remaining; ?>" data-principal="<?php echo $principal; ?>" data-rate="<?php echo $loan['interest_rate']; ?>" data-time="<?php echo $loan['repayment_period']; ?>">
                                        #LOAN-<?php echo $loan['id']; ?> - <?php echo $loan['purpose']; ?> (<?php echo formatCurrency($loan['loan_amount']); ?>) - Remaining: <?php echo formatCurrency($remaining); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div id="emi-calculator" style="display: none;">
                            <div class="emi-details">
                                <div class="emi-row">
                                    <div class="emi-label">Loan Amount:</div>
                                    <div class="emi-value" id="loan-amount"></div>
                                </div>
                                <div class="emi-row">
                                    <div class="emi-label">Interest Rate:</div>
                                    <div class="emi-value" id="interest-rate"></div>
                                </div>
                                <div class="emi-row">
                                    <div class="emi-label">Loan Term:</div>
                                    <div class="emi-value" id="loan-term"></div>
                                </div>
                                <div class="emi-row">
                                    <div class="emi-label">Monthly Payment (EMI):</div>
                                    <div class="emi-value" id="monthly-payment"></div>
                                </div>
                                <div class="emi-row">
                                    <div class="emi-label">Total Payment Amount:</div>
                                    <div class="emi-value" id="total-payment"></div>
                                </div>
                                <div class="emi-row">
                                    <div class="emi-label">Total Paid So Far:</div>
                                    <div class="emi-value" id="total-paid"></div>
                                </div>
                                <div class="emi-row">
                                    <div class="emi-label">Remaining Balance:</div>
                                    <div class="emi-value" id="remaining-balance"></div>
                                </div>
                                <div class="progress-container">
                                    <div class="progress-bar" id="loan-progress" style="width: 0%">0%</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="amount">Payment Amount (<?php echo CURRENCY; ?>)</label>
                            <input type="number" id="amount" name="amount" class="form-control" min="1" step="0.01" required>
                            <div class="form-text">Enter the amount you wish to pay. Recommended: Your monthly EMI amount.</div>
                            
                            <div class="checkbox-container">
                                <input type="checkbox" id="pay_full_amount" name="pay_full_amount">
                                <label for="pay_full_amount" class="checkbox-label">Pay Full Remaining Amount</label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Payment Method</label>
                            <div class="payment-methods">
                                <div class="payment-method payment-method-mpesa" data-method="mpesa">
                                    <div class="payment-method-icon">
                                        <i class="fas fa-mobile-alt"></i>
                                    </div>
                                    <div class="payment-method-name">M-Pesa</div>
                                </div>
                                <div class="payment-method payment-method-airtel" data-method="airtel">
                                    <div class="payment-method-icon">
                                        <i class="fas fa-mobile"></i>
                                    </div>
                                    <div class="payment-method-name">Airtel Money</div>
                                </div>
                            </div>
                            <input type="hidden" id="payment_method" name="payment_method" required>
                        </div>
                        
                        <div id="mpesa-instructions" class="payment-instructions">
                            <h4>M-Pesa Payment Instructions:</h4>
                            <ol>
                                <li>Go to M-Pesa on your phone</li>
                                <li>Select "Lipa na M-Pesa"</li>
                                <li>Select "Pay Bill"</li>
                                <li>Enter Business Number: <strong>123456</strong></li>
                                <li>Enter Account Number: <strong>LOAN-[Your Loan ID]</strong></li>
                                <li>Enter Amount: <strong>Your payment amount</strong></li>
                                <li>Enter your M-Pesa PIN</li>
                                <li>Confirm the transaction</li>
                                <li>Enter the M-Pesa Transaction ID below</li>
                            </ol>
                        </div>
                        
                        <div id="airtel-instructions" class="payment-instructions">
                            <h4>Airtel Money Payment Instructions:</h4>
                            <ol>
                                <li>Go to Airtel Money on your phone</li>
                                <li>Select "Make Payments"</li>
                                <li>Select "Pay Bill"</li>
                                <li>Enter Business Name: <strong>SLFS</strong></li>
                                <li>Enter Reference Number: <strong>LOAN-[Your Loan ID]</strong></li>
                                <li>Enter Amount: <strong>Your payment amount</strong></li>
                                <li>Enter your Airtel Money PIN</li>
                                <li>Confirm the transaction</li>
                                <li>Enter the Airtel Money Transaction ID below</li>
                            </ol>
                        </div>
                        
                        <div class="form-group" id="transaction-id-group" style="display: none;">
                            <label for="transaction_id">Transaction ID</label>
                            <input type="text" id="transaction_id" name="transaction_id" class="form-control">
                            <div class="form-text">Enter the transaction ID received from your mobile money provider.</div>
                        </div>
                        
                        <div class="form-group" style="margin-top: 30px;">
                            <button type="submit" name="make_payment" class="btn btn-primary">Submit Payment</button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <p>You don't have any active loans that are ready for repayment. <a href="apply.php">Apply for a loan</a> or <a href="loans.php">view your existing loans</a>.</p>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <h3 class="card-title">Payment History</h3>
                
                <?php if (mysqli_num_rows($repayments_result) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Loan</th>
                                    <th>Amount</th>
                                    <th>Payment Method</th>
                                    <th>Transaction ID</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($payment = mysqli_fetch_assoc($repayments_result)): ?>
                                    <tr>
                                        <td>#LOAN-<?php echo $payment['loan_id']; ?> - <?php echo $payment['purpose']; ?></td>
                                        <td><?php echo formatCurrency($payment['amount']); ?></td>
                                        <td>
                                            <?php if ($payment['payment_method'] == 'mpesa'): ?>
                                                <span style="color: var(--mpesa-color);"><i class="fas fa-mobile-alt"></i> M-Pesa</span>
                                            <?php elseif ($payment['payment_method'] == 'airtel'): ?>
                                                <span style="color: var(--airtel-color);"><i class="fas fa-mobile"></i> Airtel Money</span>
                                            <?php else: ?>
                                                <?php echo ucfirst($payment['payment_method']); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $payment['transaction_id'] ?: 'N/A'; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower($payment['status']); ?>">
                                                <?php echo ucfirst($payment['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No payment history found. Make your first payment to see it here.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>
    
    <!-- JavaScript -->
    <script>
        // Mobile menu toggle
        document.getElementById('mobile-menu-btn').addEventListener('click', function() {
            document.getElementById('main-nav').classList.toggle('show');
        });
        
        // Sidebar toggle for mobile
        document.getElementById('mobile-menu-toggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });
        
        // Payment method selection
        const paymentMethods = document.querySelectorAll('.payment-method');
        const paymentMethodInput = document.getElementById('payment_method');
        const mpesaInstructions = document.getElementById('mpesa-instructions');
        const airtelInstructions = document.getElementById('airtel-instructions');
        const transactionIdGroup = document.getElementById('transaction-id-group');
        
        paymentMethods.forEach(method => {
            method.addEventListener('click', function() {
                // Remove active class from all methods
                paymentMethods.forEach(m => m.classList.remove('active'));
                
                // Add active class to selected method
                this.classList.add('active');
                
                // Set the payment method value
                const methodValue = this.getAttribute('data-method');
                paymentMethodInput.value = methodValue;
                
                // Show/hide instructions based on selected method
                mpesaInstructions.classList.remove('show');
                airtelInstructions.classList.remove('show');
                
                if (methodValue === 'mpesa') {
                    mpesaInstructions.classList.add('show');
                    transactionIdGroup.style.display = 'block';
                } else if (methodValue === 'airtel') {
                    airtelInstructions.classList.add('show');
                    transactionIdGroup.style.display = 'block';
                }
            });
        });
        
        // EMI Calculator
        const loanSelect = document.getElementById('loan_id');
        const emiCalculator = document.getElementById('emi-calculator');
        const amountInput = document.getElementById('amount');
        const payFullCheckbox = document.getElementById('pay_full_amount');
        
        // Elements for EMI details
        const loanAmountEl = document.getElementById('loan-amount');
        const interestRateEl = document.getElementById('interest-rate');
        const loanTermEl = document.getElementById('loan-term');
        const monthlyPaymentEl = document.getElementById('monthly-payment');
        const totalPaymentEl = document.getElementById('total-payment');
        const totalPaidEl = document.getElementById('total-paid');
        const remainingBalanceEl = document.getElementById('remaining-balance');
        const loanProgressEl = document.getElementById('loan-progress');
        
        loanSelect.addEventListener('change', function() {
            if (this.value) {
                const selectedOption = this.options[this.selectedIndex];
                const emiAmount = selectedOption.getAttribute('data-amount');
                const totalAmount = selectedOption.getAttribute('data-total');
                const paidAmount = selectedOption.getAttribute('data-paid');
                const remainingAmount = selectedOption.getAttribute('data-remaining');
                const principal = selectedOption.getAttribute('data-principal');
                const rate = selectedOption.getAttribute('data-rate');
                const time = selectedOption.getAttribute('data-time');
                
                // Set the amount input to the EMI amount
                amountInput.value = emiAmount;
                
                // Update EMI calculator details
                loanAmountEl.textContent = '<?php echo CURRENCY; ?> ' + parseFloat(principal).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                interestRateEl.textContent = rate + '% per annum';
                loanTermEl.textContent = time + ' months';
                monthlyPaymentEl.textContent = '<?php echo CURRENCY; ?> ' + parseFloat(emiAmount).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                totalPaymentEl.textContent = '<?php echo CURRENCY; ?> ' + parseFloat(totalAmount).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                totalPaidEl.textContent = '<?php echo CURRENCY; ?> ' + parseFloat(paidAmount).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                remainingBalanceEl.textContent = '<?php echo CURRENCY; ?> ' + parseFloat(remainingAmount).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                
                // Calculate and update progress percentage
                const progressPercentage = (paidAmount / totalAmount) * 100;
                loanProgressEl.style.width = progressPercentage + '%';
                loanProgressEl.textContent = Math.round(progressPercentage) + '%';
                
                // Show EMI calculator
                emiCalculator.style.display = 'block';
            } else {
                emiCalculator.style.display = 'none';
            }
        });
        
        // Handle "Pay Full Amount" checkbox
        payFullCheckbox.addEventListener('change', function() {
            if (this.checked) {
                // Get the remaining amount from the selected loan
                const selectedOption = loanSelect.options[loanSelect.selectedIndex];
                const remainingAmount = selectedOption.getAttribute('data-remaining');
                
                // Set the amount input to the remaining amount
                amountInput.value = remainingAmount;
                amountInput.setAttribute('readonly', true);
            } else {
                // Reset to monthly payment amount
                const selectedOption = loanSelect.options[loanSelect.selectedIndex];
                const emiAmount = selectedOption.getAttribute('data-amount');
                
                // Set the amount input back to the EMI amount
                amountInput.value = emiAmount;
                amountInput.removeAttribute('readonly');
            }
        });
        
        // Form validation
        document.getElementById('payment-form').addEventListener('submit', function(e) {
            const loanId = loanSelect.value;
            const amount = amountInput.value;
            const paymentMethod = paymentMethodInput.value;
            const transactionId = document.getElementById('transaction_id').value;
            
            let hasError = false;
            
            if (!loanId) {
                alert('Please select a loan to repay');
                hasError = true;
            }
            
            if (!amount || isNaN(amount) || parseFloat(amount) <= 0) {
                alert('Please enter a valid payment amount');
                hasError = true;
            }
            
            if (!paymentMethod) {
                alert('Please select a payment method');
                hasError = true;
            }
            
            if (paymentMethod && (paymentMethod === 'mpesa' || paymentMethod === 'airtel') && !transactionId) {
                alert('Please enter the transaction ID received from your mobile money provider');
                hasError = true;
            }
            
            if (hasError) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>

