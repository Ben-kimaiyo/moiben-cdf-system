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

// Process loan approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_loan'])) {
        $loan_id = (int)$_POST['loan_id'];
        $notes = sanitizeInput($_POST['approval_notes']);
        
        // Update loan status to approved - FIXED: use admin_notes instead of committee_notes
        $update_sql = "UPDATE loans SET status = 'approved', admin_notes = '$notes', updated_at = NOW() WHERE id = $loan_id AND status = 'pending'";
        
        if (mysqli_query($conn, $update_sql)) {
            // Get loan details for notification
            $loan_sql = "SELECT l.*, u.email, u.full_name FROM loans l JOIN users u ON l.user_id = u.id WHERE l.id = $loan_id";
            $loan_result = mysqli_query($conn, $loan_sql);
            $loan = mysqli_fetch_assoc($loan_result);
            
            // Send email notification (placeholder)
            // sendApprovalEmail($loan['email'], $loan['full_name'], $loan['loan_amount']);
            
            setMessage("Loan has been approved successfully.", "success");
        } else {
            setMessage("Error approving loan: " . mysqli_error($conn), "error");
        }
        
        redirectTo('loan-requests.php');
    } elseif (isset($_POST['reject_loan'])) {
        $loan_id = (int)$_POST['loan_id'];
        $notes = sanitizeInput($_POST['rejection_notes']);
        
        // Update loan status to rejected - FIXED: use admin_notes instead of committee_notes
        $update_sql = "UPDATE loans SET status = 'rejected', admin_notes = '$notes', updated_at = NOW() WHERE id = $loan_id AND status = 'pending'";
        
        if (mysqli_query($conn, $update_sql)) {
            // Get loan details for notification
            $loan_sql = "SELECT l.*, u.email, u.full_name FROM loans l JOIN users u ON l.user_id = u.id WHERE l.id = $loan_id";
            $loan_result = mysqli_query($conn, $loan_sql);
            $loan = mysqli_fetch_assoc($loan_result);
            
            // Send email notification (placeholder)
            // sendRejectionEmail($loan['email'], $loan['full_name'], $loan['loan_amount'], $notes);
            
            setMessage("Loan has been rejected.", "success");
        } else {
            setMessage("Error rejecting loan: " . mysqli_error($conn), "error");
        }
        
        redirectTo('loan-requests.php');
    } elseif (isset($_POST['disburse_loan'])) {
        $loan_id = (int)$_POST['loan_id'];
        $notes = sanitizeInput($_POST['disburse_notes']);
        
        // Update loan status to disbursed - FIXED: use admin_notes instead of committee_notes and removed disbursed_by
        $update_sql = "UPDATE loans SET 
                      status = 'disbursed', 
                      disbursement_date = NOW(),
                      admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n\nDisbursement Notes: $notes'), 
                      updated_at = NOW() 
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
        
        redirectTo('loan-requests.php');
    } elseif (isset($_POST['approve_repayment'])) {
        $repayment_id = (int)$_POST['repayment_id'];
        $notes = isset($_POST['approval_notes']) ? sanitizeInput($_POST['approval_notes']) : '';
        
        // Update repayment status to completed
        $update_sql = "UPDATE repayments SET 
              status = 'completed', 
              notes = '$notes',
              updated_at = NOW() 
              WHERE id = $repayment_id AND status = 'pending'";
        
        if (mysqli_query($conn, $update_sql)) {
            // Get repayment details
            $repayment_sql = "SELECT r.*, l.user_id, l.loan_amount, l.application_number, u.email, u.full_name 
                             FROM repayments r 
                             JOIN loans l ON r.loan_id = l.id 
                             JOIN users u ON l.user_id = u.id 
                             WHERE r.id = $repayment_id";
            $repayment_result = mysqli_query($conn, $repayment_sql);
            $repayment = mysqli_fetch_assoc($repayment_result);
            
            // Check if this repayment completes the loan
            $loan_id = $repayment['loan_id'];
            $loan_amount = $repayment['loan_amount'];
            
            // Get total repaid amount for this loan
            $total_repaid_sql = "SELECT SUM(amount) as total_repaid 
                                FROM repayments 
                                WHERE loan_id = $loan_id AND status = 'completed'";
            $total_repaid_result = mysqli_query($conn, $total_repaid_sql);
            $total_repaid_data = mysqli_fetch_assoc($total_repaid_result);
            $total_repaid = $total_repaid_data['total_repaid'];
            
            // If loan is fully repaid, update loan status
            if ($total_repaid >= $loan_amount) {
                $update_loan_sql = "UPDATE loans SET 
                                  status = 'completed', 
                                  updated_at = NOW() 
                                  WHERE id = $loan_id";
                mysqli_query($conn, $update_loan_sql);
                
                // Send loan completion notification (placeholder)
                // sendLoanCompletionEmail($repayment['email'], $repayment['full_name'], $repayment['application_number']);
            }
            
            // Send repayment approval notification (placeholder)
            // sendRepaymentApprovalEmail($repayment['email'], $repayment['full_name'], $repayment['amount']);
            
            setMessage("Repayment has been approved successfully.", "success");
        } else {
            setMessage("Error approving repayment: " . mysqli_error($conn), "error");
        }
        
        redirectTo('loan-requests.php?tab=repayments');
    } elseif (isset($_POST['reject_repayment'])) {
        $repayment_id = (int)$_POST['repayment_id'];
        $notes = sanitizeInput($_POST['rejection_notes']);
        
        // Update repayment status to failed
        $update_sql = "UPDATE repayments SET 
              status = 'failed', 
              notes = '$notes',
              updated_at = NOW() 
              WHERE id = $repayment_id AND status = 'pending'";
        
        if (mysqli_query($conn, $update_sql)) {
            // Get repayment details for notification
            $repayment_sql = "SELECT r.*, l.user_id, u.email, u.full_name 
                             FROM repayments r 
                             JOIN loans l ON r.loan_id = l.id 
                             JOIN users u ON l.user_id = u.id 
                             WHERE r.id = $repayment_id";
            $repayment_result = mysqli_query($conn, $repayment_sql);
            $repayment = mysqli_fetch_assoc($repayment_result);
            
            // Send repayment rejection notification (placeholder)
            // sendRepaymentRejectionEmail($repayment['email'], $repayment['full_name'], $repayment['amount'], $notes);
            
            setMessage("Repayment has been rejected.", "success");
        } else {
            setMessage("Error rejecting repayment: " . mysqli_error($conn), "error");
        }
        
        redirectTo('loan-requests.php?tab=repayments');
    }
}

