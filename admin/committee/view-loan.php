<?php
include '../../includes/config.php';

// Check if user is logged in and is committee member
if (!isLoggedIn()) {
    redirectTo('../../login.php');
} elseif (!isCommittee()) {
    redirectTo('../../user/dashboard.php');
}

// Check if loan ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    redirectWithMessage('dashboard.php', 'Invalid loan ID', 'danger');
}

$loan_id = intval($_GET['id']);

// Get committee user data
$committee_id = $_SESSION['user_id'];
$committee_sql = "SELECT * FROM users WHERE id = $committee_id";
$committee_result = mysqli_query($conn, $committee_sql);
$committee = mysqli_fetch_assoc($committee_result);

// Get loan details with user information
$sql = "SELECT l.*, u.full_name, u.email, u.phone, u.student_id 
        FROM loans l 
        JOIN users u ON l.user_id = u.id 
        WHERE l.id = $loan_id";
$result = mysqli_query($conn, $sql);

// Check if loan exists
if (mysqli_num_rows($result) == 0) {
    redirectWithMessage('dashboard.php', 'Loan not found', 'danger');
}

$loan = mysqli_fetch_assoc($result);

// Process loan disbursement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['loan_id'])) {
    $action = sanitizeInput($_POST['action']);
    
    if ($action === 'disburse' && $loan['status'] === 'approved') {
        // Disburse loan
        $update_sql = "UPDATE loans SET status = 'disbursed', disbursement_date = NOW(), updated_at = NOW() WHERE id = $loan_id";
        if (mysqli_query($conn, $update_sql)) {
            redirectWithMessage('view-loan.php?id=' . $loan_id, 'Loan has been disbursed successfully.', 'success');
        } else {
            redirectWithMessage('view-loan.php?id=' . $loan_id, 'Error disbursing loan: ' . mysqli_error($conn), 'danger');
        }
    }
}

// Get documents for this loan
$docs_sql = "SELECT * FROM loan_documents WHERE loan_id = $loan_id";
$docs_result = mysqli_query($conn, $docs_sql);

