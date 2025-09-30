<?php
include '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn()) {
    redirectTo('../login.php');
} elseif (!isAdmin()) {
    redirectTo('../user/dashboard.php');
}

// Get admin data
$admin_id = $_SESSION['user_id'];
// Check if admin is in admin_users table first, then users table
$sql = "SELECT * FROM admin_users WHERE id = $admin_id";
$result = mysqli_query($conn, $sql);
if (mysqli_num_rows($result) == 0) {
    // If not found in admin_users, check users table
    $sql = "SELECT * FROM users WHERE id = $admin_id";
    $result = mysqli_query($conn, $sql);
}
$admin = mysqli_fetch_assoc($result);

// Get statistics
// Total users
$users_sql = "SELECT COUNT(*) as count FROM users WHERE role = 'user'";
$users_result = mysqli_query($conn, $users_sql);
$total_users = mysqli_fetch_assoc($users_result)['count'];

// Total scholarships
$scholarships_sql = "SELECT COUNT(*) as count FROM scholarships";
$scholarships_result = mysqli_query($conn, $scholarships_sql);
$total_scholarships = mysqli_fetch_assoc($scholarships_result)['count'];

// Pending scholarships
$pending_scholarships_sql = "SELECT COUNT(*) as count FROM scholarships WHERE status = 'pending'";
$pending_scholarships_result = mysqli_query($conn, $pending_scholarships_sql);
$pending_scholarships = mysqli_fetch_assoc($pending_scholarships_result)['count'];

// Approved scholarships
$approved_scholarships_sql = "SELECT COUNT(*) as count FROM scholarships WHERE status IN ('approved', 'disbursed', 'repaying')";
$approved_scholarships_result = mysqli_query($conn, $approved_scholarships_sql);
$approved_scholarships = mysqli_fetch_assoc($approved_scholarships_result)['count'];

// Total scholarship amount
$total_amount_sql = "SELECT SUM(scholarship_amount) as total FROM scholarships WHERE status IN ('approved', 'disbursed', 'repaying', 'completed')";
$total_amount_result = mysqli_query($conn, $total_amount_sql);
$total_amount = mysqli_fetch_assoc($total_amount_result)['total'] ?: 0;

// Recent scholarship applications
$recent_scholarships_sql = "SELECT s.*, u.full_name, u.email FROM scholarships s 
                    JOIN users u ON s.user_id = u.id 
                    ORDER BY s.created_at DESC LIMIT 5";
$recent_scholarships_result = mysqli_query($conn, $recent_scholarships_sql);

