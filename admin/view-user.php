<?php
include '../includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirectTo('../login.php');
}

// Check if user is admin, redirect if not
if (!isAdmin()) {
    setMessage("You don't have permission to access this page.", "error");
    redirectTo('../index.php');
}

// Check if user ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setMessage("Invalid user ID.", "error");
    redirectTo('users.php');
}

$user_id = sanitizeInput($_GET['id']);

// Get user data
$user_sql = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_sql);

if (mysqli_num_rows($user_result) == 0) {
    setMessage("User not found.", "error");
    redirectTo('users.php');
}

$user = mysqli_fetch_assoc($user_result);

// Get user's scholarships
$scholarships_sql = "SELECT * FROM scholarships WHERE user_id = $user_id ORDER BY created_at DESC";
$scholarships_result = mysqli_query($conn, $scholarships_sql);

// Note: Scholarships don't have repayments like loans

// Calculate user statistics
$total_scholarships_sql = "SELECT COUNT(*) as total_scholarships, 
                   SUM(scholarship_amount) as total_amount,
                   SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_scholarships,
                   SUM(CASE WHEN status = 'disbursed' THEN 1 ELSE 0 END) as disbursed_scholarships
                   FROM scholarships WHERE user_id = $user_id";
$stats_result = mysqli_query($conn, $total_scholarships_sql);
$stats = mysqli_fetch_assoc($stats_result);

// Check if activity_log table exists
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'activity_log'");
if (mysqli_num_rows($table_check) > 0) {
    // Table exists, proceed with query
    $activity_sql = "SELECT * FROM activity_log WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 20";
    $activity_result = mysqli_query($conn, $activity_sql);
} else {
    // Table doesn't exist, set result to null
    $activity_result = null;
}

