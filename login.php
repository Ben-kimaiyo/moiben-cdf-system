<?php
include 'includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        redirectTo('admin/dashboard.php');
    } else {
        redirectTo('user/dashboard.php');
    }
}

$errors = [];

// Process login form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    
    // Validate input
    if (empty($email)) {
        $errors[] = "Email is required";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    }
    
    // If no errors, attempt login
    if (empty($errors)) {
        // Check if user exists
        $sql = "SELECT * FROM users WHERE email = '$email' AND status = 'active'";
        $result = mysqli_query($conn, $sql);
        
        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_type'] = $user['user_type'];
                
                // Redirect based on user type
                if ($user['user_type'] == 'admin') {
                    redirectTo('admin/dashboard.php');
                } else {
                    redirectTo('user/dashboard.php');
                }
            } else {
                $errors[] = "Invalid email or password";
            }
        } else {
            $errors[] = "Invalid email or password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ===== ENHANCED LOGIN PAGE STYLES - DASHBOARD MATCHING ===== */
        :root {
            /* Enhanced Color System - Dashboard Matching */
            --primary-color: #1e3a8a; /* Deep royal blue */
            --secondary-color: #0ea5e9; /* Sky blue */
            --accent-color: #f59e0b; /* Golden yellow */
            --success-color: #10b981; /* Emerald */
            --warning-color: #f59e0b; /* Amber */
            --danger-color: #ef4444; /* Red */
            --info-color: #06b6d4; /* Cyan */
            
            /* Neutral Palette */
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
            
            /* Typography System */
            --font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --text-xs: 0.75rem;
            --text-sm: 0.875rem;
            --text-base: 1rem;
            --text-lg: 1.125rem;
            --text-xl: 1.25rem;
            --text-2xl: 1.5rem;
            --text-3xl: 1.875rem;
            --text-4xl: 2.25rem;
            
            /* Font Weights */
            --font-weight-normal: 400;
            --font-weight-medium: 500;
            --font-weight-semibold: 600;
            --font-weight-bold: 700;
            
            /* Text Colors */
            --text-primary: var(--gray-900);
            --text-secondary: var(--gray-700);
            --text-muted: var(--gray-500);
            
            /* Spacing System */
            --space-1: 0.25rem;
            --space-2: 0.5rem;
            --space-3: 0.75rem;
            --space-4: 1rem;
            --space-5: 1.25rem;
            --space-6: 1.5rem;
            --space-8: 2rem;
            --space-10: 2.5rem;
            --space-12: 3rem;
            --space-16: 4rem;
            
            /* Border Radius */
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
            
            /* Transitions */
            --transition-normal: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --transition-fast: all 0.15s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ===== GLOBAL RESET & BASE STYLES ===== */
        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            font-size: 16px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body {
            font-family: var(--font-family);
            font-size: var(--text-base);
            line-height: 1.6;
            color: var(--text-primary);
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 50%, var(--accent-color) 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* Enhanced Background Pattern */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.05) 0%, transparent 50%);
            pointer-events: none;
            z-index: 1;
        }

        /* ===== ENHANCED HEADER STYLES ===== */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: var(--shadow-lg);
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--space-4) var(--space-6);
            max-width: 1200px;
            margin: 0 auto;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: var(--space-3);
        }

        .logo i {
            font-size: var(--text-3xl);
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
        }

        .logo h1 {
            font-size: var(--text-xl);
            font-weight: var(--font-weight-bold);
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.025em;
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: var(--space-6);
            align-items: center;
        }

        nav ul li a {
            text-decoration: none;
            color: var(--text-secondary);
            font-weight: var(--font-weight-medium);
            font-size: var(--text-sm);
            padding: var(--space-2) var(--space-4);
            border-radius: var(--border-radius);
            transition: var(--transition-normal);
            position: relative;
        }

        nav ul li a::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            opacity: 0;
            border-radius: var(--border-radius);
            transition: opacity var(--transition-normal);
            z-index: -1;
        }

        nav ul li a:hover,
        nav ul li a.active {
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        nav ul li a:hover::before,
        nav ul li a.active::before {
            opacity: 1;
        }

        .mobile-menu-btn {
            display: none;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 2px solid var(--primary-color);
            border-radius: var(--border-radius);
            padding: var(--space-3);
            font-size: var(--text-lg);
            color: var(--primary-color);
            cursor: pointer;
            transition: var(--transition-normal);
        }

        .mobile-menu-btn:hover {
            background: var(--primary-color);
            color: var(--white);
            transform: scale(1.05);
        }

        /* ===== ENHANCED LOGIN SECTION ===== */
        .login-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--space-16) var(--space-6);
            position: relative;
            z-index: 2;
        }

        .login-container {
            width: 100%;
            max-width: 400px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--border-radius-xl);
            box-shadow: var(--shadow-2xl);
            overflow: hidden;
            position: relative;
            animation: slideInUp 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(40px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 25% 25%, rgba(30, 58, 138, 0.02) 0%, transparent 50%),
                radial-gradient(circle at 75% 75%, rgba(14, 165, 233, 0.02) 0%, transparent 50%);
            pointer-events: none;
        }

        .login-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: var(--white);
            text-align: center;
            padding: var(--space-5) var(--space-4);
            position: relative;
            overflow: hidden;
        }

        .login-header::before {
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

        .login-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--accent-color);
        }

        .login-title {
            font-size: var(--text-xl);
            font-weight: var(--font-weight-bold);
            margin-bottom: var(--space-1);
            letter-spacing: -0.025em;
            position: relative;
            z-index: 1;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .login-subtitle {
            font-size: var(--text-sm);
            opacity: 0.9;
            font-weight: var(--font-weight-medium);
            position: relative;
            z-index: 1;
        }

        .login-body {
            padding: var(--space-5) var(--space-4);
            position: relative;
            z-index: 1;
        }

        /* ===== ENHANCED FORM STYLES ===== */
        .form-group {
            margin-bottom: var(--space-4);
        }

        .form-group label {
            display: flex;
            align-items: center;
            gap: var(--space-2);
            font-weight: var(--font-weight-semibold);
            color: var(--text-primary);
            margin-bottom: var(--space-2);
            font-size: var(--text-sm);
        }

        .form-group label i {
            color: var(--primary-color);
            font-size: var(--text-base);
        }

        .form-control {
            width: 100%;
            padding: var(--space-3) var(--space-4);
            border: 2px solid var(--gray-200);
            border-radius: var(--border-radius);
            font-size: var(--text-base);
            transition: var(--transition-normal);
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            color: var(--text-primary);
            font-family: var(--font-family);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(30, 58, 138, 0.1);
            background: rgba(255, 255, 255, 1);
            transform: translateY(-1px);
        }

        .form-control:hover {
            border-color: var(--gray-300);
        }

        .form-control::placeholder {
            color: var(--gray-400);
        }

        .password-toggle-wrapper {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: var(--space-4);
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray-400);
            cursor: pointer;
            padding: var(--space-2);
            border-radius: var(--border-radius-sm);
            transition: var(--transition-normal);
            font-size: var(--text-base);
        }

        .password-toggle:hover {
            color: var(--primary-color);
            background: rgba(30, 58, 138, 0.1);
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: var(--space-3);
            margin-bottom: var(--space-4);
            padding: var(--space-2) var(--space-3);
            background: rgba(248, 250, 252, 0.8);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            border: 1px solid var(--gray-200);
        }

        .remember-me input[type="checkbox"] {
            width: var(--space-5);
            height: var(--space-5);
            accent-color: var(--primary-color);
            cursor: pointer;
        }

        .remember-me label {
            font-size: var(--text-sm);
            color: var(--text-secondary);
            cursor: pointer;
            margin: 0;
            font-weight: var(--font-weight-medium);
        }

        /* ===== ENHANCED BUTTON STYLES ===== */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-3);
            padding: var(--space-5) var(--space-6);
            border: none;
            border-radius: var(--border-radius);
            font-size: var(--text-base);
            font-weight: var(--font-weight-semibold);
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition-normal);
            position: relative;
            overflow: hidden;
            font-family: var(--font-family);
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left var(--transition-normal);
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: var(--white);
            box-shadow: var(--shadow-lg);
            width: 100%;
            padding: var(--space-3) var(--space-4);
            font-size: var(--text-base);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        /* ===== ENHANCED ALERT STYLES ===== */
        .alert {
            padding: var(--space-4) var(--space-5);
            border-radius: var(--border-radius);
            margin-bottom: var(--space-6);
            border: 1px solid transparent;
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }

        .alert::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            opacity: 0.1;
            pointer-events: none;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            color: #991b1b;
            border-color: rgba(239, 68, 68, 0.2);
        }

        .alert-danger::before {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            color: #166534;
            border-color: rgba(34, 197, 94, 0.2);
        }

        .alert-success::before {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
        }

        .alert ul {
            list-style: none;
            margin: 0;
        }

        .alert li {
            position: relative;
            padding-left: var(--space-5);
            font-weight: var(--font-weight-medium);
        }

        .alert li::before {
            content: '•';
            position: absolute;
            left: 0;
            color: currentColor;
            font-weight: var(--font-weight-bold);
        }

        /* ===== FORM FOOTER STYLES ===== */
        .form-footer {
            text-align: center;
            padding-top: var(--space-4);
            border-top: 1px solid var(--gray-200);
            margin-top: var(--space-4);
        }

        .form-footer p {
            color: var(--text-secondary);
            font-size: var(--text-sm);
            margin-bottom: var(--space-2);
            font-weight: var(--font-weight-medium);
        }

        .form-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: var(--font-weight-semibold);
            transition: var(--transition-normal);
            position: relative;
        }

        .form-footer a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            transition: width var(--transition-normal);
        }

        .form-footer a:hover {
            color: var(--secondary-color);
        }

        .form-footer a:hover::after {
            width: 100%;
        }

        /* ===== ENHANCED FOOTER ===== */
        footer {
            background: linear-gradient(135deg, var(--gray-900) 0%, var(--gray-800) 100%);
            color: var(--gray-300);
            padding: var(--space-6) 0;
            text-align: center;
            border-top: 1px solid var(--gray-700);
            position: relative;
            z-index: 2;
        }

        footer .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--space-6);
        }

        /* ===== LOADING STATE ===== */
        .btn.loading {
            pointer-events: none;
            opacity: 0.8;
        }

        .btn.loading::after {
            content: '';
            width: 18px;
            height: 18px;
            border: 2px solid transparent;
            border-top: 2px solid currentColor;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-left: var(--space-2);
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 1024px) {
            .login-container {
                max-width: 420px;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                padding: var(--space-3) var(--space-4);
            }

            .mobile-menu-btn {
                display: block;
            }

            nav {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: rgba(255, 255, 255, 0.95);
                backdrop-filter: blur(20px);
                border-top: 1px solid var(--gray-200);
                padding: var(--space-4);
            }

            nav.show {
                display: block;
                animation: slideDown 0.3s ease-out;
            }

            @keyframes slideDown {
                from {
                    opacity: 0;
                    transform: translateY(-10px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            nav ul {
                flex-direction: column;
                gap: var(--space-2);
            }

            nav ul li a {
                display: block;
                padding: var(--space-3) var(--space-4);
                text-align: center;
            }

            .login-section {
                padding: var(--space-8) var(--space-4);
            }

            .login-container {
                margin: 0 var(--space-2);
            }

            .login-header {
                padding: var(--space-6) var(--space-4);
            }

            .login-body {
                padding: var(--space-6) var(--space-4);
            }

            .login-title {
                font-size: var(--text-xl);
            }
        }

        @media (max-width: 480px) {
            .header-container {
                padding: var(--space-3);
            }

            .logo h1 {
                font-size: var(--text-lg);
            }

            .login-container {
                margin: 0 var(--space-1);
            }

            .form-group {
                margin-bottom: var(--space-4);
            }

            .btn-primary {
                padding: var(--space-4) var(--space-5);
            }
        }

        /* ===== ACCESSIBILITY ENHANCEMENTS ===== */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
    </style>
</head>
<body>
    <!-- Enhanced Header -->
    <header>
        <div class="header-container">
            <div class="logo">
                <i class="fas fa-graduation-cap"></i>
                <h1><?php echo SITE_NAME; ?></h1>
            </div>
            <button class="mobile-menu-btn" id="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
            <nav id="main-nav">
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="login.php" class="active">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Login Section -->
    <section class="login-section">
        <div class="login-container">
            <div class="login-header">
                <h2 class="login-title">Welcome Back</h2>
                <p class="login-subtitle">Sign in to access your scholarship account</p>
            </div>
            
            <div class="login-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php displayMessage(); ?>
                
                <form method="post" action="login.php" id="loginForm">
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope" aria-hidden="true"></i>
                            Email Address
                        </label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="form-control" 
                               placeholder="Enter your email address"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                               required 
                               autocomplete="email"
                               aria-describedby="email-help">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock" aria-hidden="true"></i>
                            Password
                        </label>
                        <div class="password-toggle-wrapper">
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   class="form-control" 
                                   placeholder="Enter your password"
                                   required 
                                   autocomplete="current-password"
                                   aria-describedby="password-help">
                            <button type="button" 
                                    class="password-toggle" 
                                    onclick="togglePassword('password')"
                                    aria-label="Toggle password visibility">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Remember me for 30 days</label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" id="loginBtn">
                        <i class="fas fa-sign-in-alt" aria-hidden="true"></i>
                        Sign In
                    </button>
                    
                    <div class="form-footer">
                        <p>Don't have an account? <a href="register.php">Create one here</a></p>
                        <p><a href="forgot_password.php">Forgot your password?</a></p>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All Rights Reserved.</p>
        </div>
    </footer>

    <!-- Enhanced JavaScript -->
    <script>
        // Enhanced Login Form Functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Form elements
            const loginForm = document.getElementById('loginForm');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            const loginBtn = document.getElementById('loginBtn');
            const mobileMenuBtn = document.getElementById('mobile-menu-btn');
            const mainNav = document.getElementById('main-nav');

            // Enhanced password toggle functionality
            window.togglePassword = function(inputId) {
                const input = document.getElementById(inputId);
                const button = input.nextElementSibling;
                const icon = button.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                    button.setAttribute('aria-label', 'Hide password');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                    button.setAttribute('aria-label', 'Show password');
                }
            };

            // Enhanced form validation
            function validateForm() {
                let isValid = true;
                const email = emailInput.value.trim();
                const password = passwordInput.value;

                // Reset previous error states
                emailInput.classList.remove('error');
                passwordInput.classList.remove('error');

                // Email validation
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!email || !emailRegex.test(email)) {
                    emailInput.classList.add('error');
                    showFieldError(emailInput, 'Please enter a valid email address');
                    isValid = false;
                }

                // Password validation
                if (!password || password.length < 6) {
                    passwordInput.classList.add('error');
                    showFieldError(passwordInput, 'Password must be at least 6 characters');
                    isValid = false;
                }

                return isValid;
            }

            function showFieldError(field, message) {
                // Remove existing error message
                const existingError = field.parentNode.querySelector('.field-error');
                if (existingError) {
                    existingError.remove();
                }

                // Add new error message
                const errorDiv = document.createElement('div');
                errorDiv.className = 'field-error';
                errorDiv.style.cssText = `
                    color: #ef4444;
                    font-size: 0.875rem;
                    margin-top: 0.25rem;
                    display: flex;
                    align-items: center;
                    gap: 0.25rem;
                `;
                errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
                field.parentNode.appendChild(errorDiv);
            }

            // Enhanced form submission
            if (loginForm) {
                loginForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    if (!validateForm()) {
                        return false;
                    }

                    // Show loading state
                    loginBtn.classList.add('loading');
                    loginBtn.disabled = true;
                    
                    // Simulate form submission delay (remove in production)
                    setTimeout(() => {
                        this.submit();
                    }, 500);
                });
            }

            // Real-time validation
            emailInput.addEventListener('blur', function() {
                if (this.value.trim()) {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(this.value.trim())) {
                        this.classList.add('error');
                        showFieldError(this, 'Please enter a valid email address');
                    } else {
                        this.classList.remove('error');
                        const errorMsg = this.parentNode.querySelector('.field-error');
                        if (errorMsg) errorMsg.remove();
                    }
                }
            });

            passwordInput.addEventListener('input', function() {
                if (this.value.length > 0 && this.value.length < 6) {
                    this.classList.add('error');
                    showFieldError(this, 'Password must be at least 6 characters');
                } else if (this.value.length >= 6) {
                    this.classList.remove('error');
                    const errorMsg = this.parentNode.querySelector('.field-error');
                    if (errorMsg) errorMsg.remove();
                }
            });

            // Enhanced mobile menu toggle
            if (mobileMenuBtn && mainNav) {
                mobileMenuBtn.addEventListener('click', function() {
                    const isExpanded = mainNav.classList.contains('show');
                    mainNav.classList.toggle('show');
                    
                    // Update ARIA attributes
                    this.setAttribute('aria-expanded', !isExpanded);
                    mainNav.setAttribute('aria-hidden', isExpanded);
                });

                // Close mobile menu when clicking outside
                document.addEventListener('click', function(event) {
                    const isClickInsideNav = mainNav.contains(event.target);
                    const isClickOnMenuBtn = mobileMenuBtn.contains(event.target);
                    
                    if (!isClickInsideNav && !isClickOnMenuBtn && mainNav.classList.contains('show')) {
                        mainNav.classList.remove('show');
                        mobileMenuBtn.setAttribute('aria-expanded', 'false');
                        mainNav.setAttribute('aria-hidden', 'true');
                    }
                });

                // Close mobile menu on escape key
                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape' && mainNav.classList.contains('show')) {
                        mainNav.classList.remove('show');
                        mobileMenuBtn.setAttribute('aria-expanded', 'false');
                        mainNav.setAttribute('aria-hidden', 'true');
                        mobileMenuBtn.focus();
                    }
                });
            }

            // Auto-focus email field on desktop
            if (window.innerWidth >= 768 && emailInput) {
                setTimeout(() => {
                    emailInput.focus();
                }, 100);
            }

            // Add keyboard navigation for remember checkbox
            const rememberCheckbox = document.getElementById('remember');
            if (rememberCheckbox) {
                rememberCheckbox.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        this.checked = !this.checked;
                    }
                });
            }

            // Add error field styling
            const style = document.createElement('style');
            style.textContent = `
                .form-control.error {
                    border-color: #ef4444 !important;
                    box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
                }
                
                .field-error {
                    animation: slideInDown 0.3s ease-out;
                }
                
                @keyframes slideInDown {
                    from {
                        opacity: 0;
                        transform: translateY(-10px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            `;
            document.head.appendChild(style);

            // Add loading animation CSS
            const loadingStyle = document.createElement('style');
            loadingStyle.textContent = `
                .btn.loading {
                    pointer-events: none;
                    opacity: 0.8;
                }
                
                .btn.loading::after {
                    content: '';
                    width: 16px;
                    height: 16px;
                    border: 2px solid transparent;
                    border-top: 2px solid currentColor;
                    border-radius: 50%;
                    animation: spin 1s linear infinite;
                    margin-left: 0.5rem;
                }
                
                @keyframes spin {
                    to { transform: rotate(360deg); }
                }
            `;
            document.head.appendChild(loadingStyle);

            // Add smooth scroll behavior
            document.documentElement.style.scrollBehavior = 'smooth';

            // Show success message animation if present
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.animation = 'slideInDown 0.5s ease-out';
            });
        });

        // Add ARIA attributes for better accessibility
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuBtn = document.getElementById('mobile-menu-btn');
            const mainNav = document.getElementById('main-nav');
            
            if (mobileMenuBtn && mainNav) {
                mobileMenuBtn.setAttribute('aria-expanded', 'false');
                mobileMenuBtn.setAttribute('aria-controls', 'main-nav');
                mainNav.setAttribute('aria-hidden', 'true');
            }
        });
    </script>
</body>
</html>