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

// Check if loan ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    redirectWithMessage('loans.php', 'Invalid loan ID', 'danger');
}

$loan_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Get loan details
$sql = "SELECT * FROM loans WHERE id = $loan_id AND user_id = $user_id";
$result = mysqli_query($conn, $sql);

// Check if loan exists and belongs to the user
if (mysqli_num_rows($result) == 0) {
    redirectWithMessage('loans.php', 'Loan not found or you do not have permission to view it', 'danger');
}

$loan = mysqli_fetch_assoc($result);

// Get user data
$sql = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($result);

// Handle loan cancellation
if (isset($_POST['cancel_loan']) && $loan['status'] === 'pending') {
    $cancel_sql = "DELETE FROM loans WHERE id = $loan_id AND user_id = $user_id AND status = 'pending'";
    if (mysqli_query($conn, $cancel_sql)) {
        redirectWithMessage('loans.php', 'Loan application has been cancelled successfully', 'success');
    } else {
        redirectWithMessage('view-loan.php?id=' . $loan_id, 'Failed to cancel loan application. Please try again.', 'danger');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Loan - <?php echo SITE_NAME; ?></title>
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

        .btn-accent {
            background-color: var(--accent-color);
        }

        .btn-accent:hover {
            background-color: #ea580c; /* Darker orange */
        }

        .btn-danger {
            background-color: var(--danger-color);
        }

        .btn-danger:hover {
            background-color: #dc2626; /* Darker red */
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

        /* Loan Details Styles */
        .loan-details-container {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .loan-header {
            background-color: var(--primary-color);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .loan-header h3 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .loan-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .status-approved {
            background-color: #dcfce7;
            color: #166534;
        }
        
        .status-rejected {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        
        .status-disbursed {
            background-color: #dbeafe;
            color: #1e40af;
        }
        
        .status-repaying {
            background-color: #e0e7ff;
            color: #4338ca;
        }
        
        .status-completed {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .status-defaulted {
            background-color: #fecaca;
            color: #991b1b;
        }
        
        .loan-body {
            padding: 20px;
        }
        
        .loan-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .loan-info-item {
            margin-bottom: 20px;
        }
        
        .loan-info-label {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 5px;
        }
        
        .loan-info-value {
            font-size: 1.1rem;
            font-weight: 500;
            color: var(--dark-color);
        }
        
        .loan-actions {
            margin-top: 30px;
            display: flex;
            gap: 10px;
        }
        
        .loan-section {
            margin-bottom: 30px;
        }
        
        .loan-section-title {
            font-size: 1.3rem;
            color: var(--dark-color);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .loan-timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline-item {
            position: relative;
            padding-bottom: 20px;
        }
        
        .timeline-item:before {
            content: '';
            position: absolute;
            left: -30px;
            top: 0;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background-color: var(--primary-color);
            z-index: 1;
        }
        
        .timeline-item:after {
            content: '';
            position: absolute;
            left: -23px;
            top: 15px;
            width: 2px;
            height: calc(100% - 15px);
            background-color: #e2e8f0;
        }
        
        .timeline-item:last-child:after {
            display: none;
        }
        
        .timeline-date {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 5px;
        }
        
        .timeline-title {
            font-size: 1.1rem;
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .timeline-description {
            font-size: 0.95rem;
            color: var(--text-color);
        }
        
        .loan-documents {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .document-item {
            background-color: #f8fafc;
            border-radius: var(--border-radius);
            padding: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        
        .document-icon {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .document-name {
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 10px;
        }
        
        .document-actions {
            display: flex;
            gap: 10px;
        }
        
        /* Footer */
        footer {
            background-color: var(--dark-color);
            color: white;
            padding: 20px 0;
            margin-top: 60px;
            margin-left: 250px;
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
            
            .loan-info-grid {
                grid-template-columns: 1fr;
            }
            
            .loan-actions {
                flex-direction: column;
            }
            
            .loan-actions .btn {
                width: 100%;
            }
            
            footer {
                margin-left: 0;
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
                <li><a href="loans.php" class="active"><i class="fas fa-money-check-alt"></i> My Loans</a></li>
                <li><a href="repayments.php"><i class="fas fa-receipt"></i> Repayments</a></li>
                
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
                <h2 class="page-title">Loan Details</h2>
                <a href="loans.php" class="btn btn-sm">Back to Loans</a>
            </div>
            
            <?php displayMessage(); ?>
            
            <div class="loan-details-container">
                <div class="loan-header">
                    <h3>
                        <?php echo !empty($loan['application_number']) ? $loan['application_number'] : '#LOAN-'.$loan['id']; ?>
                    </h3>
                    <span class="loan-status status-<?php echo strtolower($loan['status']); ?>">
                        <?php echo ucfirst($loan['status']); ?>
                    </span>
                </div>
                
                <div class="loan-body">
                    <div class="loan-section">
                        <h4 class="loan-section-title">Loan Information</h4>
                        <div class="loan-info-grid">
                            <div class="loan-info-item">
                                <div class="loan-info-label">Loan Amount</div>
                                <div class="loan-info-value"><?php echo formatCurrency($loan['loan_amount']); ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Purpose</div>
                                <div class="loan-info-value"><?php echo $loan['purpose']; ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Repayment Period</div>
                                <div class="loan-info-value"><?php echo $loan['repayment_period']; ?> months</div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Interest Rate</div>
                                <div class="loan-info-value"><?php echo $loan['interest_rate']; ?>%</div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Monthly Payment</div>
                                <div class="loan-info-value"><?php echo formatCurrency($loan['monthly_payment']); ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Total Payment</div>
                                <div class="loan-info-value"><?php 
                                    $total = isset($loan['total_payment']) ? $loan['total_payment'] : 
                                            ($loan['loan_amount'] + ($loan['loan_amount'] * $loan['interest_rate'] * $loan['repayment_period'] / 1200));
                                    echo formatCurrency($total); 
                                ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Application Date</div>
                                <div class="loan-info-value"><?php echo date('d M, Y', strtotime($loan['application_date'])); ?></div>
                            </div>
                            
                            <?php if (!empty($loan['approval_date'])): ?>
                            <div class="loan-info-item">
                                <div class="loan-info-label">Approval Date</div>
                                <div class="loan-info-value"><?php echo date('d M, Y', strtotime($loan['approval_date'])); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($loan['disbursement_date'])): ?>
                            <div class="loan-info-item">
                                <div class="loan-info-label">Disbursement Date</div>
                                <div class="loan-info-value"><?php echo date('d M, Y', strtotime($loan['disbursement_date'])); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (isset($loan['rejection_date']) && !empty($loan['rejection_date'])): ?>
                            <div class="loan-info-item">
                                <div class="loan-info-label">Rejection Date</div>
                                <div class="loan-info-value"><?php echo date('d M, Y', strtotime($loan['rejection_date'])); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if (isset($loan['rejection_reason']) && !empty($loan['rejection_reason'])): ?>
                    <div class="loan-section">
                        <h4 class="loan-section-title">Rejection Reason</h4>
                        <p><?php echo $loan['rejection_reason']; ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($loan['admin_notes'])): ?>
                    <div class="loan-section">
                        <h4 class="loan-section-title">Admin Notes</h4>
                        <p><?php echo $loan['admin_notes']; ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="loan-actions">
                        <?php if ($loan['status'] === 'pending'): ?>
                            <a href="edit-scholarship.php?id=<?php echo $loan['id']; ?>" class="btn btn-primary">Edit Application</a>
                            
                            <form method="post" onsubmit="return confirm('Are you sure you want to cancel this loan application? This action cannot be undone.');">
                                <button type="submit" name="cancel_loan" class="btn btn-danger">Cancel Application</button>
                            </form>
                        <?php endif; ?>
                        
                        <?php if (in_array($loan['status'], ['approved', 'disbursed', 'repaying'])): ?>
                            <a href="repayments.php?loan_id=<?php echo $loan['id']; ?>" class="btn btn-accent">View Repayments</a>
                        <?php endif; ?>
                        
                        <a href="loans.php" class="btn">Back to Loans</a>
                    </div>
                </div>
            </div>
            
            <?php
            // Get documents for this loan
            $docs_sql = "SELECT * FROM documents WHERE loan_id = $loan_id";
            $docs_result = mysqli_query($conn, $docs_sql);
            
            if (mysqli_num_rows($docs_result) > 0):
            ?>
            <div class="loan-details-container">
                <div class="loan-body">
                    <div class="loan-section">
                        <h4 class="loan-section-title">Uploaded Documents</h4>
                        <div class="loan-documents">
                            <?php while ($doc = mysqli_fetch_assoc($docs_result)): ?>
                                <div class="document-item">
                                    <div class="document-icon">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                    <div class="document-name"><?php echo $doc['document_type']; ?></div>
                                    <div class="document-actions">
                                        <a href="<?php echo $doc['file_path']; ?>" target="_blank" class="btn btn-sm">View</a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All Rights Reserved.</p>
        </div>
    </footer>

    <!-- JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile menu toggle for main navigation
            const mobileMenuBtn = document.getElementById('mobile-menu-btn');
            const mainNav = document.getElementById('main-nav');
            
            mobileMenuBtn.addEventListener('click', function() {
                mainNav.classList.toggle('show');
            });
            
            // Close mobile menu when clicking outside
            document.addEventListener('click', function(event) {
                const isClickInsideNav = mainNav.contains(event.target);
                const isClickOnMenuBtn = mobileMenuBtn.contains(event.target);
                
                if (!isClickInsideNav && !isClickOnMenuBtn && mainNav.classList.contains('show')) {
                    mainNav.classList.remove('show');
                }
            });
            
            // Dashboard sidebar toggle
            const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
            const sidebar = document.getElementById('sidebar');
            
            mobileMenuToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
        });
    </script>
</body>
</html>

