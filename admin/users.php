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

// Get all users
$users_sql = "SELECT * FROM users ORDER BY id DESC";
$users_result = mysqli_query($conn, $users_sql);

// Process user actions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Handle user status change
    if (isset($_POST['change_status'])) {
        $user_id = sanitizeInput($_POST['user_id']);
        $new_status = sanitizeInput($_POST['status']);
        
        $update_sql = "UPDATE users SET status = '$new_status' WHERE id = $user_id";
        
        if (mysqli_query($conn, $update_sql)) {
            setMessage("User status updated successfully.", "success");
        } else {
            setMessage("Error updating user status: " . mysqli_error($conn), "error");
        }
        
        redirectTo('users.php');
    }
    
    // Handle user type change
    if (isset($_POST['change_type'])) {
        $user_id = sanitizeInput($_POST['user_id']);
        $new_type = sanitizeInput($_POST['user_type']);
        // Update the role column instead of user_type
        $update_sql = "UPDATE users SET role = '$new_type' WHERE id = $user_id";
        
        if (mysqli_query($conn, $update_sql)) {
            setMessage("User type updated successfully.", "success");
        } else {
            setMessage("Error updating user type: " . mysqli_error($conn), "error");
        }
        
        redirectTo('users.php');
    }
    
    // Handle user deletion
    if (isset($_POST['delete_user'])) {
        $user_id = sanitizeInput($_POST['user_id']);
        
        // Check if user has any scholarships
        $check_scholarships_sql = "SELECT COUNT(*) as scholarship_count FROM scholarships WHERE user_id = $user_id";
        $scholarships_result = mysqli_query($conn, $check_scholarships_sql);
        $scholarship_count = mysqli_fetch_assoc($scholarships_result)['scholarship_count'];
        
        if ($scholarship_count > 0) {
            setMessage("Cannot delete user with active scholarships. Please resolve all scholarships first.", "error");
        } else {
            $delete_sql = "DELETE FROM users WHERE id = $user_id";
            
            if (mysqli_query($conn, $delete_sql)) {
                setMessage("User deleted successfully.", "success");
            } else {
                setMessage("Error deleting user: " . mysqli_error($conn), "error");
            }
        }
        
        redirectTo('users.php');
    }
}

// Search functionality
$search_query = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = sanitizeInput($_GET['search']);
    $users_sql = "SELECT * FROM users WHERE 
                 full_name LIKE '%$search_query%' OR 
                 email LIKE '%$search_query%' OR 
                 phone LIKE '%$search_query%' OR 
                 id_number LIKE '%$search_query%'
                 ORDER BY id DESC";
    $users_result = mysqli_query($conn, $users_sql);
}

// Filter by status
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status_filter = sanitizeInput($_GET['status']);
    $filter_condition = $search_query ? " AND status = '$status_filter'" : " WHERE status = '$status_filter'";
    $users_sql = "SELECT * FROM users" . ($search_query ? " WHERE 
                 (full_name LIKE '%$search_query%' OR 
                 email LIKE '%$search_query%' OR 
                 phone LIKE '%$search_query%' OR 
                 id_number LIKE '%$search_query%')" : "") . 
                 $filter_condition . " ORDER BY id DESC";
    $users_result = mysqli_query($conn, $users_sql);
}

// Filter by user type
if (isset($_GET['user_type']) && !empty($_GET['user_type'])) {
    $type_filter = sanitizeInput($_GET['user_type']);
    
    // Build the SQL query based on existing filters
    $where_clause = "";
    
    if ($search_query) {
        $where_clause = " WHERE (full_name LIKE '%$search_query%' OR 
                         email LIKE '%$search_query%' OR 
                         phone LIKE '%$search_query%' OR 
                         id_number LIKE '%$search_query%')";
    }
    
    if (isset($_GET['status']) && !empty($_GET['status'])) {
        $status_filter = sanitizeInput($_GET['status']);
        $where_clause = $where_clause ? $where_clause . " AND status = '$status_filter'" : " WHERE status = '$status_filter'";
    }
    
    $type_condition = $where_clause ? " AND role = '$type_filter'" : " WHERE role = '$type_filter'";
    $users_sql = "SELECT * FROM users" . $where_clause . $type_condition . " ORDER BY id DESC";
    $users_result = mysqli_query($conn, $users_sql);
}

