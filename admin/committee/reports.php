<?php
include '../../includes/config.php';

// Check if user is logged in and is committee
if (!isLoggedIn()) {
    redirectTo('../../login.php');
} elseif ($_SESSION['user_type'] != 'committee') {
    setMessage("You don't have permission to access this page.", "error");
    redirectTo('../../index.php');
}

// Get committee user data
$committee_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = $committee_id";
$result = mysqli_query($conn, $sql);
$committee = mysqli_fetch_assoc($result);

// Update the check for loan_applications table to check for loans table instead
// Check if loans table exists
$table_exists = false;
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'loans'");
if (mysqli_num_rows($check_table) > 0) {
  $table_exists = true;
}

// Set default filter values
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$status = isset($_GET['status']) ? $_GET['status'] : 'disbursed';

// Default values
$loans_result = false;
$total_amount = ['total' => 0];
$this_month = ['total' => 0];
$monthly_data = [];
$monthly_labels = json_encode([]);
$monthly_amounts = json_encode([]);
$monthly_counts = json_encode([]);

if ($table_exists) {
    // Update the query to fetch loan data with proper table structure
    $query = "SELECT l.*, u.full_name, u.email, u.phone 
              FROM loans l 
              JOIN users u ON l.user_id = u.id 
              WHERE 1=1";

    if (!empty($start_date)) {
        $query .= " AND DATE(l.application_date) >= '$start_date'";
    }

    if (!empty($end_date)) {
        $query .= " AND DATE(l.application_date) <= '$end_date'";
    }

    if (!empty($status) && $status != 'all') {
        $query .= " AND l.status = '$status'";
    }

    $query .= " ORDER BY l.application_date DESC";

    $loans_result = mysqli_query($conn, $query);

    // Calculate summary statistics
    $total_amount_query = "SELECT SUM(loan_amount) as total_amount, COUNT(*) as total_loans 
                          FROM loans 
                          WHERE status = 'disbursed'";
                          
    if (!empty($start_date)) {
        $total_amount_query .= " AND DATE(application_date) >= '$start_date'";
    }

    if (!empty($end_date)) {
        $total_amount_query .= " AND DATE(application_date) <= '$end_date'";
    }

    $total_result = mysqli_query($conn, $total_amount_query);
    $total_stats = mysqli_fetch_assoc($total_result);

    // Get monthly disbursement data for chart
    $monthly_data_query = "SELECT 
                        DATE_FORMAT(updated_at, '%Y-%m') as month,
                        SUM(loan_amount) as total_amount,
                        COUNT(*) as loan_count
                      FROM loans
                      WHERE status = 'disbursed'
                      GROUP BY DATE_FORMAT(updated_at, '%Y-%m')
                      ORDER BY month ASC
                      LIMIT 12";
                          
    $monthly_data_result = mysqli_query($conn, $monthly_data_query);
    $monthly_data = [];

    while ($row = mysqli_fetch_assoc($monthly_data_result)) {
        $monthly_data[] = $row;
    }

    $monthly_labels = json_encode(array_column($monthly_data, 'month'));
    $monthly_amounts = json_encode(array_column($monthly_data, 'total_amount'));
    $monthly_counts = json_encode(array_column($monthly_data, 'loan_count'));

    // Get summary statistics
    $total_amount_sql = "SELECT SUM(loan_amount) as total FROM loans WHERE status = 'disbursed'";
    $total_amount_result = mysqli_query($conn, $total_amount_sql);
    $total_amount = mysqli_fetch_assoc($total_amount_result);

    $this_month_sql = "SELECT SUM(loan_amount) as total FROM loans 
                  WHERE status = 'disbursed' 
                  AND MONTH(updated_at) = MONTH(CURRENT_DATE()) 
                  AND YEAR(updated_at) = YEAR(CURRENT_DATE())";
    $this_month_result = mysqli_query($conn, $this_month_sql);
    $this_month = mysqli_fetch_assoc($this_month_result);
    
    // Get pending loans count
    $pending_loans_sql = "SELECT COUNT(*) as count FROM loans WHERE status = 'pending'";
    $pending_loans_result = mysqli_query($conn, $pending_loans_sql);
    $pending_loans_count = mysqli_fetch_assoc($pending_loans_result)['count'];

    // Get approved loans count
    $approved_loans_sql = "SELECT COUNT(*) as count FROM loans WHERE status = 'approved'";
    $approved_loans_result = mysqli_query($conn, $approved_loans_sql);
    $approved_loans_count = mysqli_fetch_assoc($approved_loans_result)['count'];

    // Get disbursed loans count
    $disbursed_loans_sql = "SELECT COUNT(*) as count FROM loans WHERE status = 'disbursed'";
    $disbursed_loans_result = mysqli_query($conn, $disbursed_loans_sql);
    $disbursed_loans_count = mysqli_fetch_assoc($disbursed_loans_result)['count'];
}

