<?php
include '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn()) {
    redirectTo('login.php');
} elseif (!isAdmin()) {
    redirectTo('../user/dashboard.php');
}

// Get report type from URL
$report_type = isset($_GET['type']) ? $_GET['type'] : 'all_scholarships';

// Get date filter parameters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Set report title and query based on report type
switch ($report_type) {
    case 'pending_scholarships':
        $report_title = 'Pending Scholarship Applications';
        $sql = "SELECT s.*, u.full_name, u.email, u.institution FROM scholarships s 
                JOIN users u ON s.user_id = u.id 
                WHERE s.status = 'pending'";
        
        // Add date filter if dates are provided
        if (!empty($start_date) && !empty($end_date)) {
            $sql .= " AND s.created_at BETWEEN '$start_date' AND '$end_date'";
        } elseif (!empty($start_date)) {
            $sql .= " AND s.created_at >= '$start_date'";
        } elseif (!empty($end_date)) {
            $sql .= " AND s.created_at <= '$end_date'";
        }
        
        $sql .= " ORDER BY s.created_at DESC";
        break;
    case 'approved_scholarships':
        $report_title = 'Approved Scholarships';
        $sql = "SELECT s.*, u.full_name, u.email, u.institution FROM scholarships s 
                JOIN users u ON s.user_id = u.id 
                WHERE s.status IN ('approved', 'disbursed')";
        
        // Add date filter if dates are provided
        if (!empty($start_date) && !empty($end_date)) {
            $sql .= " AND s.updated_at BETWEEN '$start_date' AND '$end_date'";
        } elseif (!empty($start_date)) {
            $sql .= " AND s.updated_at >= '$start_date'";
        } elseif (!empty($end_date)) {
            $sql .= " AND s.updated_at <= '$end_date'";
        }
        
        $sql .= " ORDER BY s.updated_at DESC";
        break;
    case 'rejected_scholarships':
        $report_title = 'Rejected Scholarships';
        $sql = "SELECT s.*, u.full_name, u.email, u.institution FROM scholarships s 
                JOIN users u ON s.user_id = u.id 
                WHERE s.status = 'rejected'";
        
        // Add date filter if dates are provided
        if (!empty($start_date) && !empty($end_date)) {
            $sql .= " AND s.created_at BETWEEN '$start_date' AND '$end_date'";
        } elseif (!empty($start_date)) {
            $sql .= " AND s.created_at >= '$start_date'";
        } elseif (!empty($end_date)) {
            $sql .= " AND s.created_at <= '$end_date'";
        }
        
        $sql .= " ORDER BY s.created_at DESC";
        break;
    case 'all_users':
        $report_title = 'All Users';
        $sql = "SELECT * FROM users WHERE user_type = 'student'";
        
        // Add date filter if dates are provided
        if (!empty($start_date) && !empty($end_date)) {
            $sql .= " AND created_at BETWEEN '$start_date' AND '$end_date'";
        } elseif (!empty($start_date)) {
            $sql .= " AND created_at >= '$start_date'";
        } elseif (!empty($end_date)) {
            $sql .= " AND created_at <= '$end_date'";
        }
        
        $sql .= " ORDER BY created_at DESC";
        break;
    case 'all_admins':
        $report_title = 'All Administrators';
        $sql = "SELECT * FROM users WHERE user_type = 'admin'";
        
        // Add date filter if dates are provided
        if (!empty($start_date) && !empty($end_date)) {
            $sql .= " AND created_at BETWEEN '$start_date' AND '$end_date'";
        } elseif (!empty($start_date)) {
            $sql .= " AND created_at >= '$start_date'";
        } elseif (!empty($end_date)) {
            $sql .= " AND created_at <= '$end_date'";
        }
        
        $sql .= " ORDER BY created_at DESC";
        break;
    default:
        $report_title = 'All Scholarships';
        $sql = "SELECT s.*, u.full_name, u.email, u.institution FROM scholarships s 
                JOIN users u ON s.user_id = u.id";
        
        // Add date filter if dates are provided
        if (!empty($start_date) && !empty($end_date)) {
            $sql .= " WHERE s.created_at BETWEEN '$start_date' AND '$end_date'";
        } elseif (!empty($start_date)) {
            $sql .= " WHERE s.created_at >= '$start_date'";
        } elseif (!empty($end_date)) {
            $sql .= " WHERE s.created_at <= '$end_date'";
        }
        
        $sql .= " ORDER BY s.created_at DESC";
        break;
}