// Get the active tab (pending, approved, or repayments)
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'pending';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Get loans or repayments based on active tab
if ($active_tab == 'pending') {
    // Get pending loan applications with pagination
    $loans_sql = "SELECT l.*, u.full_name, u.email FROM loans l 
                  JOIN users u ON l.user_id = u.id 
                  WHERE l.status = 'pending' 
                  ORDER BY l.application_date DESC 
                  LIMIT $offset, $records_per_page";
    $loans_result = mysqli_query($conn, $loans_sql);

    // Get total number of pending loans for pagination
    $count_sql = "SELECT COUNT(*) as total FROM loans WHERE status = 'pending'";
    $count_result = mysqli_query($conn, $count_sql);
    $total_records = mysqli_fetch_assoc($count_result)['total'];
} elseif ($active_tab == 'approved') {
    // Get admin-approved loans with pagination
    $loans_sql = "SELECT l.*, u.full_name, u.email FROM loans l 
                  JOIN users u ON l.user_id = u.id 
                  WHERE l.status = 'approved' 
                  ORDER BY l.updated_at DESC 
                  LIMIT $offset, $records_per_page";
    $loans_result = mysqli_query($conn, $loans_sql);

    // Get total number of admin-approved loans for pagination
    $count_sql = "SELECT COUNT(*) as total FROM loans WHERE status = 'approved'";
    $count_result = mysqli_query($conn, $count_sql);
    $total_records = mysqli_fetch_assoc($count_result)['total'];
} else { // repayments tab
    // Get pending repayments with pagination
    $repayments_sql = "SELECT r.*, l.loan_amount, l.purpose, l.id as loan_id, u.full_name, u.email 
                      FROM repayments r 
                      JOIN loans l ON r.loan_id = l.id 
                      JOIN users u ON l.user_id = u.id 
                      WHERE r.status = 'pending' 
                      ORDER BY r.payment_date DESC 
                      LIMIT $offset, $records_per_page";
    $repayments_result = mysqli_query($conn, $repayments_sql);

    // Get total number of pending repayments for pagination
    $count_sql = "SELECT COUNT(*) as total FROM repayments WHERE status = 'pending'";
    $count_result = mysqli_query($conn, $count_sql);
    $total_records = mysqli_fetch_assoc($count_result)['total'];
}

