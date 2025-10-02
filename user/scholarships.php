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

// Get user's scholarships
$status_filter = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';

if (!empty($status_filter)) {
    $scholarships_sql = "SELECT * FROM scholarships WHERE user_id = $user_id AND status = '$status_filter' ORDER BY created_at DESC";
} else {
    $scholarships_sql = "SELECT * FROM scholarships WHERE user_id = $user_id ORDER BY created_at DESC";
}

$scholarships_result = mysqli_query($conn, $scholarships_sql);

// Get scholarship status counts
$pending_count_sql = "SELECT COUNT(*) as count FROM scholarships WHERE user_id = $user_id AND status = 'pending'";
$pending_count_result = mysqli_query($conn, $pending_count_sql);
$pending_count = mysqli_fetch_assoc($pending_count_result)['count'];

$approved_count_sql = "SELECT COUNT(*) as count FROM scholarships WHERE user_id = $user_id AND status = 'approved'";
$approved_count_result = mysqli_query($conn, $approved_count_sql);
$approved_count = mysqli_fetch_assoc($approved_count_result)['count'];

$rejected_count_sql = "SELECT COUNT(*) as count FROM scholarships WHERE user_id = $user_id AND status = 'rejected'";
$rejected_count_result = mysqli_query($conn, $rejected_count_sql);
$rejected_count = mysqli_fetch_assoc($rejected_count_result)['count'];

$active_count_sql = "SELECT COUNT(*) as count FROM scholarships WHERE user_id = $user_id AND status = 'disbursed'";
$active_count_result = mysqli_query($conn, $active_count_sql);
$active_count = mysqli_fetch_assoc($active_count_result)['count'];

