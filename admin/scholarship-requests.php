<?php
// Ensure the path to config.php is correct
require_once($_SERVER['DOCUMENT_ROOT'] . '/slfs/includes/config.php');

// Check if user is logged in and is admin
if (!isLoggedIn()) {
    setMessage("Please log in to access this page.", "error");
    redirectTo('/slfs/login.php');
    exit;
} 

if (!isAdmin()) {
    setMessage("You don't have permission to access this page.", "error");
    redirectTo('/slfs/index.php');
    exit;
}

// Get admin user data
$admin_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = $admin_id";
$result = mysqli_query($conn, $sql);
$admin = mysqli_fetch_assoc($result);

// Process scholarship approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_scholarship'])) {
        $scholarship_id = (int)$_POST['scholarship_id'];
        $notes = sanitizeInput($_POST['approval_notes']);
        
        // Update scholarship status to approved
        $update_sql = "UPDATE scholarships SET status = 'approved', admin_notes = '$notes', updated_at = NOW() WHERE id = $scholarship_id AND status = 'pending'";
        
        if (mysqli_query($conn, $update_sql)) {
            // Get scholarship details for notification
            $scholarship_sql = "SELECT s.*, u.email, u.full_name FROM scholarships s JOIN users u ON s.user_id = u.id WHERE s.id = $scholarship_id";
            $scholarship_result = mysqli_query($conn, $scholarship_sql);
            $scholarship = mysqli_fetch_assoc($scholarship_result);
            
            // Send email notification (placeholder)
            // sendApprovalEmail($scholarship['email'], $scholarship['full_name'], $scholarship['scholarship_amount']);
            
            setMessage("Scholarship has been approved successfully.", "success");
        } else {
            setMessage("Error approving scholarship: " . mysqli_error($conn), "error");
        }
        
        redirectTo('/slfs/admin/scholarship-requests.php');
    } elseif (isset($_POST['reject_scholarship'])) {
        $scholarship_id = (int)$_POST['scholarship_id'];
        $notes = sanitizeInput($_POST['rejection_notes']);
        
        // Update scholarship status to rejected
        $update_sql = "UPDATE scholarships SET status = 'rejected', admin_notes = '$notes', updated_at = NOW() WHERE id = $scholarship_id AND status = 'pending'";
        
        if (mysqli_query($conn, $update_sql)) {
            // Get scholarship details for notification
            $scholarship_sql = "SELECT s.*, u.email, u.full_name FROM scholarships s JOIN users u ON s.user_id = u.id WHERE s.id = $scholarship_id";
            $scholarship_result = mysqli_query($conn, $scholarship_sql);
            $scholarship = mysqli_fetch_assoc($scholarship_result);
            
            // Send email notification (placeholder)
            // sendRejectionEmail($scholarship['email'], $scholarship['full_name'], $scholarship['scholarship_amount'], $notes);
            
            setMessage("Scholarship has been rejected.", "success");
        } else {
            setMessage("Error rejecting scholarship: " . mysqli_error($conn), "error");
        }
        
        redirectTo('/slfs/admin/scholarship-requests.php');
    } elseif (isset($_POST['disburse_scholarship'])) {
        $scholarship_id = (int)$_POST['scholarship_id'];
        $notes = sanitizeInput($_POST['disburse_notes']);
        
        // Update scholarship status to disbursed
        $update_sql = "UPDATE scholarships SET 
                      status = 'disbursed', 
                      disbursement_date = NOW(), 
                      admin_notes = CONCAT(admin_notes, '\n\nDisbursement Notes: $notes'), 
                      updated_at = NOW() 
                      WHERE id = $scholarship_id AND status = 'approved'";
        
        if (mysqli_query($conn, $update_sql)) {
            // Get scholarship details for notification
            $scholarship_sql = "SELECT s.*, u.email, u.full_name FROM scholarships s JOIN users u ON s.user_id = u.id WHERE s.id = $scholarship_id";
            $scholarship_result = mysqli_query($conn, $scholarship_sql);
            $scholarship = mysqli_fetch_assoc($scholarship_result);
            
            // Send email notification (placeholder)
            // sendDisbursementEmail($scholarship['email'], $scholarship['full_name'], $scholarship['scholarship_amount']);
            
            setMessage("Scholarship has been disbursed successfully.", "success");
        } else {
            setMessage("Error disbursing scholarship: " . mysqli_error($conn), "error");
        }
        
        redirectTo('/slfs/admin/scholarship-requests.php');
    }
}