// Execute query
$result = mysqli_query($conn, $sql);

// Generate CSV export if requested
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $report_type . '_report_' . date('Y-m-d') . '.csv"');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add CSV headers based on report type
    if (strpos($report_type, 'scholarships') !== false) {
        // Scholarship report headers
        fputcsv($output, [
            'Scholarship ID', 'Student Name', 'Email', 'Institution', 'Amount', 'Purpose', 
            'Academic Level', 'GPA', 'Status', 'Application Date', 'Updated Date', 'Admin Notes'
        ]);
        
        // Add data rows
        while ($row = mysqli_fetch_assoc($result)) {
            fputcsv($output, [
                '#SCHOL-' . $row['id'],
                $row['full_name'],
                $row['email'],
                $row['institution'],
                $row['scholarship_amount'],
                $row['purpose'],
                $row['academic_level'] ?? 'N/A',
                $row['gpa'] ?? 'N/A',
                ucfirst($row['status']),
                date('Y-m-d', strtotime($row['created_at'])),
                $row['updated_at'] ? date('Y-m-d', strtotime($row['updated_at'])) : 'N/A',
                $row['admin_notes'] ?? 'N/A'
            ]);
        }
    } else {
        // User report headers
        fputcsv($output, [
            'User ID', 'Full Name', 'Email', 'Phone', 'ID Number', 
            'Institution', 'Course', 'Year of Study', 'Status', 'Registration Date'
        ]);
        
        // Add data rows
        while ($row = mysqli_fetch_assoc($result)) {
            fputcsv($output, [
                $row['id'],
                $row['full_name'],
                $row['email'],
                $row['phone'],
                $row['id_number'],
                $row['institution'] ?: 'N/A',
                $row['course'] ?: 'N/A',
                $row['year_of_study'] ?: 'N/A',
                ucfirst($row['status']),
                date('Y-m-d', strtotime($row['created_at']))
            ]);
        }
    }
    
    fclose($output);
    exit;
}