$completed_count_sql = "SELECT COUNT(*) as count FROM scholarships WHERE user_id = $user_id AND status = 'completed'";
$completed_count_result = mysqli_query($conn, $completed_count_sql);
$completed_count = mysqli_fetch_assoc($completed_count_result)['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Scholarships - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ===== ENHANCED USER DASHBOARD STYLES ===== */
        :root {
            /* Enhanced Color Palette */
            --primary-color: #1e3a8a; /* Deep royal blue */
            --primary-light: #3b82f6; /* Lighter blue */
            --primary-dark: #1e40af; /* Darker blue */
            --secondary-color: #0ea5e9; /* Sky blue */
            --secondary-light: #38bdf8; /* Light sky blue */
            --accent-color: #f59e0b; /* Golden yellow */
            --accent-light: #fbbf24; /* Light golden */
            --success-color: #10b981; /* Emerald */
            --warning-color: #f59e0b; /* Amber */
            --danger-color: #ef4444; /* Red */
            --info-color: #06b6d4; /* Cyan */
            
            /* Neutral Colors */
            --white: #ffffff;
            --gray-50: #f8fafc;
            --gray-100: #f1f5f9;
            --gray-200: #e2e8f0;
            --gray-300: #cbd5e1;
            --gray-400: #94a3b8;
            --gray-500: #64748b;
            --gray-600: #475569;
            --gray-700: #334155;
            --gray-800: #1e293b;
            --gray-900: #0f172a;
            
            /* Text Colors */
            --text-primary: var(--gray-900);
            --text-secondary: var(--gray-700);
            --text-muted: var(--gray-500);
            --text-light: var(--gray-400);
            
            /* Background Colors */
            --bg-primary: var(--white);
            --bg-secondary: var(--gray-50);
            --bg-muted: var(--gray-100);
            
            /* Design System */
            --border-radius: 12px;
            --border-radius-sm: 8px;
            --border-radius-lg: 16px;
            --border-radius-xl: 20px;
            --border-radius-full: 9999px;
            
            /* Enhanced Shadows */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --shadow-2xl: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            
            /* Typography */
            --font-weight-normal: 400;
            --font-weight-medium: 500;
            --font-weight-semibold: 600;
            --font-weight-bold: 700;
            --text-xs: 0.75rem;
            --text-sm: 0.875rem;
            --text-base: 1rem;
            --text-lg: 1.125rem;
            --text-xl: 1.25rem;
            --text-2xl: 1.5rem;
            --text-3xl: 1.875rem;
            
            /* Gradients */
            --gradient-primary: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            --gradient-secondary: linear-gradient(135deg, var(--secondary-color) 0%, var(--accent-color) 100%);
            --gradient-success: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
            --gradient-warning: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);
            --gradient-danger: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
            
            /* Transitions */
            --transition-fast: 0.15s ease-in-out;
            --transition-normal: 0.3s ease-in-out;
            --transition-slow: 0.5s ease-in-out;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            line-height: 1.6;
            color: var(--text-primary);
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            font-size: var(--text-base);
        }


        /* Layout Components */
        .container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        /* Enhanced Button System */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: var(--gradient-primary);
            color: var(--white);
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: var(--font-weight-semibold);
            font-size: var(--text-sm);
            transition: all var(--transition-normal);
            box-shadow: var(--shadow-md);
            text-decoration: none;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            background: var(--gradient-secondary);
            color: var(--white);
        }

        .btn-primary {
            background: var(--gradient-primary);
        }

        .btn-success {
            background: var(--gradient-success);
        }

        .btn-warning {
            background: var(--gradient-warning);
        }

        .btn-danger {
            background: var(--gradient-danger);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: var(--text-xs);
        }


        /* Enhanced Header Styles */
        header {
            background: var(--white);
            border-bottom: 1px solid var(--gray-200);
            box-shadow: var(--shadow-lg);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: all var(--transition-normal);
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            position: relative;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .logo h1 {
            font-size: var(--text-2xl);
            font-weight: var(--font-weight-bold);
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: var(--text-xl);
            color: var(--primary-color);
            cursor: pointer;
            padding: 0.5rem;
            border-radius: var(--border-radius);
            transition: all var(--transition-normal);
        }

        .mobile-menu-btn:hover {
            background: var(--bg-secondary);
        }

        nav ul {
            display: flex;
            gap: 0.5rem;
            list-style: none;
        }

        nav ul li a {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-secondary);
            font-weight: var(--font-weight-medium);
            padding: 0.75rem 1rem;
            border-radius: var(--border-radius);
            transition: all var(--transition-normal);
            text-decoration: none;
        }

        nav ul li a:hover,
        nav ul li a.active {
            background: var(--gradient-primary);
            color: var(--white);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }
            color: var(--primary-color);
            cursor: pointer;
        }

        /* Dashboard Layout */
        .dashboard-container {
            display: flex;
            min-height: calc(100vh - 140px);
        }
        
        .sidebar {
            width: 280px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            padding: 0;
            position: fixed;
            top: 90px;
            left: 0;
            height: calc(100vh - 90px);
            overflow-y: auto;
            z-index: 50;
            transition: all 0.3s;
        }
        
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
        
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 1rem 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 0.25rem;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: #64748b;
            font-weight: 500;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all 0.3s;
            position: relative;
            border-left: 3px solid transparent;
        }

        .sidebar-menu a::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            opacity: 0;
            transition: opacity 0.3s;
            z-index: -1;
        }
        
        .sidebar-menu a:hover, 
        .sidebar-menu a.active {
            color: white;
            border-left-color: #f59e0b;
            transform: translateX(4px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .sidebar-menu a:hover::before,
        .sidebar-menu a.active::before {
            opacity: 1;
        }
        
        .sidebar-menu a i {
            margin-right: 0.75rem;
            font-size: 1.125rem;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            background: transparent;
            min-height: calc(100vh - 80px);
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
            padding: 1.25rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .user-profile::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.05) 0%, transparent 50%);
            pointer-events: none;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            overflow: hidden;
            margin: 0 auto 0.75rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 1;
        }
        
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .user-info {
            text-align: center;
            position: relative;
            z-index: 1;
        }
        
        .user-name {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 0.125rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .user-email {
            font-size: 0.75rem;
            opacity: 0.9;
            font-weight: 500;
        }
        
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-color);
            cursor: pointer;
        }


        /* Enhanced Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            background: transparent;
            min-height: calc(100vh - 80px);
        }

        .mobile-menu-toggle {
            display: none;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: none;
            padding: 0.75rem;
            border-radius: var(--border-radius);
            font-size: var(--text-lg);
            color: var(--primary-color);
            cursor: pointer;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-md);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 2rem;
            background: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--gray-200);
        }

        .page-title {
            font-size: var(--text-3xl);
            font-weight: var(--font-weight-bold);
            color: var(--text-primary);
            margin: 0;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Enhanced Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            overflow-x: auto;
            background: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            padding: 0.5rem;
            border: 1px solid var(--gray-200);
        }
        
        .filter-tab {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.875rem 1.25rem;
            color: var(--text-secondary);
            font-weight: var(--font-weight-medium);
            cursor: pointer;
            transition: all var(--transition-normal);
            white-space: nowrap;
            border-radius: var(--border-radius);
            text-decoration: none;
            background: transparent;
            border: 1px solid transparent;
        }
        
        .filter-tab:hover {
            background: var(--gradient-primary);
            color: var(--white);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
            border-color: var(--primary-color);
        }
        
        .filter-tab.active {
            background: var(--gradient-primary);
            color: var(--white);
            box-shadow: var(--shadow-md);
            border-color: var(--primary-color);
        }
        
        .filter-tab .count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 24px;
            height: 24px;
            background: var(--gray-200);
            color: var(--text-secondary);
            border-radius: var(--border-radius-full);
            font-size: var(--text-xs);
            font-weight: var(--font-weight-bold);
            padding: 0 0.5rem;
        }
        
        .filter-tab.active .count,
        .filter-tab:hover .count {
            background: rgba(255, 255, 255, 0.3);
            color: var(--white);
        }
        

        /* Enhanced Table Styling */
        .scholarships-table-container {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th,
        table td {
            padding: 1rem 1.5rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-100);
            font-size: var(--text-sm);
            transition: all var(--transition-normal);
        }
        
        table th {
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            font-weight: var(--font-weight-semibold);
            color: var(--text-primary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-size: var(--text-xs);
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        table tbody tr {
            transition: all var(--transition-normal);
        }
        
        table tbody tr:hover {
            background: rgba(30, 58, 138, 0.05);
            transform: scale(1.001);
        }
        
        table td {
            font-size: var(--text-sm);
            color: var(--text-secondary);
        }
        

        /* Enhanced Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.375rem 0.75rem;
            border-radius: var(--border-radius-full);
            font-size: var(--text-xs);
            font-weight: var(--font-weight-semibold);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid transparent;
            transition: all var(--transition-normal);
        }
        
        .status-pending {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: #92400e;
            border-color: #f59e0b;
        }
        
        .status-approved {
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            color: #166534;
            border-color: #22c55e;
        }
        
        .status-rejected {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #b91c1c;
            border-color: #ef4444;
        }
        
        .status-disbursed {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #1e40af;
            border-color: #3b82f6;
            border-radius: var(--border-radius);
            font-weight: var(--font-weight-bold);
            padding: 0.5rem 1rem;
            box-shadow: var(--shadow-md);
        }
        
        .status-completed {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            border-color: #10b981;
        }
        
        .status-defaulted {
            background: linear-gradient(135deg, #fecaca 0%, #f87171 100%);
            color: #991b1b;
            border-color: #dc2626;
        }
        
        /* Enhanced Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--white);
            border-radius: var(--border-radius-lg);
            border: 1px solid var(--gray-200);
            box-shadow: var(--shadow-lg);
        }
        
        .empty-state-icon {
            font-size: 4rem;
            color: var(--text-light);
            margin-bottom: 1.5rem;
            opacity: 0.6;
        }
        
        .empty-state-text {
            font-size: var(--text-lg);
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            font-weight: var(--font-weight-medium);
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
                position: relative;
                top: auto;
                left: auto;
                height: auto;
                border-right: none;
                border-bottom: 1px solid #e2e8f0;
                padding: 10px 0;
                display: none;
            }
            
            .sidebar.show {
                display: block;
            }
            
            .user-profile {
                padding: 1rem;
                text-align: center;
            }
            
            .user-avatar {
                width: 40px;
                height: 40px;
                margin: 0 auto 0.5rem;
            }
            
            .user-name {
                font-size: 0.875rem;
            }
            
            .user-email {
                font-size: 0.7rem;
            }
            
            .sidebar-menu a {
                padding: 0.75rem 1rem;
                font-size: 0.8rem;
            }
            
            .sidebar-menu a i {
                margin-right: 0.5rem;
                font-size: 1rem;
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .mobile-menu-toggle {
                display: block;
                margin-bottom: 20px;
            }
            
            .filter-tab {
                padding: 10px 15px;
                font-size: 0.875rem;
            }
        }
        
        /* Tablet Styles */
        @media (min-width: 769px) and (max-width: 1024px) {
            .sidebar {
                width: 260px;
            }
            
            .main-content {
                margin-left: 260px;
                padding: 1.5rem;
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
                    <img src="<?php echo (!empty($user['profile_image']) && file_exists('../uploads/profiles/' . $user['profile_image'])) ? '../uploads/profiles/' . $user['profile_image'] : 'https://via.placeholder.com/50x50/1e3a8a/ffffff?text=' . substr($user['full_name'], 0, 1); ?>" alt="<?php echo htmlspecialchars($user['full_name']); ?>" onerror="this.src='https://via.placeholder.com/50x50/1e3a8a/ffffff?text=' + '<?php echo substr($user['full_name'], 0, 1); ?>';">
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo $user['full_name']; ?></div>
                    <div class="user-email"><?php echo $user['email']; ?></div>
                </div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="apply.php"><i class="fas fa-graduation-cap"></i> Apply for Scholarship</a></li>
                <li><a href="scholarships.php" class="active"><i class="fas fa-award"></i> My Scholarships</a></li>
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
                <h2 class="page-title">My Scholarships</h2>
                <a href="apply.php" class="btn btn-primary">Apply for Scholarship</a>
            </div>
            
            <?php displayMessage(); ?>
            
            <div class="filter-tabs">
                <a href="scholarships.php" class="filter-tab <?php echo empty($status_filter) ? 'active' : ''; ?>">
                    All Scholarships
                </a>
                <a href="scholarships.php?status=pending" class="filter-tab <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
                    Pending <span class="count"><?php echo $pending_count; ?></span>
                </a>
                <a href="scholarships.php?status=approved" class="filter-tab <?php echo $status_filter === 'approved' ? 'active' : ''; ?>">
                    Approved <span class="count"><?php echo $approved_count; ?></span>
                </a>
                <a href="scholarships.php?status=rejected" class="filter-tab <?php echo $status_filter === 'rejected' ? 'active' : ''; ?>">
                    Rejected <span class="count"><?php echo $rejected_count; ?></span>
                </a>
                <a href="scholarships.php?status=disbursed" class="filter-tab <?php echo $status_filter === 'disbursed' ? 'active' : ''; ?>">
                    Disbursed
                </a>
                <a href="scholarships.php?status=completed" class="filter-tab <?php echo $status_filter === 'completed' ? 'active' : ''; ?>">
                    Completed <span class="count"><?php echo $completed_count; ?></span>
                </a>
            </div>
            
            <div class="scholarships-table-container">
                <?php if (mysqli_num_rows($scholarships_result) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Scholarship ID</th>
                                    <th>Amount</th>
                                    <th>Purpose</th>
                                    <th>Application Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($scholarship = mysqli_fetch_assoc($scholarships_result)): ?>
                                    <tr>
                                        <td><?php echo !empty($scholarship['application_number']) ? $scholarship['application_number'] : '#SCH-'.$scholarship['id']; ?></td>
                                        <td><?php echo formatCurrency($scholarship['scholarship_amount']); ?></td>
                                        <td><?php echo $scholarship['purpose']; ?></td>
                                        <td><?php echo date('d M, Y', strtotime($scholarship['created_at'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower($scholarship['status']); ?>">
                                                <?php echo ucfirst($scholarship['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="view-scholarship.php?id=<?php echo $scholarship['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <div class="empty-state-text">
                            <?php if (!empty($status_filter)): ?>
                                No <?php echo $status_filter; ?> scholarships found.
                            <?php else: ?>
                                You haven't applied for any scholarships yet.
                            <?php endif; ?>
                        </div>
                        <a href="apply.php" class="btn btn-primary">Apply for Scholarship</a>
                    </div>
                <?php endif; ?>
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
        });
    </script>
</body>
</html>