// Recent users
$recent_users_sql = "SELECT * FROM users WHERE role = 'user' ORDER BY created_at DESC LIMIT 5";
$recent_users_result = mysqli_query($conn, $recent_users_sql);
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'dark-mode' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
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

        /* Dashboard Specific Styles */
        .dashboard-container {
            display: flex;
            min-height: calc(100vh - 140px);
        }
        
        .sidebar {
            position: fixed;
            top: 80px;
            left: 0;
            width: 250px;
            height: calc(100vh - 80px);
            background-color: var(--card-bg-color);
            border-right: 1px solid var(--border-color);
            padding: 20px 0;
            overflow-y: auto;
            z-index: 50;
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
            margin-left: 250px;
            padding: 30px;
            background-color: var(--bg-color);
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .dashboard-title {
            font-size: 1.8rem;
            color: var(--dark-color);
        }
        
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .dashboard-card {
            background-color: var(--card-bg-color);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 20px;
        }
        
        .dashboard-card-title {
            font-size: 1.1rem;
            color: var(--text-color);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        
        .dashboard-card-title i {
            margin-right: 10px;
            color: var(--admin-color);
        }
        
        .dashboard-card-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 10px;
        }
        
        .dashboard-card-description {
            color: #64748b;
            font-size: 0.9rem;
        }
        
        .recent-section {
            background-color: var(--card-bg-color);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .recent-section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .recent-section-title {
            font-size: 1.2rem;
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
        
        .no-results {
            text-align: center;
            padding: 20px;
            color: var(--text-color);
            font-style: italic;
        }
        
        .highlight {
            background-color: rgba(124, 58, 237, 0.2);
            padding: 2px 0;
            border-radius: 2px;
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
                position: fixed;
                top: 0;
                left: -100%;
                width: 100%;
                height: 100vh;
                background-color: var(--card-bg-color);
                padding: 80px 0 20px;
                transition: left 0.3s ease;
                z-index: 100;
                overflow-y: auto;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            footer {
                margin-left: 0;
            }
            
            .mobile-menu-toggle {
                display: block;
                margin-bottom: 20px;
            }
            
            .dashboard-cards {
                grid-template-columns: 1fr;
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
                    
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="scholarship-requests.php">Scholarship Requests</a></li>
                    <li><a href="users.php">Manage Users</a></li>
                    <li><a href="reports.php">Reports</a></li>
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
                <div class="user-info">
                   
                </div>
            </div>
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
            
            <div class="dashboard-header">
                <h2 class="dashboard-title">Admin Dashboard</h2>
                <div>
                    <a href="reports.php" class="btn btn-admin btn-sm"><i class="fas fa-chart-bar"></i> Generate Report</a>
                </div>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- Global Search Box -->
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="globalSearch" placeholder="Search for scholarships, users, or anything...">
            </div>
            
            <div class="dashboard-cards">
                <div class="dashboard-card">
                    <div class="dashboard-card-title">
                        <i class="fas fa-users"></i> Total Users
                    </div>
                    <div class="dashboard-card-value">
                        <?php echo $total_users; ?>
                    </div>
                    <div class="dashboard-card-description">
                        Registered users
                    </div>
                </div>
                
                <div class="dashboard-card">
                    <div class="dashboard-card-title">
                        <i class="fas fa-graduation-cap"></i> Total Scholarships
                    </div>
                    <div class="dashboard-card-value">
                        <?php echo $total_scholarships; ?>
                    </div>
                    <div class="dashboard-card-description">
                        Total scholarship applications
                    </div>
                </div>
                
                <div class="dashboard-card">
                    <div class="dashboard-card-title">
                        <i class="fas fa-clock"></i> Pending Scholarships
                    </div>
                    <div class="dashboard-card-value">
                        <?php echo $pending_scholarships; ?>
                    </div>
                    <div class="dashboard-card-description">
                        Awaiting approval
                    </div>
                </div>
                
                <div class="dashboard-card">
                    <div class="dashboard-card-title">
                        <i class="fas fa-money-check"></i> Total Amount
                    </div>
                    <div class="dashboard-card-value">
                        <?php echo formatCurrency($total_amount); ?>
                    </div>
                    <div class="dashboard-card-description">
                        Total approved scholarship amount
                    </div>
                </div>
            </div>
            
            <div class="recent-section">
                <div class="recent-section-header">
                    <h3 class="recent-section-title">Recent Scholarship Applications</h3>
                    <div>
                        <input type="text" id="scholarshipSearch" placeholder="Search scholarships..." style="padding: 6px 12px; border-radius: 4px; border: 1px solid var(--border-color); margin-right: 10px;">
                        <a href="scholarship-requests.php" class="btn btn-admin btn-sm">View All</a>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table id="scholarshipsTable">
                        <thead>
                            <tr>
                                <th>Scholarship ID</th>
                                <th>Student</th>
                                <th>Amount</th>
                                <th>Purpose</th>
                                <th>Created Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($recent_scholarships_result) > 0): ?>
                                <?php while ($scholarship = mysqli_fetch_assoc($recent_scholarships_result)): ?>
                                    <tr class="scholarship-row">
                                        <td><?php echo !empty($scholarship['application_number']) ? $scholarship['application_number'] : '#SCHOLARSHIP-'.safeArrayAccess($scholarship, 'id'); ?></td>
                                        <td><?php echo safeArrayAccess($scholarship, 'full_name'); ?></td>
                                        <td><?php echo formatCurrency(safeArrayAccess($scholarship, 'scholarship_amount')); ?></td>
                                        <td><?php echo safeArrayAccess($scholarship, 'purpose'); ?></td>
                                        <td><?php echo date('d M, Y', strtotime(safeArrayAccess($scholarship, 'created_at'))); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower(safeArrayAccess($scholarship, 'status')); ?>">
                                                <?php echo ucfirst(safeArrayAccess($scholarship, 'status')); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="view-scholarship.php?id=<?php echo safeArrayAccess($scholarship, 'id'); ?>" class="btn btn-primary btn-sm" style="padding: 5px 10px; font-size: 0.8rem;">View</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr id="noScholarshipsRow">
                                    <td colspan="7" style="text-align: center;">No scholarship applications found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="recent-section">
                <div class="recent-section-header">
                    <h3 class="recent-section-title">Recent Users</h3>
                    <div>
                        <input type="text" id="userSearch" placeholder="Search users..." style="padding: 6px 12px; border-radius: 4px; border: 1px solid var(--border-color); margin-right: 10px;">
                        <a href="users.php" class="btn btn-admin btn-sm">View All</a>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table id="usersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Institution</th>
                                <th>Registration Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($recent_users_result) > 0): ?>
                                <?php while ($user = mysqli_fetch_assoc($recent_users_result)): ?>
                                    <tr class="user-row">
                                        <td>#<?php echo safeArrayAccess($user, 'id'); ?></td>
                                        <td><?php echo safeArrayAccess($user, 'full_name'); ?></td>
                                        <td><?php echo safeArrayAccess($user, 'email'); ?></td>
                                        <td><?php echo safeArrayAccess($user, 'institution') ?: 'N/A'; ?></td>
                                        <td><?php echo date('d M, Y', strtotime(safeArrayAccess($user, 'created_at'))); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower(safeArrayAccess($user, 'status')); ?>">
                                                <?php echo ucfirst(safeArrayAccess($user, 'status')); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="view-user.php?id=<?php echo safeArrayAccess($user, 'id'); ?>" class="btn btn-primary btn-sm" style="padding: 5px 10px; font-size: 0.8rem;">View</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr id="noUsersRow">
                                    <td colspan="7" style="text-align: center;">No users found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
            
            // Scholarship search functionality
            const scholarshipSearch = document.getElementById('scholarshipSearch');
            const scholarshipsTable = document.getElementById('scholarshipsTable');
            const scholarshipRows = scholarshipsTable.querySelectorAll('.scholarship-row');
            
            scholarshipSearch.addEventListener('keyup', function() {
                const searchTerm = this.value.toLowerCase();
                let visibleRows = 0;
                
                scholarshipRows.forEach(row => {
                    const scholarshipId = row.cells[0].textContent.toLowerCase();
                    const studentName = row.cells[1].textContent.toLowerCase();
                    const amount = row.cells[2].textContent.toLowerCase();
                    const purpose = row.cells[3].textContent.toLowerCase();
                    const date = row.cells[4].textContent.toLowerCase();
                    const status = row.cells[5].textContent.toLowerCase();
                    
                    if (scholarshipId.includes(searchTerm) || 
                        studentName.includes(searchTerm) || 
                        amount.includes(searchTerm) || 
                        purpose.includes(searchTerm) || 
                        date.includes(searchTerm) || 
                        status.includes(searchTerm)) {
                        row.style.display = '';
                        visibleRows++;
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                // Show "no results" message if no matching rows
                const noResultsRow = scholarshipsTable.querySelector('.no-results-row');
                
                if (visibleRows === 0) {
                    if (!noResultsRow) {
                        const tbody = scholarshipsTable.querySelector('tbody');
                        const newRow = document.createElement('tr');
                        newRow.className = 'no-results-row';
                        const cell = document.createElement('td');
                        cell.setAttribute('colspan', '7');
                        cell.className = 'no-results';
                        cell.textContent = 'No matching scholarships found.';
                        newRow.appendChild(cell);
                        tbody.appendChild(newRow);
                    } else {
                        noResultsRow.style.display = '';
                    }
                } else if (noResultsRow) {
                    noResultsRow.style.display = 'none';
                }
            });
            
            // User search functionality
            const userSearch = document.getElementById('userSearch');
            const usersTable = document.getElementById('usersTable');
            const userRows = usersTable.querySelectorAll('.user-row');
            
            userSearch.addEventListener('keyup', function() {
                const searchTerm = this.value.toLowerCase();
                let visibleRows = 0;
                
                userRows.forEach(row => {
                    const userId = row.cells[0].textContent.toLowerCase();
                    const userName = row.cells[1].textContent.toLowerCase();
                    const email = row.cells[2].textContent.toLowerCase();
                    const institution = row.cells[3].textContent.toLowerCase();
                    const date = row.cells[4].textContent.toLowerCase();
                    const status = row.cells[5].textContent.toLowerCase();
                    
                    if (userId.includes(searchTerm) || 
                        userName.includes(searchTerm) || 
                        email.includes(searchTerm) || 
                        institution.includes(searchTerm) || 
                        date.includes(searchTerm) || 
                        status.includes(searchTerm)) {
                        row.style.display = '';
                        visibleRows++;
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                // Show "no results" message if no matching rows
                const noResultsRow = usersTable.querySelector('.no-results-row');
                
                if (visibleRows === 0) {
                    if (!noResultsRow) {
                        const tbody = usersTable.querySelector('tbody');
                        const newRow = document.createElement('tr');
                        newRow.className = 'no-results-row';
                        const cell = document.createElement('td');
                        cell.setAttribute('colspan', '7');
                        cell.className = 'no-results';
                        cell.textContent = 'No matching users found.';
                        newRow.appendChild(cell);
                        tbody.appendChild(newRow);
                    } else {
                        noResultsRow.style.display = '';
                    }
                } else if (noResultsRow) {
                    noResultsRow.style.display = 'none';
                }
            });
            
            // Global search functionality
            const globalSearch = document.getElementById('globalSearch');
            
            globalSearch.addEventListener('keyup', function() {
                const searchTerm = this.value.toLowerCase();
                
                // Trigger both scholarship and user searches
                scholarshipSearch.value = searchTerm;
                userSearch.value = searchTerm;
                
                // Create and dispatch keyup events
                const event = new Event('keyup');
                scholarshipSearch.dispatchEvent(event);
                userSearch.dispatchEvent(event);
                
                // Highlight matching sections
                if (searchTerm.length > 2) {
                    highlightMatches(searchTerm);
                } else {
                    removeHighlights();
                }
            });
            
            // Function to highlight matching text
            function highlightMatches(term) {
                removeHighlights(); // Remove existing highlights first
                
                const tables = document.querySelectorAll('table');
                tables.forEach(table => {
                    const cells = table.querySelectorAll('td');
                    cells.forEach(cell => {
                        if (cell.innerHTML.toLowerCase().includes(term)) {
                            const regex = new RegExp('(' + term + ')', 'gi');
                            cell.innerHTML = cell.innerHTML.replace(regex, '<span class="highlight">$1</span>');
                        }
                    });
                });
            }
            
            // Function to remove highlights
            function removeHighlights() {
                const highlights = document.querySelectorAll('.highlight');
                highlights.forEach(highlight => {
                    const parent = highlight.parentNode;
                    parent.replaceChild(document.createTextNode(highlight.textContent), highlight);
                    parent.normalize();
                });
            }
        });
    </script>
</body>
</html>