// Update the loan disbursement process
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['disburse_loan'])) {
  $loan_id = (int)$_POST['loan_id'];
  $notes = sanitizeInput($_POST['disburse_notes']);
  
  // Update loan status to disbursed
  $update_sql = "UPDATE loans SET 
              status = 'disbursed', 
              updated_at = NOW(), 
              disbursed_by = $committee_id, 
              committee_notes = '$notes'
              WHERE id = $loan_id AND status = 'approved'";
  
  if (mysqli_query($conn, $update_sql)) {
      // Get loan details for notification
      $loan_sql = "SELECT l.*, u.email, u.full_name FROM loans l JOIN users u ON l.user_id = u.id WHERE l.id = $loan_id";
      $loan_result = mysqli_query($conn, $loan_sql);
      $loan = mysqli_fetch_assoc($loan_result);
      
      // Send email notification (placeholder)
      // sendDisbursementEmail($loan['email'], $loan['full_name'], $loan['loan_amount']);
      
      setMessage("Loan has been disbursed successfully.", "success");
  } else {
      setMessage("Error disbursing loan: " . mysqli_error($conn), "error");
  }
  
  redirectTo('reports.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Committee - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            --committee-color: #059669; /* Green for committee */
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

        .btn-committee {
            background-color: var(--committee-color);
        }

        .btn-committee:hover {
            background-color: #047857; /* Darker green */
        }

        .btn-success {
            background-color: var(--success-color);
        }

        .btn-success:hover {
            background-color: #15803d; /* Darker green */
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
            background-color: rgba(5, 150, 105, 0.1);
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
            color: var(--committee-color);
            cursor: pointer;
        }

        /* Dashboard Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 20px;
            display: flex;
            align-items: center;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-icon.pending {
            background-color: var(--warning-color);
        }
        
        .stat-icon.approved {
            background-color: var(--success-color);
        }
        
        .stat-icon.disbursed {
            background-color: var(--primary-color);
        }
        
        .stat-icon.total {
            background-color: var(--committee-color);
        }
        
        .stat-info {
            flex: 1;
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #64748b;
            font-size: 0.9rem;
        }

        /* Card Styles */
        .card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 15px;
            margin-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .card-title {
            font-size: 1.2rem;
            color: var(--dark-color);
            font-weight: 600;
        }
        
        /* Filter Form */
        .filter-form {
            margin-bottom: 20px;
        }

        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-color);
        }

        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #cbd5e1;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--committee-color);
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.2);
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
        
        .status-approved {
            background-color: #dcfce7;
            color: #166534;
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
            background-color: #f1f5f9;
            color: #475569;
        }
        
        .status-rejected {
            background-color: #fee2e2;
            color: #b91c1c;
        }

        /* Export Buttons */
        .export-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            overflow: auto;
        }
        
        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 20px;
            border-radius: var(--border-radius);
            max-width: 500px;
            box-shadow: var(--box-shadow);
            position: relative;
        }
        
        .close {
            position: absolute;
            top: 10px;
            right: 20px;
            font-size: 28px;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
        }
        
        .close:hover {
            color: var(--danger-color);
        }
        
        .modal-title {
            margin-top: 0;
            color: var(--dark-color);
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        
        .modal-footer {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        /* Alert Box */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: var(--border-radius);
            color: white;
        }

        .alert-info {
            background-color: var(--secondary-color);
        }

        .alert-warning {
            background-color: var(--warning-color);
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
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                flex-direction: column;
                gap: 10px;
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
                    <li><a href="reports.php" class="active">Reports</a></li>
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
                <li><a href="disbursed-loans.php"><i class="fas fa-money-bill-wave"></i> Disbursed Loans</a></li>
                <li><a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Reports</a></li>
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
                <h2 class="page-title">Loan Disbursement Reports</h2>
                <div class="export-buttons">
                    <a href="download-report.php?format=pdf&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&status=<?php echo $status; ?>" class="btn btn-danger btn-sm">
                        <i class="fas fa-download"></i> Download PDF
                    </a>
                    <a href="download-report.php?format=excel&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&status=<?php echo $status; ?>" class="btn btn-success btn-sm">
                        <i class="fas fa-download"></i> Download Excel
                    </a>
                </div>
            </div>
            
            <?php displayMessage(); ?>
            
            <?php if (!$table_exists): ?>
                <div class="alert alert-warning">
                    <strong>Database Setup Required:</strong> The loans table does not exist yet. Please run the <a href="../create-tables.php">database setup script</a> to create the necessary tables and sample data.
                </div>
            <?php endif; ?>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $pending_loans_count ?? 0; ?></div>
                        <div class="stat-label">Pending Loans</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon approved">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $approved_loans_count ?? 0; ?></div>
                        <div class="stat-label">Approved Loans</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon disbursed">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $disbursed_loans_count ?? 0; ?></div>
                        <div class="stat-label">Disbursed Loans</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon total">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value">KES <?php echo number_format($total_amount['total'] ?? 0, 2); ?></div>
                        <div class="stat-label">Total Disbursed Amount</div>
                    </div>
                </div>
            </div>
            
            <!-- Filter Form -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Filter Reports</h3>
                </div>
                <form method="get" action="reports.php" class="filter-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="start_date">Start Date</label>
                            <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                        </div>
                        <div class="form-group">
                            <label for="end_date">End Date</label>
                            <input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                        </div>
                        <div class="form-group">
                            <label for="status">Loan Status</label>
                            <select id="status" name="status" class="form-control">
                                <option value="all" <?php echo $status == 'all' ? 'selected' : ''; ?>>All Statuses</option>
                                <option value="disbursed" <?php echo $status == 'disbursed' ? 'selected' : ''; ?>>Disbursed</option>
                                <option value="approved" <?php echo $status == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="rejected" <?php echo $status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        </div>
                        <div class="form-group" style="display: flex; align-items: flex-end;">
                            <button type="submit" class="btn btn-committee" style="margin-top: 24px;">Apply Filters</button>
                        </div>
                    </div>
                </form>
            </div>
            
            <?php if ($table_exists): ?>
                <!-- Chart -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Monthly Disbursement Trends</h3>
                    </div>
                    <div style="padding: 20px;">
                        <canvas id="disbursementChart" height="300"></canvas>
                    </div>
                </div>

                <!-- Loans Table -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Detailed Loan Report</h3>
                    </div>
                    
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Applicant</th>
                                    <th>Contact</th>
                                    <th>Amount</th>
                                    <th>Purpose</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($loans_result) > 0): ?>
                                    <?php while ($loan = mysqli_fetch_assoc($loans_result)): ?>
                                        <tr>
                                            <td>#<?php echo $loan['id']; ?></td>
                                            <td><?php echo $loan['full_name']; ?></td>
                                            <td>
                                                <?php echo $loan['email']; ?><br>
                                                <?php echo $loan['phone']; ?>
                                            </td>
                                            <td>KES <?php echo number_format($loan['loan_amount'], 2); ?></td>
                                            <td><?php echo $loan['purpose']; ?></td>
                                            <td><?php echo date('M d, Y', strtotime($loan['application_date'])); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower($loan['status']); ?>">
                                                    <?php echo ucfirst($loan['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="view-loan.php?id=<?php echo $loan['id']; ?>" class="btn btn-primary btn-sm" style="padding: 5px 10px; font-size: 0.8rem;">View</a>
                                                <?php if ($loan['status'] == 'approved'): ?>
                                                    <button class="btn btn-success btn-sm" onclick="openDisburseModal(<?php echo $loan['id']; ?>, '<?php echo $loan['full_name']; ?>', '<?php echo number_format($loan['loan_amount'], 2); ?>')" style="padding: 5px 10px; font-size: 0.8rem;">Disburse</button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center;">No loans found matching the criteria</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Disburse Loan Modal -->
    <div id="disburseModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('disburseModal')">&times;</span>
            <h3 class="modal-title">Disburse Loan</h3>
            <p>You are about to disburse the loan for <strong id="disburse-student-name"></strong> for <strong id="disburse-loan-amount"></strong>.</p>
            
            <form method="post" action="reports.php">
                <input type="hidden" name="loan_id" id="disburse-loan-id">
                
                <div class="form-group">
                    <label for="disburse_notes">Disbursement Notes (Optional)</label>
                    <textarea name="disburse_notes" id="disburse_notes" class="form-control" rows="4" placeholder="Add any notes about this disbursement"></textarea>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('disburseModal')">Cancel</button>
                    <button type="submit" name="disburse_loan" class="btn btn-success">Confirm Disbursement</button>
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
            
            <?php if ($table_exists && !empty($monthly_data)): ?>
            // Chart
            const ctx = document.getElementById('disbursementChart').getContext('2d');
            const disbursementChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?php echo $monthly_labels; ?>,
                    datasets: [
                        {
                            label: 'Disbursed Amount (KES)',
                            data: <?php echo $monthly_amounts; ?>,
                            backgroundColor: 'rgba(5, 150, 105, 0.6)',
                            borderColor: 'rgba(5, 150, 105, 1)',
                            borderWidth: 1,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Number of Loans',
                            data: <?php echo $monthly_counts; ?>,
                            backgroundColor: 'rgba(14, 165, 233, 0.6)',
                            borderColor: 'rgba(14, 165, 233, 1)',
                            borderWidth: 1,
                            type: 'line',
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Amount (KES)'
                            }
                        },
                        y1: {
                            beginAtZero: true,
                            position: 'right',
                            grid: {
                                drawOnChartArea: false
                            },
                            title: {
                                display: true,
                                text: 'Number of Loans'
                            }
                        }
                    }
                }
            });
            <?php endif; ?>
        });
        
        // Modal functions
        function openDisburseModal(loanId, studentName, loanAmount) {
            document.getElementById('disburse-loan-id').value = loanId;
            document.getElementById('disburse-student-name').textContent = studentName;
            document.getElementById('disburse-loan-amount').textContent = 'KES ' + loanAmount;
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