// Pagination
$total_users = mysqli_num_rows($users_result);
$users_per_page = 10;
$total_pages = ceil($total_users / $users_per_page);

$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $users_per_page;

// Adjust the SQL query to include pagination
$pagination_sql = $users_sql . " LIMIT $offset, $users_per_page";
$paginated_result = mysqli_query($conn, $pagination_sql);

// Get admin data
$admin_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = $admin_id";
$result = mysqli_query($conn, $sql);
$admin = mysqli_fetch_assoc($result);
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'dark-mode' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel - <?php echo SITE_NAME; ?></title>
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
            font-size: 0.8rem;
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
            position: fixed;
            top: 70px;
            height: calc(100vh - 70px);
            overflow-y: auto;
            z-index: 99;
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
            border-left: 3px solid transparent;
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
            margin-left: 250px; /* Add margin equal to sidebar width */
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
            color: var(--dark-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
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
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            font-size: 1rem;
            background-color: var(--card-bg-color);
            color: var(--text-color);
            transition: border-color 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--admin-color);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.2);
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
            max-height: 60vh; /* Make table vertically scrollable */
            overflow-y: auto;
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

        /* Search and Filter Styles */
        .search-filter-container {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .search-box {
            flex: 1;
            min-width: 200px;
            position: relative;
        }
        
        .search-box input {
            width: 100%;
            padding: 10px 15px;
            padding-left: 40px;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            font-size: 1rem;
            background-color: var(--card-bg-color);
            color: var(--text-color);
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
        }
        
        .filter-box {
            min-width: 150px;
        }
        
        .filter-box select {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            font-size: 1rem;
            background-color: var(--card-bg-color);
            color: var(--text-color);
        }

        /* Pagination Styles */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 30px;
            gap: 5px;
        }
        
        .pagination a, .pagination span {
            display: inline-block;
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            color: var(--text-color);
            background-color: var(--card-bg-color);
            transition: all 0.3s;
        }
        
        .pagination a:hover {
            background-color: rgba(124, 58, 237, 0.1);
            border-color: var(--admin-color);
        }
        
        .pagination .active {
            background-color: var(--admin-color);
            color: white;
            border-color: var(--admin-color);
        }
        
        .pagination .disabled {
            color: #94a3b8;
            cursor: not-allowed;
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
            padding: 50px 0;
        }
        
        .modal-content {
            background-color: var(--card-bg-color);
            border-radius: var(--border-radius);
            max-width: 500px;
            margin: 0 auto;
            padding: 30px;
            position: relative;
            animation: modalFadeIn 0.3s;
            color: var(--text-color);
        }
        
        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-50px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .modal-close {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 1.5rem;
            color: #64748b;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .modal-close:hover {
            color: var(--danger-color);
        }
        
        .modal-title {
            font-size: 1.5rem;
            color: var(--dark-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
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
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .search-filter-container {
                flex-direction: column;
            }
            
            .modal-content {
                width: 90%;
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
                    <li><a href="users.php" class="active">Manage Users</a></li>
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
                <div class="">
                    
                </div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="scholarship-requests.php"><i class="fas fa-graduation-cap"></i> Scholarship Requests</a></li>
                <li><a href="approved-scholarships.php"><i class="fas fa-check-circle"></i> Approved Scholarships</a></li>
                <li><a href="rejected-scholarships.php"><i class="fas fa-times-circle"></i> Rejected Scholarships</a></li>
                <li><a href="users.php" class="active"><i class="fas fa-users"></i> Manage Users</a></li>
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
                <h2 class="page-title">Manage Users</h2>
                <a href="add-user.php" class="btn btn-admin"><i class="fas fa-plus"></i> Add New User</a>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- Search and Filter -->
            <div class="card">
                <h3 class="card-title">Search and Filter Users</h3>
                <div class="search-filter-container">
                    <form action="users.php" method="get" class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Search by name, email, phone or ID number" value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>">
                    </form>
                    
                    <div class="filter-box">
                        <select name="status" id="status-filter" onchange="applyFilters()">
                            <option value="">All Statuses</option>
                            <option value="active" <?php echo (isset($_GET['status']) && $_GET['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo (isset($_GET['status']) && $_GET['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                        </select>
                    </div>
                    
                    <div class="filter-box">
                        <select name="user_type" id="type-filter" onchange="applyFilters()">
                            <option value="">All User Types</option>
                            <option value="user" <?php echo (isset($_GET['user_type']) && $_GET['user_type'] == 'user') ? 'selected' : ''; ?>>Regular User</option>
                            <option value="admin" <?php echo (isset($_GET['user_type']) && $_GET['user_type'] == 'admin') ? 'selected' : ''; ?>>Administrator</option>
                        </select>
                    </div>
                    
                    <button type="button" class="btn btn-admin" onclick="resetFilters()">Reset Filters</button>
                </div>
            </div>
            
            <!-- Users Table -->
            <div class="card">
                <h3 class="card-title">Users (<?php echo $total_users; ?> total)</h3>
                
                <?php if (mysqli_num_rows($paginated_result) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>ID Number</th>
                                    <th>User Type</th>
                                    <th>Status</th>
                                    <th>Registered</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($user = mysqli_fetch_assoc($paginated_result)): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td><?php echo $user['full_name']; ?></td>
                                        <td><?php echo $user['email']; ?></td>
                                        <td><?php echo $user['phone']; ?></td>
                                        <td><?php echo $user['id_number']; ?></td>
                                        <td>
                                            <?php if ($user['role'] == 'admin'): ?>
                                                <span style="color: var(--admin-color);"><i class="fas fa-user-shield"></i> Administrator</span>
                                            <?php else: ?>
                                                <span><i class="fas fa-user"></i> Regular User</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $user['status']; ?>">
                                                <?php echo ucfirst($user['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d M, Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <div style="display: flex; gap: 5px;">
                                                <a href="view-user.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary" title="View User Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-warning" onclick="openStatusModal(<?php echo $user['id']; ?>, '<?php echo $user['status']; ?>')" title="Change Status">
                                                    <i class="fas fa-exchange-alt"></i>
                                                </button>
                                        
                                                <button type="button" class="btn btn-sm btn-danger" onclick="openDeleteModal(<?php echo $user['id']; ?>, '<?php echo $user['full_name']; ?>')" title="Delete User">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php if ($current_page > 1): ?>
                                <a href="?page=<?php echo $current_page - 1; ?><?php echo isset($_GET['search']) ? '&search=' . $_GET['search'] : ''; ?><?php echo isset($_GET['status']) ? '&status=' . $_GET['status'] : ''; ?><?php echo isset($_GET['user_type']) ? '&user_type=' . $_GET['user_type'] : ''; ?>">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </a>
                            <?php else: ?>
                                <span class="disabled"><i class="fas fa-chevron-left"></i> Previous</span>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if ($i == $current_page): ?>
                                    <span class="active"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?><?php echo isset($_GET['search']) ? '&search=' . $_GET['search'] : ''; ?><?php echo isset($_GET['status']) ? '&status=' . $_GET['status'] : ''; ?><?php echo isset($_GET['user_type']) ? '&user_type=' . $_GET['user_type'] : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($current_page < $total_pages): ?>
                                <a href="?page=<?php echo $current_page + 1; ?><?php echo isset($_GET['search']) ? '&search=' . $_GET['search'] : ''; ?><?php echo isset($_GET['status']) ? '&status=' . $_GET['status'] : ''; ?><?php echo isset($_GET['user_type']) ? '&user_type=' . $_GET['user_type'] : ''; ?>">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php else: ?>
                                <span class="disabled">Next <i class="fas fa-chevron-right"></i></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <p>No users found. <?php echo $search_query ? 'Try a different search term or ' : ''; ?><a href="add-user.php">add a new user</a>.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Status Change Modal -->
    <div id="status-modal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('status-modal')">&times;</span>
            <h3 class="modal-title">Change User Status</h3>
            <form method="post" action="users.php">
                <input type="hidden" name="user_id" id="status-user-id">
                
                <div class="form-group">
                    <label for="status">New Status</label>
                    <select name="status" id="status" class="form-control" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="pending">Pending</option>
                    </select>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('status-modal')">Cancel</button>
                    <button type="submit" name="change_status" class="btn btn-admin">Update Status</button>
                </div>
            </form>
        </div>
    </div>

    <!-- User Type Change Modal -->
    <div id="type-modal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('type-modal')">&times;</span>
            <h3 class="modal-title">Change User Type</h3>
            <form method="post" action="users.php">
                <input type="hidden" name="user_id" id="type-user-id">
                
                <div class="form-group">
                    <label for="user_type">New User Type</label>
                    <select name="user_type" id="user_type" class="form-control" required>
                        <option value="user">Regular User</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                
                <div class="alert alert-warning">
                    <p><strong>Warning:</strong> Changing a user to an administrator will give them full access to the admin panel and all system functions.</p>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('type-modal')">Cancel</button>
                    <button type="submit" name="change_type" class="btn btn-admin">Update User Type</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete User Modal -->
    <div id="delete-modal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('delete-modal')">&times;</span>
            <h3 class="modal-title">Delete User</h3>
            <p>Are you sure you want to delete the user <strong id="delete-user-name"></strong>?</p>
            
            <div class="alert alert-danger">
                <p><strong>Warning:</strong> This action cannot be undone. Users with active scholarships cannot be deleted.</p>
            </div>
            
            <form method="post" action="users.php">
                <input type="hidden" name="user_id" id="delete-user-id">
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('delete-modal')">Cancel</button>
                    <button type="submit" name="delete_user" class="btn btn-danger">Delete User</button>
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
        
        // Apply filters function
        function applyFilters() {
            const statusFilter = document.getElementById('status-filter').value;
            const typeFilter = document.getElementById('type-filter').value;
            const searchParams = new URLSearchParams(window.location.search);
            
            // Get current search query if exists
            const searchQuery = searchParams.get('search');
            
            // Build new URL with filters
            let url = 'users.php?';
            
            if (searchQuery) {
                url += 'search=' + encodeURIComponent(searchQuery) + '&';
            }
            
            if (statusFilter) {
                url += 'status=' + encodeURIComponent(statusFilter) + '&';
            }
            
            if (typeFilter) {
                url += 'user_type=' + encodeURIComponent(typeFilter) + '&';
            }
            
            // Remove trailing & if exists
            if (url.endsWith('&')) {
                url = url.slice(0, -1);
            }
            
            window.location.href = url;
        }
        
        // Reset filters function
        function resetFilters() {
            window.location.href = 'users.php';
        }
        
        // Modal functions
        function openStatusModal(userId, currentStatus) {
            document.getElementById('status-user-id').value = userId;
            document.getElementById('status').value = currentStatus;
            document.getElementById('status-modal').style.display = 'block';
        }
        
        function openTypeModal(userId, currentType) {
            document.getElementById('type-user-id').value = userId;
            document.getElementById('user_type').value = currentType;
            document.getElementById('type-modal').style.display = 'block';
        }
        
        function openDeleteModal(userId, userName) {
            document.getElementById('delete-user-id').value = userId;
            document.getElementById('delete-user-name').textContent = userName;
            document.getElementById('delete-modal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>