// Process user actions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Handle user status change
    if (isset($_POST['change_status'])) {
        $new_status = sanitizeInput($_POST['status']);
        
        $update_sql = "UPDATE users SET status = '$new_status' WHERE id = $user_id";
        
        if (mysqli_query($conn, $update_sql)) {
            setMessage("User status updated successfully.", "success");
        } else {
            setMessage("Error updating user status: " . mysqli_error($conn), "error");
        }
        
        redirectTo('view-user.php?id=' . $user_id);
    }
    
    // Handle user type change
    if (isset($_POST['change_type'])) {
        $new_type = sanitizeInput($_POST['user_type']);
        // Update the role column instead of user_type
        $update_sql = "UPDATE users SET role = '$new_type' WHERE id = $user_id";
        
        if (mysqli_query($conn, $update_sql)) {
            setMessage("User type updated successfully.", "success");
        } else {
            setMessage("Error updating user type: " . mysqli_error($conn), "error");
        }
        
        redirectTo('view-user.php?id=' . $user_id);
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'dark-mode' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View User - Admin Panel - <?php echo SITE_NAME; ?></title>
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
            padding: 8px 16px;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 0.9rem;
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
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .card-title {
            font-size: 1.2rem;
            color: var(--admin-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }

        /* User Profile Styles */
        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 30px;
            border: 4px solid var(--card-bg-color);
            box-shadow: var(--box-shadow);
        }
        
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-info h3 {
            font-size: 1.5rem;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .profile-info p {
            color: #64748b;
            margin-bottom: 10px;
        }
        
        .profile-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .profile-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            flex: 1;
            min-width: 200px;
            background-color: var(--card-bg-color);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 20px;
            text-align: center;
        }
        
        .stat-card h4 {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 10px;
        }
        
        .stat-card .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--admin-color);
        }
        
        .stat-card .stat-subvalue {
            font-size: 0.9rem;
            color: #64748b;
            margin-top: 5px;
        }
        
        .detail-row {
            display: flex;
            border-bottom: 1px solid var(--border-color);
            padding: 15px 0;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            width: 200px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .detail-value {
            flex: 1;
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
        
        .status-active {
            background-color: #dcfce7;
            color: #166534;
        }
        
        .status-inactive {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        /* Loan Status Styles */
        .loan-status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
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

        /* Tabs Styles */
        .tabs {
            display: flex;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 20px;
            overflow-x: auto; /* Allow horizontal scrolling on small screens */
            white-space: nowrap; /* Prevent tab text from wrapping */
        }
        
        .tab {
            padding: 15px 25px;
            cursor: pointer;
            font-weight: 600;
            color: #64748b;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .tab:hover {
            color: var(--admin-color);
        }
        
        .tab.active {
            color: var(--admin-color);
            border-bottom-color: var(--admin-color);
        }
        
        .tab-content {
            display: none;
            padding-top: 20px;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Alert Styles */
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
        
        .alert-warning {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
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
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-avatar {
                margin-right: 0;
                margin-bottom: 20px;
            }
            
            .profile-actions {
                justify-content: center;
            }
            
            .detail-row {
                flex-direction: column;
            }
            
            .detail-label {
                width: 100%;
                margin-bottom: 5px;
            }
            
            .profile-stats {
                flex-direction: column;
                gap: 10px;
            }
            
            .stat-card {
                min-width: 100%;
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
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="users.php" class="active">Users</a></li>
                    <li><a href="../logout.php">Logout</a></li>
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
                <li><a href="scholarship-requests.php"><i class="fas fa-graduation-cap"></i> Scholarship Requests</a></li>
                <li><a href="approved-scholarships.php"><i class="fas fa-check-circle"></i> Approved Scholarships</a></li>
                <li><a href="rejected-scholarships.php"><i class="fas fa-times-circle"></i> Rejected Scholarships</a></li>
                <li><a href="users.php" class="active"><i class="fas fa-users"></i> Manage Users</a></li>
                <li><a href="add-committee.php"><i class="fas fa-user-shield"></i> Add Committee</a></li>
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
                <h2 class="page-title">User Profile</h2>
                <div>
                    <a href="users.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Back to Users</a>
                </div>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- User Profile Header -->
            <div class="card">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <img src="../assets/images/default.jpg" alt="<?php echo $user['full_name']; ?>">
                    </div>
                    <div class="profile-info">
                        <h3><?php echo $user['full_name']; ?></h3>
                        <p><i class="fas fa-envelope"></i> <?php echo $user['email']; ?></p>
                        <p><i class="fas fa-phone"></i> <?php echo $user['phone']; ?></p>
                        <p>
                            <span class="status-badge status-<?php echo $user['status']; ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                            <?php if (isset($user['role']) && $user['role'] == 'admin'): ?>
                                <span style="margin-left: 10px; color: var(--admin-color);"><i class="fas fa-user-shield"></i> Administrator</span>
                            <?php else: ?>
                                <span style="margin-left: 10px;"><i class="fas fa-user"></i> Regular User</span>
                            <?php endif; ?>
                        </p>
                        <div class="profile-actions">
                            <a href="edit-user.php?id=<?php echo $user['id']; ?>" class="btn btn-primary">
                                <i class="fas fa-edit"></i> Edit User
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- User Statistics -->
            <div class="profile-stats">
                <div class="stat-card">
                    <h4>Total Scholarships</h4>
                    <div class="stat-value"><?php echo $stats['total_scholarships'] ?: 0; ?></div>
                </div>
                <div class="stat-card">
                    <h4>Total Scholarship Amount</h4>
                    <div class="stat-value"><?php echo formatCurrency($stats['total_amount'] ?: 0); ?></div>
                </div>
                <div class="stat-card">
                    <h4>Approved Scholarships</h4>
                    <div class="stat-value"><?php echo $stats['approved_scholarships'] ?: 0; ?></div>
                </div>
                <div class="stat-card">
                    <h4>Disbursed Scholarships</h4>
                    <div class="stat-value"><?php echo $stats['disbursed_scholarships'] ?: 0; ?></div>
                </div>
            </div>
            
            <!-- User Details Tabs -->
            <div class="card">
                <div class="tabs">
                    <div class="tab active" data-tab="personal-info">Personal Information</div>
                    <div class="tab" data-tab="scholarships">Scholarships</div>
                </div>
                
                <!-- Personal Information Tab -->
                <div class="tab-content active" id="personal-info">
                    <h3 class="card-title">Personal Information</h3>
                    
                    <div class="detail-row">
                        <div class="detail-label">Full Name</div>
                        <div class="detail-value"><?php echo $user['full_name']; ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Email</div>
                        <div class="detail-value"><?php echo $user['email']; ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Phone</div>
                        <div class="detail-value"><?php echo $user['phone']; ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">ID Number</div>
                        <div class="detail-value"><?php echo $user['id_number']; ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Date of Birth</div>
                        <div class="detail-value">
                            <?php 
                            if (isset($user['date_of_birth']) && !empty($user['date_of_birth'])) {
                                echo date('d M, Y', strtotime($user['date_of_birth']));
                            } else {
                                echo 'Not provided';
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Gender</div>
                        <div class="detail-value">
                            <?php 
                            if (isset($user['gender']) && !empty($user['gender'])) {
                                echo ucfirst($user['gender']);
                            } else {
                                echo 'Not provided';
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Address</div>
                        <div class="detail-value"><?php echo $user['address'] ?? 'Not provided'; ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">County</div>
                        <div class="detail-value"><?php echo $user['county'] ?? 'Not provided'; ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Subcounty</div>
                        <div class="detail-value"><?php echo $user['subcounty'] ?? 'Not provided'; ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Ward</div>
                        <div class="detail-value"><?php echo $user['ward'] ?? 'Not provided'; ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Constituency</div>
                        <div class="detail-value"><?php echo $user['constituency'] ?? 'Not provided'; ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">City</div>
                        <div class="detail-value"><?php echo $user['city'] ?? 'Not provided'; ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Status</div>
                        <div class="detail-value">
                            <span class="status-badge status-<?php echo $user['status']; ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">User Type</div>
                        <div class="detail-value">
                            <?php if (isset($user['role']) && $user['role'] == 'admin'): ?>
                                <span style="color: var(--admin-color);"><i class="fas fa-user-shield"></i> Administrator</span>
                            <?php else: ?>
                                <span><i class="fas fa-user"></i> Regular User</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Registered On</div>
                        <div class="detail-value"><?php echo date('d M, Y h:i A', strtotime($user['created_at'])); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Last Updated</div>
                        <div class="detail-value"><?php echo isset($user['updated_at']) && $user['updated_at'] ? date('d M, Y h:i A', strtotime($user['updated_at'])) : 'Never'; ?></div>
                    </div>
                </div>
                
                <!-- Scholarships Tab -->
                <div class="tab-content" id="scholarships">
                    <h3 class="card-title">Scholarships</h3>
                    
                    <?php if (mysqli_num_rows($scholarships_result) > 0): ?>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Purpose</th>
                                        <th>Amount</th>
                                        <th>Interest</th>
                                        <th>Term</th>
                                        <th>Status</th>
                                        <th>Applied On</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($scholarship = mysqli_fetch_assoc($scholarships_result)): ?>
                                        <tr>
                                            <td>#SCHOLARSHIP-<?php echo $scholarship['id']; ?></td>
                                            <td><?php echo $scholarship['purpose']; ?></td>
                                            <td><?php echo formatCurrency($scholarship['scholarship_amount']); ?></td>
                                            <td><?php echo isset($scholarship['interest_rate']) ? $scholarship['interest_rate'] . '%' : 'N/A'; ?></td>
                                            <td><?php echo isset($scholarship['repayment_period']) ? $scholarship['repayment_period'] . ' months' : 'N/A'; ?></td>
                                            <td>
                                                <span class="scholarship-status scholarship-status-<?php echo strtolower($scholarship['status']); ?>">
                                                    <?php echo ucfirst($scholarship['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d M, Y', strtotime($scholarship['created_at'])); ?></td>
                                            <td>
                                                <a href="view-scholarship.php?id=<?php echo $scholarship['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                                                        <p>This user has not applied for any scholarships yet.</p>
                        </div>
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
            
            // Tabs functionality
            const tabs = document.querySelectorAll('.tab');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    // Remove active class from all tabs and contents
                    tabs.forEach(t => t.classList.remove('active'));
                    tabContents.forEach(c => c.classList.remove('active'));
                    
                    // Add active class to clicked tab
                    this.classList.add('active');
                    
                    // Show corresponding content
                    const tabId = this.getAttribute('data-tab');
                    document.getElementById(tabId).classList.add('active');
                    
                    // Update URL hash for direct linking
                    history.replaceState(null, null, '#' + tabId);
                });
            });
            
            // Check for hash in URL on page load
            if (window.location.hash) {
                const hash = window.location.hash.substring(1);
                const tab = document.querySelector(`.tab[data-tab="${hash}"]`);
                if (tab) {
                    tab.click();
                }
            }
        });
    </script>
</body>
</html>