// Get the active tab (pending or approved only)
$active_tab = isset($_GET['tab']) && in_array($_GET['tab'], ['pending', 'approved']) ? $_GET['tab'] : 'pending';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Get scholarships based on active tab
if ($active_tab == 'pending') {
    // Get pending scholarship applications with pagination
    $scholarships_sql = "SELECT s.*, u.full_name, u.email FROM scholarships s 
                  JOIN users u ON s.user_id = u.id 
                  WHERE s.status = 'pending' 
                  ORDER BY s.created_at DESC 
                  LIMIT $offset, $records_per_page";
    $scholarships_result = mysqli_query($conn, $scholarships_sql);
    
    // Get total number of pending scholarships for pagination
    $count_sql = "SELECT COUNT(*) as total FROM scholarships WHERE status = 'pending'";
    $count_result = mysqli_query($conn, $count_sql);
    $total_records = mysqli_fetch_assoc($count_result)['total'];
} elseif ($active_tab == 'approved') {
    // Get admin-approved scholarships with pagination
    $scholarships_sql = "SELECT s.*, u.full_name, u.email FROM scholarships s 
                  JOIN users u ON s.user_id = u.id 
                  WHERE s.status = 'approved' 
                  ORDER BY s.updated_at DESC 
                  LIMIT $offset, $records_per_page";
    $scholarships_result = mysqli_query($conn, $scholarships_sql);
    
    // Get total number of admin-approved scholarships for pagination
    $count_sql = "SELECT COUNT(*) as total FROM scholarships WHERE status = 'approved'";
    $count_result = mysqli_query($conn, $count_sql);
    $total_records = mysqli_fetch_assoc($count_result)['total'];
}

$total_pages = ceil($total_records / $records_per_page);

// Get counts for tabs
$pending_count_sql = "SELECT COUNT(*) as count FROM scholarships WHERE status = 'pending'";
$pending_count_result = mysqli_query($conn, $pending_count_sql);
$pending_count = mysqli_fetch_assoc($pending_count_result)['count'];

