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

// Get scholarship statistics
// Total scholarships
$total_scholarships_sql = "SELECT COUNT(*) as count FROM scholarships WHERE user_id = $user_id";
$total_scholarships_result = mysqli_query($conn, $total_scholarships_sql);
$total_scholarships = mysqli_fetch_assoc($total_scholarships_result)['count'];

// Active scholarships (approved, disbursed)
$active_scholarships_sql = "SELECT COUNT(*) as count FROM scholarships WHERE user_id = $user_id AND status IN ('approved', 'disbursed')";
$active_scholarships_result = mysqli_query($conn, $active_scholarships_sql);
$active_scholarships = mysqli_fetch_assoc($active_scholarships_result)['count'];

// Total approved scholarship amount
$total_amount_sql = "SELECT SUM(scholarship_amount) as total FROM scholarships WHERE user_id = $user_id AND status IN ('approved', 'disbursed', 'completed')";
$total_amount_result = mysqli_query($conn, $total_amount_sql);
$total_amount = mysqli_fetch_assoc($total_amount_result)['total'] ?: 0;

// Recent scholarship applications
$recent_scholarships_sql = "SELECT * FROM scholarships WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5";
$recent_scholarships_result = mysqli_query($conn, $recent_scholarships_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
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
            
            /* Typography */
            --font-family-sans: 'Inter', 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;
            --font-family-serif: 'Georgia', 'Times New Roman', serif;
            --font-family-mono: 'Fira Code', 'Monaco', 'Consolas', monospace;
            
            /* Font Weights */
            --font-weight-light: 300;
            --font-weight-normal: 400;
            --font-weight-medium: 500;
            --font-weight-semibold: 600;
            --font-weight-bold: 700;
            --font-weight-extrabold: 800;
            
            /* Font Sizes */
            --text-xs: 0.75rem; /* 12px */
            --text-sm: 0.875rem; /* 14px */
            --text-base: 1rem; /* 16px */
            --text-lg: 1.125rem; /* 18px */
            --text-xl: 1.25rem; /* 20px */
            --text-2xl: 1.5rem; /* 24px */
            --text-3xl: 1.875rem; /* 30px */
            --text-4xl: 2.25rem; /* 36px */
            --text-5xl: 3rem; /* 48px */
            --text-6xl: 3.75rem; /* 60px */
        }

        /* Enhanced Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        *:focus {
            outline: 2px solid var(--primary-color);
            outline-offset: 2px;
        }

        html {
            scroll-behavior: smooth;
            font-size: 16px;
        }

        body {
            font-family: var(--font-family-sans);
            font-weight: var(--font-weight-normal);
            line-height: 1.6;
            color: var(--text-primary);
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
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

        /* Enhanced Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.875rem 2rem;
            background: var(--gradient-primary);
            color: var(--white);
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: var(--text-sm);
            font-weight: var(--font-weight-semibold);
            text-align: center;
            text-decoration: none;
            transition: all var(--transition-normal);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-xl);
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn:active {
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }

        .btn-primary {
            background: var(--gradient-primary);
            box-shadow: 0 4px 15px rgba(var(--primary-rgb), 0.3);
        }

        .btn-primary:hover {
            box-shadow: 0 8px 25px rgba(var(--primary-rgb), 0.4);
        }

        .btn-sm {
            padding: 0.625rem 1.5rem;
            font-size: var(--text-xs);
        }

        /* Enhanced Header with Glass Morphism */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--shadow-lg);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: all var(--transition-normal);
        }

        header.scrolled {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(25px) saturate(200%);
            -webkit-backdrop-filter: blur(25px) saturate(200%);
            box-shadow: var(--shadow-xl);
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            max-width: 1200px;
            margin: 0 auto;
            padding-left: 1.5rem;
            padding-right: 1.5rem;
            transition: padding var(--transition-normal);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            transition: transform var(--transition-normal);
        }

        .logo:hover {
            transform: translateY(-2px);
        }

        .logo i {
            font-size: 2.5rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            filter: drop-shadow(0 2px 4px rgba(30, 58, 138, 0.3));
        }

        .logo h1 {
            font-size: var(--text-2xl);
            font-weight: var(--font-weight-bold);
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.025em;
        }

        nav ul {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            list-style: none;
        }

        nav ul li a {
            color: var(--text-secondary);
            font-weight: var(--font-weight-medium);
            font-size: var(--text-sm);
            padding: 0.75rem 1.25rem;
            border-radius: var(--border-radius);
            text-decoration: none;
            position: relative;
            transition: all var(--transition-normal);
            border: 1px solid transparent;
        }

        nav ul li a::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-primary);
            border-radius: var(--border-radius);
            opacity: 0;
            transition: opacity var(--transition-normal);
            z-index: -1;
        }

        nav ul li a:hover,
        nav ul li a.active {
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        nav ul li a:hover::before,
        nav ul li a.active::before {
            opacity: 1;
        }

        .mobile-menu-btn {
            display: none;
            background: var(--gradient-primary);
            border: none;
            padding: 0.75rem;
            border-radius: var(--border-radius);
            color: var(--white);
            font-size: var(--text-lg);
            cursor: pointer;
            transition: all var(--transition-normal);
            box-shadow: var(--shadow-md);
        }

        .mobile-menu-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Enhanced Dashboard Layout */
        .dashboard-container {
            display: flex;
            min-height: calc(100vh - 90px);
            position: relative;
        }
        
        .sidebar {
            width: 280px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--shadow-lg);
            position: fixed;
            top: 90px;
            left: 0;
            height: calc(100vh - 90px);
            overflow-y: auto;
            z-index: 50;
            transition: all var(--transition-normal);
        }
        
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: var(--gray-300);
            border-radius: 3px;
        }
        
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: var(--gray-400);
        }
        
        .user-profile {
            padding: 1.25rem 1rem;
            border-bottom: 1px solid var(--gray-200);
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: var(--white);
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
            box-shadow: var(--shadow-lg);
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
            font-size: var(--text-base);
            font-weight: var(--font-weight-bold);
            margin-bottom: 0.125rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .user-email {
            font-size: var(--text-xs);
            opacity: 0.9;
            font-weight: var(--font-weight-medium);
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
            color: var(--text-secondary);
            font-weight: var(--font-weight-medium);
            font-size: var(--text-sm);
            text-decoration: none;
            transition: all var(--transition-normal);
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
            transition: opacity var(--transition-normal);
            z-index: -1;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            color: var(--white);
            border-left-color: var(--accent-color);
            transform: translateX(4px);
            box-shadow: var(--shadow-md);
        }
        
        .sidebar-menu a:hover::before,
        .sidebar-menu a.active::before {
            opacity: 1;
        }
        
        .sidebar-menu a i {
            margin-right: 0.75rem;
            font-size: var(--text-lg);
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 2rem;
            background: var(--bg-secondary);
            min-height: calc(100vh - 90px);
            overflow-x: hidden;
        }
        
        .mobile-menu-toggle {
            display: none;
            background: var(--gradient-primary);
            color: var(--white);
            border: none;
            padding: 0.75rem 1rem;
            border-radius: var(--border-radius);
            font-size: var(--text-sm);
            font-weight: var(--font-weight-medium);
            cursor: pointer;
            margin-bottom: 1.5rem;
            transition: all var(--transition-normal);
            box-shadow: var(--shadow-md);
        }
        
        .mobile-menu-toggle:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
        }
        
        .page-title {
            font-size: var(--text-3xl);
            font-weight: var(--font-weight-bold);
            color: var(--text-primary);
            letter-spacing: -0.025em;
        }
        }
        
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-color);
            cursor: pointer;
        }

        /* Enhanced Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 0 0.5rem;
        }
        
        .dashboard-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-xl);
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
            transition: all var(--transition-normal);
            cursor: pointer;
        }
        
        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }
        
        .dashboard-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-2xl);
            border-color: rgba(var(--primary-rgb), 0.3);
        }
        
        .dashboard-card-icon {
            font-size: 2.25rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            display: block;
            width: fit-content;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
        }
        
        .dashboard-card-value {
            font-size: 2rem;
            font-weight: var(--font-weight-bold);
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            line-height: 1.2;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
        }
        
        .dashboard-card-label {
            color: var(--text-secondary);
            font-size: var(--text-xs);
            font-weight: var(--font-weight-medium);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            opacity: 0.8;
        }

        /* Enhanced Table Styles */
        .table-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-xl);
            padding: 2rem;
            margin-bottom: 2rem;
            overflow: hidden;
            position: relative;
        }
        
        .table-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--gradient-primary);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--gray-100);
        }
        
        .table-title {
            font-size: var(--text-xl);
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: var(--font-weight-bold);
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
        }
        
        .table-responsive {
            overflow-x: auto;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            background: var(--white);
            overflow: hidden;
            border-radius: var(--border-radius);
        }
        
        table th, 
        table td {
            padding: 1rem 1.5rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-100);
            font-size: var(--text-sm);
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
        
        table tr {
            transition: all var(--transition-fast);
        }
        
        table tr:hover {
            background: linear-gradient(135deg, var(--blue-50) 0%, var(--indigo-50) 100%);
            transform: scale(1.01);
            box-shadow: var(--shadow-md);
        }
        
        table tbody tr:last-child td {
            border-bottom: none;
        }
        }
        
        /* Enhanced Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius-full);
            font-size: var(--text-xs);
            font-weight: var(--font-weight-semibold);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: all var(--transition-fast);
        }
        
        .status-badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }
        
        .status-badge:hover::before {
            left: 100%;
        }
        
        .status-pending {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: var(--white);
            box-shadow: 0 4px 15px rgba(251, 191, 36, 0.3);
        }
        
        .status-approved {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: var(--white);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }
        
        .status-rejected {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: var(--white);
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }
        
        .status-disbursed {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: var(--white);
            box-shadow: 0 2px 8px rgba(5, 150, 105, 0.3);
            border-radius: 20px !important;
            padding: 0.375rem 0.75rem;
        }




        
        .status-completed {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: var(--white);
            box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3);
        }

        /* Enhanced Footer */
        footer {
            background: linear-gradient(135deg, var(--gray-900) 0%, var(--gray-800) 100%);
            color: var(--white);
            padding: 1.5rem 0;
            margin-top: 3rem;
            margin-left: 280px;
            text-align: center;
            border-top: 1px solid var(--gray-700);
        }
        
        footer .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }
        
        /* Enhanced Responsive Design */
        @media (max-width: 1024px) {
            .dashboard-cards {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                gap: 1rem;
            }
        }
        
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
                position: relative;
                padding: 1rem 1rem;
            }
            
            .logo {
                justify-content: center;
            }
            
            .logo h1 {
                font-size: var(--text-xl);
            }
            
            .logo i {
                font-size: 2rem;
            }
            
            nav {
                display: none;
                width: 100%;
                position: absolute;
                top: 100%;
                left: 0;
                background: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(20px);
                -webkit-backdrop-filter: blur(20px);
                border-top: 1px solid var(--gray-200);
                box-shadow: var(--shadow-lg);
                border-radius: 0 0 var(--border-radius) var(--border-radius);
                z-index: 1000;
            }
            
            nav.show {
                display: block;
                animation: slideDown 0.3s ease-out;
            }
            
            nav ul {
                flex-direction: column;
                gap: 0;
                padding: 1rem 0;
            }
            
            nav ul li {
                width: 100%;
            }
            
            nav ul li a {
                display: block;
                width: 100%;
                text-align: center;
                padding: 1rem;
                margin: 0;
                border-radius: 0;
                border-bottom: 1px solid var(--gray-100);
            }
            
            nav ul li:last-child a {
                border-bottom: none;
            }
            
            .mobile-menu-btn {
                display: block;
                position: absolute;
                top: 50%;
                right: 1rem;
                transform: translateY(-50%);
                z-index: 1001;
            }
            
            .dashboard-container {
                flex-direction: column;
            }
            
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
                border-right: none;
                border-bottom: 1px solid var(--gray-200);
                display: none;
            }
            
            .sidebar.show {
                display: block;
                animation: slideDown 0.3s ease-out;
            }
            
            .mobile-menu-toggle {
                display: block;
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .page-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
                padding: 1rem;
            }
            
            .page-title {
                font-size: var(--text-2xl);
            }
            
            .dashboard-cards {
                grid-template-columns: 1fr;
            }
            
            .dashboard-card {
                padding: 1.5rem;
            }
            
            .table-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
                padding: 1rem;
            }
            
            .table-responsive {
                font-size: var(--text-xs);
            }
            
            table th,
            table td {
                padding: 0.75rem 0.5rem;
            }
            
            footer {
                margin-left: 0;
            }
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Enhanced Loading States and Animations */
        .btn.loading {
            position: relative;
            color: transparent;
            pointer-events: none;
        }
        
        .btn.loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: rgba(255, 255, 255, 0.8);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        /* Ripple Effect */
        .btn {
            position: relative;
            overflow: hidden;
        }
        
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.4);
            pointer-events: none;
            animation: rippleEffect 0.6s linear;
        }
        
        @keyframes rippleEffect {
            0% {
                transform: scale(0);
                opacity: 1;
            }
            100% {
                transform: scale(2);
                opacity: 0;
            }
        }
        
        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-100%);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(100%);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }
        
        /* Scroll Animations */
        .animate-on-scroll {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }
        
        .animate-on-scroll.visible {
            opacity: 1;
            transform: translateY(0);
        }
        
        /* Enhanced Focus States */
        .btn:focus,
        .sidebar-menu a:focus,
        nav ul li a:focus {
            outline: 2px solid var(--primary-color);
            outline-offset: 2px;
        }
        
        /* Smooth Page Transitions */
        .page-transition {
            animation: fadeIn 0.5s ease-in-out;
        }
        
        /* Enhanced Hover Effects */
        .dashboard-card:hover .dashboard-card-icon {
            animation: pulse 2s infinite;
        }
        
        .table-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-2xl);
        }
        
        /* Accessibility Improvements */
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
        
        /* Print Styles */
        @media print {
            .sidebar,
            header,
            footer,
            .mobile-menu-btn,
            .btn {
                display: none !important;
            }
            
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            
            .dashboard-card,
            .table-card {
                break-inside: avoid;
                box-shadow: none !important;
                border: 1px solid #ccc !important;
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
                <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="apply.php"><i class="fas fa-graduation-cap"></i> Apply for Scholarship</a></li>
                <li><a href="scholarships.php"><i class="fas fa-award"></i> My Scholarships</a></li>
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
                <h2 class="page-title">Dashboard</h2>
                <a href="apply.php" class="btn btn-primary">Apply for Scholarship</a>
            </div>
            
            <?php displayMessage(); ?>
            
            <div class="dashboard-cards">
                <div class="dashboard-card">
                    <i class="fas fa-graduation-cap dashboard-card-icon"></i>
                    <div class="dashboard-card-value"><?php echo $total_scholarships; ?></div>
                    <div class="dashboard-card-label">Total scholarship applications</div>
                </div>
                
                <div class="dashboard-card">
                    <i class="fas fa-award dashboard-card-icon"></i>
                    <div class="dashboard-card-value"><?php echo $active_scholarships; ?></div>
                    <div class="dashboard-card-label">Active scholarships</div>
                </div>
                
                <div class="dashboard-card">
                    <i class="fas fa-hand-holding-usd dashboard-card-icon"></i>
                    <div class="dashboard-card-value"><?php echo formatCurrency($total_amount); ?></div>
                    <div class="dashboard-card-label">Total scholarship amount awarded</div>
                </div>
            </div>
            
            <div class="table-card">
                <div class="table-header">
                    <h3 class="table-title">Recent Scholarship Applications</h3>
                    <a href="scholarships.php" class="btn btn-primary btn-sm">View All</a>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Application ID</th>
                                <th>Amount</th>
                                <th>Purpose</th>
                                <th>Application Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($recent_scholarships_result) > 0): ?>
                                <?php while ($scholarship = mysqli_fetch_assoc($recent_scholarships_result)): ?>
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
                                            <?php if ($scholarship['status'] === 'pending'): ?>
                                                <a href="edit-scholarship.php?id=<?php echo $scholarship['id']; ?>" class="btn btn-sm">Edit</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">No scholarship applications found. <a href="apply.php">Apply for a scholarship</a>.</td>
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

    <!-- Enhanced JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize dashboard
            initializeDashboard();
            
            // Mobile menu toggle for main navigation
            const mobileMenuBtn = document.getElementById('mobile-menu-btn');
            const mainNav = document.getElementById('main-nav');
            
            if (mobileMenuBtn && mainNav) {
                mobileMenuBtn.addEventListener('click', function() {
                    mainNav.classList.toggle('show');
                    this.setAttribute('aria-expanded', mainNav.classList.contains('show'));
                });
            }
            
            // Close mobile menu when clicking outside
            document.addEventListener('click', function(event) {
                if (mainNav) {
                    const isClickInsideNav = mainNav.contains(event.target);
                    const isClickOnMenuBtn = mobileMenuBtn && mobileMenuBtn.contains(event.target);
                    
                    if (!isClickInsideNav && !isClickOnMenuBtn && mainNav.classList.contains('show')) {
                        mainNav.classList.remove('show');
                        if (mobileMenuBtn) {
                            mobileMenuBtn.setAttribute('aria-expanded', 'false');
                        }
                    }
                }
            });
            
            // Dashboard sidebar toggle
            const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
            const sidebar = document.getElementById('sidebar');
            
            if (mobileMenuToggle && sidebar) {
                mobileMenuToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('show');
                    this.setAttribute('aria-expanded', sidebar.classList.contains('show'));
                });
            }
            
            // Animate dashboard cards on scroll
            animateOnScroll();
            
            // Add loading state to buttons
            enhanceButtons();
            
            // Auto-refresh dashboard data
            startAutoRefresh();
        });
        
        function initializeDashboard() {
            // Add loading animation
            const dashboardCards = document.querySelectorAll('.dashboard-card');
            dashboardCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 150);
            });
            
            // Animate table rows
            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach((row, index) => {
                row.style.opacity = '0';
                row.style.transform = 'translateX(-10px)';
                
                setTimeout(() => {
                    row.style.transition = 'all 0.4s ease';
                    row.style.opacity = '1';
                    row.style.transform = 'translateX(0)';
                }, 800 + (index * 100));
            });
        }
        
        function animateOnScroll() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            });
            
            const elements = document.querySelectorAll('.table-card, .dashboard-card');
            elements.forEach(el => {
                observer.observe(el);
            });
        }
        
        function enhanceButtons() {
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    // Add ripple effect
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;
                    
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.classList.add('ripple');
                    
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                    
                    // Add loading state for form submissions
                    if (this.type === 'submit' || this.href) {
                        this.classList.add('loading');
                        this.style.pointerEvents = 'none';
                        
                        // Remove loading state after navigation
                        setTimeout(() => {
                            this.classList.remove('loading');
                            this.style.pointerEvents = 'auto';
                        }, 2000);
                    }
                });
            });
        }
        
        function startAutoRefresh() {
            // Auto-refresh dashboard data every 5 minutes
            setInterval(() => {
                if (document.visibilityState === 'visible') {
                    updateDashboardData();
                }
            }, 300000); // 5 minutes
        }
        
        function updateDashboardData() {
            // Add subtle loading indicator
            const cards = document.querySelectorAll('.dashboard-card-value');
            cards.forEach(card => {
                card.style.opacity = '0.6';
            });
            
            // Simulate data refresh (replace with actual AJAX call if needed)
            setTimeout(() => {
                cards.forEach(card => {
                    card.style.opacity = '1';
                });
            }, 1000);
        }
        
        // Keyboard navigation enhancement
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                // Close any open mobile menus
                const mainNav = document.getElementById('main-nav');
                const sidebar = document.getElementById('sidebar');
                
                if (mainNav && mainNav.classList.contains('show')) {
                    mainNav.classList.remove('show');
                }
                if (sidebar && sidebar.classList.contains('show')) {
                    sidebar.classList.remove('show');
                }
            }
        });
        
        // Add scroll-to-top functionality
        const scrollToTop = () => {
            if (window.pageYOffset > 100) {
                if (!document.querySelector('.scroll-to-top')) {
                    const scrollBtn = document.createElement('button');
                    scrollBtn.className = 'scroll-to-top btn btn-primary';
                    scrollBtn.innerHTML = '<i class="fas fa-arrow-up"></i>';
                    scrollBtn.style.cssText = `
                        position: fixed;
                        bottom: 2rem;
                        right: 2rem;
                        z-index: 1000;
                        border-radius: 50%;
                        width: 50px;
                        height: 50px;
                        padding: 0;
                        opacity: 0.8;
                        transition: all 0.3s ease;
                    `;
                    
                    scrollBtn.addEventListener('click', () => {
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    });
                    
                    document.body.appendChild(scrollBtn);
                }
            } else {
                const scrollBtn = document.querySelector('.scroll-to-top');
                if (scrollBtn) {
                    scrollBtn.remove();
                }
            }
        };
        
        window.addEventListener('scroll', scrollToTop);
    </script>
</body>
</html>