// Get repayments for this loan if any
$repayments_sql = "SELECT * FROM repayments WHERE loan_id = $loan_id ORDER BY payment_date DESC";
$repayments_result = mysqli_query($conn, $repayments_sql);
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'dark-mode' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Loan - Committee - <?php echo SITE_NAME; ?></title>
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
            --committee-color: #10b981; /* Green for committee */
            --bg-color: #f1f5f9;
            --card-bg-color: white;
            --border-color: #e2e8f0;
        }

        /* Dark Mode Styles */
        .dark-mode {
            --bg-color: #1e293b;
            --card-bg-color: #0f172a;
            --text-color: #e2e8f0;
            --border-color: #334155;
            --dark-color: #f8fafc;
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
            background-color: var(--bg-color);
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

        .btn-committee {
            background-color: var(--committee-color);
        }

        .btn-committee:hover {
            background-color: #0d9488; /* Darker green */
        }

        .btn-success {
            background-color: var(--success-color);
        }

        .btn-success:hover {
            background-color: #15803d; /* Darker green */
        }

        .btn-warning {
            background-color: var(--warning-color);
        }

        .btn-warning:hover {
            background-color: #ca8a04; /* Darker yellow */
        }

        .btn-danger {
            background-color: var(--danger-color);
        }

        .btn-danger:hover {
            background-color: #b91c1c; /* Darker red */
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.875rem;
        }

        /* Header Styles */
        header {
            background-color: var(--card-bg-color);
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
            color: var(--committee-color);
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
            background-color: var(--committee-color);
            color: white;
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--committee-color);
            cursor: pointer;
        }

        .committee-badge {
            display: inline-block;
            background-color: var(--committee-color);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-left: 10px;
            vertical-align: middle;
        }

        /* Dashboard Specific Styles */
        .dashboard-container {
            display: flex;
            min-height: calc(100vh - 140px);
        }
        
        .sidebar {
            width: 250px;
            background-color: var(--card-bg-color);
            border-right: 1px solid var(--border-color);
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
            background-color: rgba(16, 185, 129, 0.1);
            color: var(--committee-color);
            border-left: 3px solid var(--committee-color);
        }
        
        .sidebar-menu a i {
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        .main-content {
            flex: 1;
            padding: 30px;
            background-color: var(--bg-color);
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
            border-bottom: 1px solid var(--border-color);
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
            color: var(--committee-color);
            cursor: pointer;
        }

        /* Loan Details Styles */
        .loan-details-container {
            background-color: var(--card-bg-color);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .loan-header {
            background-color: var(--committee-color);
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
            flex-wrap: wrap;
        }
        
        .loan-section {
            margin-bottom: 30px;
        }
        
        .loan-section-title {
            font-size: 1.3rem;
            color: var(--dark-color);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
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
            background-color: var(--committee-color);
            z-index: 1;
        }
        
        .timeline-item:after {
            content: '';
            position: absolute;
            left: -23px;
            top: 15px;
            width: 2px;
            height: calc(100% - 15px);
            background-color: var(--border-color);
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
            background-color: rgba(16, 185, 129, 0.05);
            border-radius: var(--border-radius);
            padding: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        
        .document-icon {
            font-size: 2rem;
            color: var(--committee-color);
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
        
        /* Repayments Table */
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
            border-bottom: 1px solid var(--border-color);
        }
        
        table th {
            background-color: rgba(16, 185, 129, 0.1);
            font-weight: 600;
            color: var(--dark-color);
        }
        
        table tr:hover {
            background-color: rgba(16, 185, 129, 0.05);
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .modal-content {
            background-color: var(--card-bg-color);
            margin: 10% auto;
            padding: 20px;
            border-radius: var(--border-radius);
            max-width: 500px;
            box-shadow: var(--box-shadow);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .modal-title {
            font-size: 1.5rem;
            color: var(--dark-color);
        }
        
        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover,
        .close:focus {
            color: var(--dark-color);
            text-decoration: none;
        }
        
        .modal-body {
            margin-bottom: 20px;
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding-top: 10px;
            border-top: 1px solid var(--border-color);
        }
        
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
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            font-size: 1rem;
            background-color: var(--card-bg-color);
            color: var(--text-color);
            transition: border-color 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--committee-color);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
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
                border-bottom: 1px solid var(--border-color);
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
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <div class="logo">
                <i class="fas fa-users-cog" style="font-size: 2rem; color: var(--committee-color);"></i>
                <h1><?php echo SITE_NAME; ?> <span class="committee-badge">Committee</span></h1>
            </div>
            <button class="mobile-menu-btn" id="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
            <nav id="main-nav">
                <ul>
                    
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="loan-requests.php">Loan Requests</a></li>
                    <li><a href="approved-loans.php">Approved Loans</a></li>
                    <li><a href="rejected-loans.php">Rejected Loans</a></li>
                    <li><a href="../../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Dashboard -->
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="">
                <div class="">
                    
                </div>
                <div class="">
                    
                </div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="loan-requests.php"><i class="fas fa-hand-holding-usd"></i> Loan Requests</a></li>
                <li><a href="approved-loans.php"><i class="fas fa-check-circle"></i> Approved Loans</a></li>
                <li><a href="rejected-loans.php"><i class="fas fa-times-circle"></i> Rejected Loans</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <button class="mobile-menu-toggle" id="mobile-menu-toggle">
                <i class="fas fa-bars"></i> Menu
            </button>
            
            <div class="page-header">
                <h2 class="page-title">Loan Details</h2>
                <div>
                    <?php if ($loan['status'] === 'pending'): ?>
                        <a href="loan-requests.php" class="btn btn-committee btn-sm">Back to Loan Requests</a>
                    <?php elseif ($loan['status'] === 'approved' || $loan['status'] === 'disbursed' || $loan['status'] === 'repaying'): ?>
                        <a href="approved-loans.php" class="btn btn-committee btn-sm">Back to Approved Loans</a>
                    <?php elseif ($loan['status'] === 'rejected'): ?>
                        <a href="rejected-loans.php" class="btn btn-committee btn-sm">Back to Rejected Loans</a>
                    <?php else: ?>
                        <a href="dashboard.php" class="btn btn-committee btn-sm">Back to Dashboard</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php displayMessage(); ?>
            
            <div class="loan-details-container">
                <div class="loan-header">
                    <h3>
                        <?php echo !empty($loan['application_number']) ? $loan['application_number'] : '#LOAN-'.safeArrayAccess($loan, 'id'); ?>
                    </h3>
                    <span class="loan-status status-<?php echo strtolower(safeArrayAccess($loan, 'status')); ?>">
                        <?php echo ucfirst(safeArrayAccess($loan, 'status')); ?>
                    </span>
                </div>
                
                <div class="loan-body">
                    <div class="loan-section">
                        <h4 class="loan-section-title">Student Information</h4>
                        <div class="loan-info-grid">
                            <div class="loan-info-item">
                                <div class="loan-info-label">Full Name</div>
                                <div class="loan-info-value"><?php echo safeArrayAccess($loan, 'full_name'); ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Email</div>
                                <div class="loan-info-value"><?php echo safeArrayAccess($loan, 'email'); ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Phone</div>
                                <div class="loan-info-value"><?php echo safeArrayAccess($loan, 'phone'); ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Student ID</div>
                                <div class="loan-info-value"><?php echo safeArrayAccess($loan, 'student_id'); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="loan-section">
                        <h4 class="loan-section-title">Loan Information</h4>
                        <div class="loan-info-grid">
                            <div class="loan-info-item">
                                <div class="loan-info-label">Loan Amount</div>
                                <div class="loan-info-value"><?php echo formatCurrency(safeArrayAccess($loan, 'loan_amount')); ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Purpose</div>
                                <div class="loan-info-value"><?php echo safeArrayAccess($loan, 'purpose'); ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Loan Term</div>
                                <div class="loan-info-value"><?php echo safeArrayAccess($loan, 'loan_term'); ?> months</div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Interest Rate</div>
                                <div class="loan-info-value"><?php echo safeArrayAccess($loan, 'interest_rate'); ?>%</div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Monthly Payment</div>
                                <div class="loan-info-value"><?php echo formatCurrency(safeArrayAccess($loan, 'monthly_payment')); ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Total Payment</div>
                                <div class="loan-info-value"><?php echo formatCurrency(safeArrayAccess($loan, 'total_payment')); ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Application Date</div>
                                <div class="loan-info-value"><?php echo date('d M, Y', strtotime(safeArrayAccess($loan, 'application_date'))); ?></div>
                            </div>
                            
                            <?php if (!empty($loan['approval_date'])): ?>
                            <div class="loan-info-item">
                                <div class="loan-info-label">Approval Date</div>
                                <div class="loan-info-value"><?php echo date('d M, Y', strtotime(safeArrayAccess($loan, 'approval_date'))); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($loan['disbursement_date'])): ?>
                            <div class="loan-info-item">
                                <div class="loan-info-label">Disbursement Date</div>
                                <div class="loan-info-value"><?php echo date('d M, Y', strtotime(safeArrayAccess($loan, 'disbursement_date'))); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($loan['admin_notes'])): ?>
                    <div class="loan-section">
                        <h4 class="loan-section-title">Admin Notes</h4>
                        <p style="white-space: pre-line;"><?php echo safeArrayAccess($loan, 'admin_notes'); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="loan-actions">
                        <?php if ($loan['status'] === 'approved'): ?>
                            <button onclick="openDisburseModal()" class="btn btn-success">Disburse Loan</button>
                        <?php endif; ?>
                        
                        <?php if ($loan['status'] === 'pending'): ?>
                            <a href="loan-requests.php" class="btn btn-committee">Back to Loan Requests</a>
                        <?php elseif ($loan['status'] === 'approved' || $loan['status'] === 'disbursed' || $loan['status'] === 'repaying'): ?>
                            <a href="approved-loans.php" class="btn btn-committee">Back to Approved Loans</a>
                        
                        <?php else: ?>
                            <a href="dashboard.php" class="btn btn-committee">Back to Dashboard</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php if (mysqli_num_rows($docs_result) > 0): ?>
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
                                    <div class="document-name"><?php echo safeArrayAccess($doc, 'document_name'); ?></div>
                                    <div class="document-actions">
                                        <a href="../../<?php echo safeArrayAccess($doc, 'file_path'); ?>" target="_blank" class="btn btn-sm">View</a>
                                        <a href="download-document.php?id=<?php echo safeArrayAccess($doc, 'id'); ?>" class="btn btn-primary btn-sm">Download</a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (mysqli_num_rows($repayments_result) > 0): ?>
            <div class="loan-details-container">
                <div class="loan-body">
                    <div class="loan-section">
                        <h4 class="loan-section-title">Repayment History</h4>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Payment ID</th>
                                        <th>Amount</th>
                                        <th>Payment Date</th>
                                        <th>Payment Method</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($payment = mysqli_fetch_assoc($repayments_result)): ?>
                                        <tr>
                                            <td>#PAY-<?php echo safeArrayAccess($payment, 'id'); ?></td>
                                            <td><?php echo formatCurrency(safeArrayAccess($payment, 'amount')); ?></td>
                                            <td><?php echo date('d M, Y', strtotime(safeArrayAccess($payment, 'payment_date'))); ?></td>
                                            <td><?php echo safeArrayAccess($payment, 'payment_method'); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower(safeArrayAccess($payment, 'status')); ?>">
                                                    <?php echo ucfirst(safeArrayAccess($payment, 'status')); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Disburse Modal -->
    <div id="disburseModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Disburse Loan</h3>
                <span class="close" onclick="closeModal('disburseModal')">&times;</span>
            </div>
            <form method="post" action="view-loan.php?id=<?php echo $loan_id; ?>">
                <div class="modal-body">
                    <p>Are you sure you want to disburse this loan?</p>
                    <p>This will mark the loan as disbursed and notify the student.</p>
                    <input type="hidden" name="loan_id" value="<?php echo $loan_id; ?>">
                    <input type="hidden" name="action" value="disburse">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('disburseModal')">Cancel</button>
                    <button type="submit" class="btn btn-success">Disburse Loan</button>
                </div>
            </form>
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
        
        // Modal functions
        function openDisburseModal() {
            document.getElementById('disburseModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>