$total_pages = ceil($total_records / $records_per_page);

// Get counts for tabs
$pending_count_sql = "SELECT COUNT(*) as count FROM loans WHERE status = 'pending'";
$pending_count_result = mysqli_query($conn, $pending_count_sql);
$pending_count = mysqli_fetch_assoc($pending_count_result)['count'];

$approved_count_sql = "SELECT COUNT(*) as count FROM loans WHERE status = 'approved'";
$approved_count_result = mysqli_query($conn, $approved_count_sql);
$approved_count = mysqli_fetch_assoc($approved_count_result)['count'];

$repayments_count_sql = "SELECT COUNT(*) as count FROM repayments WHERE status = 'pending'";
$repayments_count_result = mysqli_query($conn, $repayments_count_sql);
$repayments_count = mysqli_fetch_assoc($repayments_count_result)['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Loan Requests - Committee - <?php echo SITE_NAME; ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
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
    
    .status-rejected {
        background-color: #fee2e2;
        color: #991b1b;
    }
    
    .status-disbursed {
        background-color: #dbeafe;
        color: #1e40af;
    }
    
    .status-repaid {
        background-color: #d1fae5;
        color: #065f46;
    }
    
    /* Tab Navigation */
    .tab-nav {
        display: flex;
        margin-bottom: 20px;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .tab-nav a {
        padding: 12px 20px;
        color: var(--text-color);
        font-weight: 500;
        border-bottom: 3px solid transparent;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .tab-nav a.active {
        color: var(--committee-color);
        border-bottom-color: var(--committee-color);
    }
    
    .tab-nav a:hover {
        color: var(--committee-color);
    }
    
    .tab-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        background-color: #e2e8f0;
        color: var(--text-color);
        border-radius: 50%;
        font-size: 0.8rem;
        font-weight: 600;
    }
    
    .tab-nav a.active .tab-badge {
        background-color: var(--committee-color);
        color: white;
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
        padding: 10px 15px;
        border: 1px solid #e2e8f0;
        border-radius: var(--border-radius);
        font-size: 1rem;
    }
    
    .form-control:focus {
        outline: none;
        border-color: var(--committee-color);
        box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.2);
    }
    
    .modal-footer {
        margin-top: 20px;
        padding-top: 15px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        margin-top: 20px;
    }
    
    .pagination a, .pagination span {
        display: inline-block;
        padding: 8px 16px;
        margin: 0 4px;
        border-radius: var(--border-radius);
        background-color: white;
        color: var(--text-color);
        text-decoration: none;
        transition: all 0.3s;
    }
    
    .pagination a:hover {
        background-color: var(--committee-color);
        color: white;
    }
    
    .pagination .active {
        background-color: var(--committee-color);
        color: white;
    }
    
    .pagination .disabled {
        opacity: 0.5;
        cursor: not-allowed;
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
        
        .modal-content {
            width: 90%;
            margin: 20% auto;
        }
        
        .tab-nav {
            flex-direction: column;
        }
        
        .tab-nav a {
            border-bottom: none;
            border-left: 3px solid transparent;
        }
        
        .tab-nav a.active {
            border-bottom-color: transparent;
            border-left-color: var(--committee-color);
            background-color: rgba(5, 150, 105, 0.1);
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
                <li><a href="loan-requests.php" class="active">Loan Requests</a></li>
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
        <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="loan-requests.php"><i class="fas fa-hand-holding-usd"></i> Loan Requests</a></li>
                <li><a href="disbursed-loans.php"><i class="fas fa-money-bill-wave"></i> Disbursed Loans</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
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
            <h2 class="page-title">Loan Requests</h2>
            <div>
                <a href="reports.php?type=pending" class="btn btn-committee btn-sm"><i class="fas fa-file-export"></i> Export Report</a>
            </div>
        </div>
        
        <?php displayMessage(); ?>
        
        <!-- Tab Navigation -->
        <div class="tab-nav">
            <a href="loan-requests.php?tab=pending" class="<?php echo $active_tab == 'pending' ? 'active' : ''; ?>">
                Pending Requests <span class="tab-badge"><?php echo $pending_count; ?></span>
            </a>
            <a href="loan-requests.php?tab=approved" class="<?php echo $active_tab == 'approved' ? 'active' : ''; ?>">
                Admin Approved <span class="tab-badge"><?php echo $approved_count; ?></span>
            </a>
            <a href="loan-requests.php?tab=repayments" class="<?php echo $active_tab == 'repayments' ? 'active' : ''; ?>">
                Loan Repayments <span class="tab-badge"><?php echo $repayments_count; ?></span>
            </a>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?php 
                    if ($active_tab == 'pending') {
                        echo 'Pending Loan Applications';
                    } elseif ($active_tab == 'approved') {
                        echo 'Admin Approved Loans';
                    } else {
                        echo 'Pending Loan Repayments';
                    }
                    ?>
                </h3>
            </div>
            
            <div class="table-responsive">
                <?php if ($active_tab == 'pending' || $active_tab == 'approved'): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Amount</th>
                                <th>Purpose</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (isset($loans_result) && mysqli_num_rows($loans_result) > 0): ?>
                                <?php while ($loan = mysqli_fetch_assoc($loans_result)): ?>
                                    <tr>
                                        <td><?php echo !empty($loan['application_number']) ? $loan['application_number'] : '#LOAN-'.$loan['id']; ?></td>
                                        <td><?php echo $loan['full_name']; ?></td>
                                        <td><?php echo formatCurrency($loan['loan_amount']); ?></td>
                                        <td><?php echo $loan['purpose']; ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower($loan['status']); ?>">
                                                <?php echo ucfirst($loan['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            if ($active_tab == 'pending') {
                                                echo date('d M, Y', strtotime($loan['application_date']));
                                            } else {
                                                echo date('d M, Y', strtotime($loan['updated_at']));
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <a href="view-loan.php?id=<?php echo $loan['id']; ?>" class="btn btn-primary btn-sm" style="padding: 5px 10px; font-size: 0.8rem;">View</a>
                                            
                                            <?php if ($active_tab == 'pending'): ?>
                                                
                                            <?php else: ?>
                                                <button class="btn btn-success btn-sm" onclick="openDisburseModal(<?php echo $loan['id']; ?>, '<?php echo $loan['full_name']; ?>', '<?php echo formatCurrency($loan['loan_amount']); ?>')" style="padding: 5px 10px; font-size: 0.8rem;">Disburse</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center;">
                                        <?php echo $active_tab == 'pending' ? 'No pending loan applications found.' : 'No admin-approved loans found.'; ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <!-- Repayments Table -->
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Loan ID</th>
                                <th>Amount</th>
                                <th>Payment Method</th>
                                <th>Transaction ID</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (isset($repayments_result) && mysqli_num_rows($repayments_result) > 0): ?>
                                <?php while ($repayment = mysqli_fetch_assoc($repayments_result)): ?>
                                    <tr>
                                        <td>#REP-<?php echo $repayment['id']; ?></td>
                                        <td><?php echo $repayment['full_name']; ?></td>
                                        <td>#LOAN-<?php echo $repayment['loan_id']; ?></td>
                                        <td><?php echo formatCurrency($repayment['amount']); ?></td>
                                        <td><?php echo ucfirst($repayment['payment_method']); ?></td>
                                        <td><?php echo $repayment['transaction_id']; ?></td>
                                        <td><?php echo date('d M, Y', strtotime($repayment['payment_date'])); ?></td>
                                        <td>
                                            <button class="btn btn-success btn-sm" onclick="openApproveRepaymentModal(<?php echo $repayment['id']; ?>, '<?php echo $repayment['full_name']; ?>', '<?php echo formatCurrency($repayment['amount']); ?>')" style="padding: 5px 10px; font-size: 0.8rem;">Approve</button>
                                            <button class="btn btn-danger btn-sm" onclick="openRejectRepaymentModal(<?php echo $repayment['id']; ?>, '<?php echo $repayment['full_name']; ?>', '<?php echo formatCurrency($repayment['amount']); ?>')" style="padding: 5px 10px; font-size: 0.8rem;">Decline</button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align: center;">No pending repayments found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?tab=<?php echo $active_tab; ?>&page=1">&laquo; First</a>
                        <a href="?tab=<?php echo $active_tab; ?>&page=<?php echo $page - 1; ?>">Previous</a>
                    <?php else: ?>
                        <span class="disabled">&laquo; First</span>
                        <span class="disabled">Previous</span>
                    <?php endif; ?>
                    
                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $start_page + 4);
                    
                    for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?tab=<?php echo $active_tab; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?tab=<?php echo $active_tab; ?>&page=<?php echo $page + 1; ?>">Next</a>
                        <a href="?tab=<?php echo $active_tab; ?>&page=<?php echo $total_pages; ?>">Last &raquo;</a>
                    <?php else: ?>
                        <span class="disabled">Next</span>
                        <span class="disabled">Last &raquo;</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>


<!-- Disburse Loan Modal -->
<div id="disburseModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('disburseModal')">&times;</span>
        <h3 class="modal-title">Disburse Loan</h3>
        <p>You are about to disburse the loan for <strong id="disburse-student-name"></strong> for <strong id="disburse-loan-amount"></strong>.</p>
        
        <form method="post" action="loan-requests.php">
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

<!-- Approve Repayment Modal -->
<div id="approveRepaymentModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('approveRepaymentModal')">&times;</span>
        <h3 class="modal-title">Approve Repayment</h3>
        <p>You are about to approve the repayment from <strong id="approve-repayment-student-name"></strong> for <strong id="approve-repayment-amount"></strong>.</p>
        
        <form method="post" action="loan-requests.php">
            <input type="hidden" name="repayment_id" id="approve-repayment-id">
            
            <div class="form-group">
                <label for="approval_notes">Notes (Optional)</label>
                <textarea name="approval_notes" id="repayment_approval_notes" class="form-control" rows="4" placeholder="Add any notes or comments about this approval"></textarea>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('approveRepaymentModal')">Cancel</button>
                <button type="submit" name="approve_repayment" class="btn btn-success">Approve Repayment</button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Repayment Modal -->
<div id="rejectRepaymentModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('rejectRepaymentModal')">&times;</span>
        <h3 class="modal-title">Reject Repayment</h3>
        <p>You are about to reject the repayment from <strong id="reject-repayment-student-name"></strong> for <strong id="reject-repayment-amount"></strong>.</p>
        
        <form method="post" action="loan-requests.php">
            <input type="hidden" name="repayment_id" id="reject-repayment-id">
            
            <div class="form-group">
                <label for="rejection_notes">Reason for Rejection</label>
                <textarea name="rejection_notes" id="repayment_rejection_notes" class="form-control" rows="4" placeholder="Please provide a reason for rejecting this repayment" required></textarea>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('rejectRepaymentModal')">Cancel</button>
                <button type="submit" name="reject_repayment" class="btn btn-danger">Reject Repayment</button>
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
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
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
    function openDisburseModal(loanId, studentName, loanAmount) {
        document.getElementById('disburse-loan-id').value = loanId;
        document.getElementById('disburse-student-name').textContent = studentName;
        document.getElementById('disburse-loan-amount').textContent = loanAmount;
        document.getElementById('disburseModal').style.display = 'block';
    }
    
    function openApproveRepaymentModal(repaymentId, studentName, amount) {
        document.getElementById('approve-repayment-id').value = repaymentId;
        document.getElementById('approve-repayment-student-name').textContent = studentName;
        document.getElementById('approve-repayment-amount').textContent = amount;
        document.getElementById('approveRepaymentModal').style.display = 'block';
    }
    
    function openRejectRepaymentModal(repaymentId, studentName, amount) {
        document.getElementById('reject-repayment-id').value = repaymentId;
        document.getElementById('reject-repayment-student-name').textContent = studentName;
        document.getElementById('reject-repayment-amount').textContent = amount;
        document.getElementById('rejectRepaymentModal').style.display = 'block';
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