// Re-execute query for display
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $report_title; ?> - Reports - <?php echo SITE_NAME; ?></title>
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

        /* Dashboard Specific Styles */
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
        
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--admin-color);
            cursor: pointer;
        }

        /* Report Specific Styles */
        .report-container {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .report-title {
            font-size: 1.5rem;
            color: var(--admin-color);
        }
        
        .report-actions {
            display: flex;
            gap: 10px;
        }
        
        .report-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .report-filter {
            padding: 8px 16px;
            background-color: #f1f5f9;
            border-radius: var(--border-radius);
            color: var(--text-color);
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .report-filter:hover, 
        .report-filter.active {
            background-color: var(--admin-color);
            color: white;
        }

        /* Date Filter Styles */
        .date-filter-container {
            background-color: #f8fafc;
            border-radius: var(--border-radius);
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid #e2e8f0;
        }
        
        .date-filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }
        
        .date-filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .date-filter-label {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--dark-color);
        }
        
        .date-filter-input {
            padding: 8px 12px;
            border: 1px solid #e2e8f0;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
        }
        
        .date-filter-input:focus {
            outline: none;
            border-color: var(--admin-color);
            box-shadow: 0 0 0 2px rgba(124, 58, 237, 0.2);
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
        
        .status-active {
            background-color: #dcfce7;
            color: #166534;
        }
        
        .status-inactive {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        
        .status-suspended {
            background-color: #fef3c7;
            color: #92400e;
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
            
            .report-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .report-actions {
                width: 100%;
            }
            
            .report-filters {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .date-filter-form {
                flex-direction: column;
                align-items: stretch;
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
                    
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="scholarship-requests.php">Scholarship Requests</a></li>
                    <li><a href="users.php">Manage Users</a></li>
                    <li><a href="reports.php" class="active">Reports</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Dashboard -->
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="scholarship-requests.php"><i class="fas fa-hand-holding-usd"></i> Scholarship Requests</a></li>
                <li><a href="approved-scholarships.php"><i class="fas fa-check-circle"></i> Approved Scholarships</a></li>
                <li><a href="rejected-scholarships.php"><i class="fas fa-times-circle"></i> Rejected Scholarships</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="add-committee.php"><i class="fas fa-user-shield"></i> Add committee user</a></li>
                <li><a href="add-admin.php"><i class="fas fa-user-shield"></i> Add Admin</a></li>
                <li><a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Reports</a></li>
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
                <h2 class="page-title">Reports</h2>
            </div>
            
            <div class="report-container">
                <div class="report-header">
                    <h3 class="report-title"><?php echo $report_title; ?></h3>
                    <div class="report-actions">
                        <a href="reports.php?type=<?php echo $report_type; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&export=csv" class="btn btn-success btn-sm">
                            <i class="fas fa-file-csv"></i> Export to CSV
                        </a>
                        <a href="reports.php?type=<?php echo $report_type; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&export=print" class="btn btn-primary btn-sm" onclick="window.print(); return false;">
                            <i class="fas fa-print"></i> Print Report
                        </a>
                    </div>
                </div>
                
                <!-- Date Filter Section -->
                <div class="date-filter-container">
                    <form action="reports.php" method="GET" class="date-filter-form">
                        <input type="hidden" name="type" value="<?php echo $report_type; ?>">
                        
                        <div class="date-filter-group">
                            <label for="start_date" class="date-filter-label">Start Date:</label>
                            <input type="date" id="start_date" name="start_date" class="date-filter-input" value="<?php echo $start_date; ?>">
                        </div>
                        
                        <div class="date-filter-group">
                            <label for="end_date" class="date-filter-label">End Date:</label>
                            <input type="date" id="end_date" name="end_date" class="date-filter-input" value="<?php echo $end_date; ?>">
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        
                        <a href="reports.php?type=<?php echo $report_type; ?>" class="btn btn-sm" style="background-color: #94a3b8;">
                            <i class="fas fa-times"></i> Clear Filters
                        </a>
                    </form>
                </div>
                
                <div class="report-filters">
                    <a href="reports.php?type=all_scholarships<?php echo (!empty($start_date) || !empty($end_date)) ? '&start_date='.$start_date.'&end_date='.$end_date : ''; ?>" class="report-filter <?php echo $report_type == 'all_scholarships' ? 'active' : ''; ?>">
                        All Scholarships
                    </a>
                    <a href="reports.php?type=pending_scholarships<?php echo (!empty($start_date) || !empty($end_date)) ? '&start_date='.$start_date.'&end_date='.$end_date : ''; ?>" class="report-filter <?php echo $report_type == 'pending_scholarships' ? 'active' : ''; ?>">
                        Pending Scholarships
                    </a>
                    <a href="reports.php?type=approved_scholarships<?php echo (!empty($start_date) || !empty($end_date)) ? '&start_date='.$start_date.'&end_date='.$end_date : ''; ?>" class="report-filter <?php echo $report_type == 'approved_scholarships' ? 'active' : ''; ?>">
                        Approved Scholarships
                    </a>
                    <a href="reports.php?type=rejected_scholarships<?php echo (!empty($start_date) || !empty($end_date)) ? '&start_date='.$start_date.'&end_date='.$end_date : ''; ?>" class="report-filter <?php echo $report_type == 'rejected_scholarships' ? 'active' : ''; ?>">
                        Rejected Scholarships
                    </a>
                    <a href="reports.php?type=all_users<?php echo (!empty($start_date) || !empty($end_date)) ? '&start_date='.$start_date.'&end_date='.$end_date : ''; ?>" class="report-filter <?php echo $report_type == 'all_users' ? 'active' : ''; ?>">
                        All Users
                    </a>
                    <a href="reports.php?type=all_admins<?php echo (!empty($start_date) || !empty($end_date)) ? '&start_date='.$start_date.'&end_date='.$end_date : ''; ?>" class="report-filter <?php echo $report_type == 'all_admins' ? 'active' : ''; ?>">
                        All Administrators
                    </a>
                </div>
                
                <!-- Date Range Display -->
                <?php if (!empty($start_date) || !empty($end_date)): ?>
                <div style="margin-bottom: 15px; font-style: italic; color: var(--admin-color);">
                    <?php if (!empty($start_date) && !empty($end_date)): ?>
                        Filtered data from <?php echo date('M d, Y', strtotime($start_date)); ?> to <?php echo date('M d, Y', strtotime($end_date)); ?>
                    <?php elseif (!empty($start_date)): ?>
                        Filtered data from <?php echo date('M d, Y', strtotime($start_date)); ?> onwards
                    <?php elseif (!empty($end_date)): ?>
                        Filtered data up to <?php echo date('M d, Y', strtotime($end_date)); ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <div class="table-responsive">
                    <?php if (strpos($report_type, 'scholarships') !== false): ?>
                        <!-- Scholarship Reports Table -->
                        <table>
                            <thead>
                                <tr>
                                    <th>Scholarship ID</th>
                                    <th>Student</th>
                                    <th>Amount</th>
                                    <th>Purpose</th>
                                    <th>Academic Level</th>
                                    <th>GPA</th>
                                    <th>Application Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result) > 0): ?>
                                    <?php while ($scholarship = mysqli_fetch_assoc($result)): ?>
                                        <tr>
                                            <td>#SCHOL-<?php echo $scholarship['id']; ?></td>
                                            <td><?php echo $scholarship['full_name']; ?></td>
                                            <td><?php echo formatCurrency($scholarship['scholarship_amount']); ?></td>
                                            <td><?php echo $scholarship['purpose']; ?></td>
                                            <td><?php echo $scholarship['academic_level'] ?? 'N/A'; ?></td>
                                            <td><?php echo $scholarship['gpa'] ?? 'N/A'; ?></td>
                                            <td><?php echo date('d M, Y', strtotime($scholarship['created_at'])); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower($scholarship['status']); ?>">
                                                    <?php echo ucfirst($scholarship['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="view-scholarship.php?id=<?php echo $scholarship['id']; ?>" class="btn btn-primary btn-sm" style="padding: 5px 10px; font-size: 0.8rem;">View</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" style="text-align: center;">No scholarship records found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <!-- User Reports Table -->
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>ID Number</th>
                                    <th>Institution</th>
                                    <th>Registration Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result) > 0): ?>
                                    <?php while ($user = mysqli_fetch_assoc($result)): ?>
                                        <tr>
                                            <td>#<?php echo $user['id']; ?></td>
                                            <td><?php echo $user['full_name']; ?></td>
                                            <td><?php echo $user['email']; ?></td>
                                            <td><?php echo $user['phone']; ?></td>
                                            <td><?php echo $user['id_number']; ?></td>
                                            <td><?php echo $user['institution'] ?: 'N/A'; ?></td>
                                            <td><?php echo date('d M, Y', strtotime($user['created_at'])); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower($user['status']); ?>">
                                                    <?php echo ucfirst($user['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="view-user.php?id=<?php echo $user['id']; ?>" class="btn btn-primary btn-sm" style="padding: 5px 10px; font-size: 0.8rem;">View</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" style="text-align: center;">No user records found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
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
            
            // Date validation
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            
            endDateInput.addEventListener('change', function() {
                if (startDateInput.value && endDateInput.value) {
                    if (new Date(endDateInput.value) < new Date(startDateInput.value)) {
                        alert('End date cannot be earlier than start date');
                        endDateInput.value = '';
                    }
                }
            });
        });
    </script>
</body>
</html>