$approved_count_sql = "SELECT COUNT(*) as count FROM scholarships WHERE status = 'approved'";
$approved_count_result = mysqli_query($conn, $approved_count_sql);
$approved_count = mysqli_fetch_assoc($approved_count_result)['count'];
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'dark-mode' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scholarship Requests - Admin - <?php echo SITE_NAME; ?></title>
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
            --admin-color: #7c3aed; /* Purple for admin */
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

        .btn-admin {
            background-color: var(--admin-color);
        }

        .btn-admin:hover {
            background-color: #6d28d9; /* Darker purple */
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
            color: var(--admin-color);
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
            background-color: var(--admin-color);
            color: white;
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--admin-color);
            cursor: pointer;
        }

        .admin-badge {
            display: inline-block;
            background-color: var(--admin-color);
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
            background-color: rgba(124, 58, 237, 0.1);
            color: var(--admin-color);
            border-left: 3px solid var(--admin-color);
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
            color: var(--admin-color);
            cursor: pointer;
        }

        /* Card Styles */
        .card {
            background-color: var(--card-bg-color);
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
            border-bottom: 1px solid var(--border-color);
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
            border-bottom: 1px solid var(--border-color);
        }
        
        table th {
            background-color: rgba(124, 58, 237, 0.1);
            font-weight: 600;
            color: var(--dark-color);
        }
        
        table tr:hover {
            background-color: rgba(124, 58, 237, 0.05);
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
        
        /* Tab Navigation */
        .tab-nav {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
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
            color: var(--admin-color);
            border-bottom-color: var(--admin-color);
        }
        
        .tab-nav a:hover {
            color: var(--admin-color);
        }
        
        .tab-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            background-color: var(--border-color);
            color: var(--text-color);
            border-radius: 50%;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .tab-nav a.active .tab-badge {
            background-color: var(--admin-color);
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
            background-color: var(--card-bg-color);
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
            border-bottom: 1px solid var(--border-color);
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
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            font-size: 1rem;
            background-color: var(--card-bg-color);
            color: var(--text-color);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--admin-color);
            box-shadow: 0 0 0 2px rgba(124, 58, 237, 0.2);
        }
        
        .modal-footer {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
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
            background-color: var(--card-bg-color);
            color: var(--text-color);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .pagination a:hover {
            background-color: var(--admin-color);
            color: white;
        }
        
        .pagination .active {
            background-color: var(--admin-color);
            color: white;
        }
        
        .pagination .disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Search Box Styles */
        .search-box {
            position: relative;
            margin-bottom: 20px;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            font-size: 1rem;
            background-color: var(--card-bg-color);
            color: var(--text-color);
            transition: all 0.3s ease;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: var(--admin-color);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.2);
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--admin-color);
            font-size: 1.1rem;
        }
        
        .search-box input::placeholder {
            color: #64748b;
        }

        /* Footer */
        footer {
            background-color: var(--dark-color);
            color: white;
            padding: 20px 0;
            margin-top: 60px;
        }
        
        /* Alert Styles */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: var(--border-radius);
            border-left: 4px solid;
            background-color: var(--card-bg-color);
        }

        .alert-success {
            background-color: rgba(34, 197, 94, 0.1);
            border-color: var(--success-color);
            color: #166534;
        }

        .alert-error, .alert-danger {
            background-color: rgba(239, 68, 68, 0.1);
            border-color: var(--danger-color);
            color: #b91c1c;
        }

        .alert-info {
            background-color: rgba(14, 165, 233, 0.1);
            border-color: var(--secondary-color);
            color: #1e40af;
        }

        .alert-warning {
            background-color: rgba(234, 179, 8, 0.1);
            border-color: var(--warning-color);
            color: #92400e;
        }
        
        /* Responsive Styles */
        @media (max-width: 992px) {
            .dashboard-cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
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
                border-left-color: var(--admin-color);
                background-color: rgba(124, 58, 237, 0.1);
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <div class="logo">
                <i class="fas fa-user-shield" style="font-size: 2rem; color: var(--admin-color);"></i>
                <h1><?php echo SITE_NAME; ?> <span class="admin-badge">Admin</span></h1>
            </div>
            <button class="mobile-menu-btn" id="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
            <nav id="main-nav">
                <ul>
                    <li><a href="/slfs/index.php">Home</a></li>
                    <li><a href="/slfs/admin/dashboard.php">Dashboard</a></li>
                    <li><a href="/slfs/admin/scholarship-requests.php" class="active">Scholarship Requests</a></li>
                    <li><a href="/slfs/logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Dashboard -->
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="scholarship-requests.php"><i class="fas fa-graduation-cap"></i> Scholarship Requests</a></li>
                <li><a href="approved-scholarships.php"><i class="fas fa-check-circle"></i> Approved Scholarships</a></li>
                <li><a href="rejected-scholarships.php"><i class="fas fa-times-circle"></i> Rejected Scholarships</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="add-committee.php"><i class="fas fa-user-shield"></i> Add committee user</a></li>
                <li><a href="add-admin.php"><i class="fas fa-user-shield"></i> Add Admin</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <button class="mobile-menu-toggle" id="mobile-menu-toggle">
                <i class="fas fa-bars"></i> Menu
            </button>
            
            <div class="page-header">
                <h2 class="page-title">Scholarship Requests</h2>
                <div>
                    <a href="/slfs/admin/reports.php?type=pending" class="btn btn-admin btn-sm"><i class="fas fa-file-export"></i> Export Report</a>
                </div>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- Search Box -->
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="scholarshipSearch" placeholder="Search scholarships by name, ID, amount...">
            </div>
            
            <!-- Tab Navigation -->
            <div class="tab-nav">
                <a href="/slfs/admin/scholarship-requests.php?tab=pending" class="<?php echo $active_tab == 'pending' ? 'active' : ''; ?>">
                    Pending Requests <span class="tab-badge"><?php echo $pending_count; ?></span>
                </a>
                <a href="/slfs/admin/scholarship-requests.php?tab=approved" class="<?php echo $active_tab == 'approved' ? 'active' : ''; ?>">
                    Approved Scholarships <span class="tab-badge"><?php echo $approved_count; ?></span>
                </a>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <?php 
                        if ($active_tab == 'pending') {
                            echo 'Pending Scholarship Applications';
                        } else {
                            echo 'Approved Scholarships';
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
                                <?php if (isset($scholarships_result) && mysqli_num_rows($scholarships_result) > 0): ?>
                                    <?php while ($scholarship = mysqli_fetch_assoc($scholarships_result)): ?>
                                        <tr class="scholarship-row">
                                            <td><?php echo !empty($scholarship['application_number']) ? $scholarship['application_number'] : '#SCHOLARSHIP-'.$scholarship['id']; ?></td>
                                            <td><?php echo $scholarship['full_name']; ?></td>
                                            <td><?php echo formatCurrency($scholarship['scholarship_amount']); ?></td>
                                            <td><?php echo $scholarship['purpose']; ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower($scholarship['status']); ?>">
                                                    <?php echo ucfirst($scholarship['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php 
                                                if ($active_tab == 'pending') {
                                                    echo date('d M, Y', strtotime($scholarship['created_at']));
                                                } else {
                                                    echo date('d M, Y', strtotime($scholarship['updated_at']));
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <a href="/slfs/admin/view-scholarship.php?id=<?php echo $scholarship['id']; ?>" class="btn btn-primary btn-sm" style="padding: 5px 10px; font-size: 0.8rem;">View</a>
                                                
                                                <?php if ($active_tab == 'pending'): ?>
                                                    <button class="btn btn-success btn-sm" onclick="openApproveModal(<?php echo $scholarship['id']; ?>, '<?php echo $scholarship['full_name']; ?>', '<?php echo formatCurrency($scholarship['scholarship_amount']); ?>')" style="padding: 5px 10px; font-size: 0.8rem;">Approve</button>
                                                    <button class="btn btn-danger btn-sm" onclick="openRejectModal(<?php echo $scholarship['id']; ?>, '<?php echo $scholarship['full_name']; ?>', '<?php echo formatCurrency($scholarship['scholarship_amount']); ?>')" style="padding: 5px 10px; font-size: 0.8rem;">Reject</button>
                                                <?php else: ?>
                                                   
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center;">
                                            <?php echo $active_tab == 'pending' ? 'No pending scholarship applications found.' : 'No approved scholarships found.'; ?>
                                        </td>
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

    <!-- Approve Scholarship Modal -->
    <div id="approveModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('approveModal')">&times;</span>
            <h3 class="modal-title">Approve Scholarship</h3>
            <p>You are about to approve the scholarship for <strong id="approve-student-name"></strong> for <strong id="approve-scholarship-amount"></strong>.</p>
            
            <form method="post" action="/slfs/admin/scholarship-requests.php">
                <input type="hidden" name="scholarship_id" id="approve-scholarship-id">
                
                <div class="form-group">
                    <label for="approval_notes">Approval Notes (Optional)</label>
                    <textarea name="approval_notes" id="approval_notes" class="form-control" rows="4" placeholder="Add any notes or comments about this approval"></textarea>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('approveModal')">Cancel</button>
                    <button type="submit" name="approve_scholarship" class="btn btn-success">Approve Scholarship</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Scholarship Modal -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('rejectModal')">&times;</span>
            <h3 class="modal-title">Reject Scholarship</h3>
            <p>You are about to reject the scholarship for <strong id="reject-student-name"></strong> for <strong id="reject-scholarship-amount"></strong>.</p>
            
            <form method="post" action="/slfs/admin/scholarship-requests.php">
                <input type="hidden" name="scholarship_id" id="reject-scholarship-id">
                
                <div class="form-group">
                    <label for="rejection_notes">Reason for Rejection</label>
                    <textarea name="rejection_notes" id="rejection_notes" class="form-control" rows="4" placeholder="Please provide a reason for rejecting this scholarship" required></textarea>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('rejectModal')">Cancel</button>
                    <button type="submit" name="reject_scholarship" class="btn btn-danger">Reject Scholarship</button>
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
            
            // Search functionality
            const scholarshipSearch = document.getElementById('scholarshipSearch');
            if (scholarshipSearch) {
                scholarshipSearch.addEventListener('keyup', function() {
                    const searchTerm = this.value.toLowerCase();
                    const rows = document.querySelectorAll('.scholarship-row');
                    
                    rows.forEach(row => {
                        const text = row.textContent.toLowerCase();
                        if (text.includes(searchTerm)) {
                            row.style.display = '';
                        } else {
                            row.style.display = 'none';
                        }
                    });
                });
            }
        });
        
        // Modal functions
        function openApproveModal(scholarshipId, studentName, scholarshipAmount) {
            document.getElementById('approve-scholarship-id').value = scholarshipId;
            document.getElementById('approve-student-name').textContent = studentName;
            document.getElementById('approve-scholarship-amount').textContent = scholarshipAmount;
            document.getElementById('approveModal').style.display = 'block';
        }
        
        function openRejectModal(scholarshipId, studentName, scholarshipAmount) {
            document.getElementById('reject-scholarship-id').value = scholarshipId;
            document.getElementById('reject-student-name').textContent = studentName;
            document.getElementById('reject-scholarship-amount').textContent = scholarshipAmount;
            document.getElementById('rejectModal').style.display = 'block';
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