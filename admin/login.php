<?php
include '../includes/config.php';

// Redirect if already logged in
if (isLoggedIn() && isAdmin()) {
    redirectTo('dashboard.php');
} elseif (isLoggedIn() && $_SESSION['user_type'] == 'committee') {
    // If logged in as committee, redirect to committee dashboard
    redirectTo('committee/dashboard.php');
} elseif (isLoggedIn() && !isAdmin()) {
    // If logged in as regular user, redirect to user dashboard
    redirectTo('../user/dashboard.php');
}

$errors = [];
$login_type = isset($_GET['type']) ? $_GET['type'] : 'admin';

// Process login form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $login_as = sanitizeInput($_POST['login_as']);
    
    // Validate input
    if (empty($email)) {
        $errors[] = "Email is required";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    }
    
    // If no errors, attempt login
    if (empty($errors)) {
        // Check appropriate table based on login type
        if ($login_as == 'committee') {
            // Check committee_users table
            $sql = "SELECT * FROM committee_users WHERE email = '$email' AND status = 'active'";
            $user_type = 'committee';
        } else {
            // Check admin_users table
            $sql = "SELECT * FROM admin_users WHERE email = '$email' AND status = 'active'";
            $user_type = 'admin';
        }
        
        $result = mysqli_query($conn, $sql);
        
        if (!$result) {
            // SQL error occurred
            $errors[] = "Database error: " . mysqli_error($conn);
        } elseif (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_type'] = $user_type;
                $_SESSION['role'] = $user_type; // Add this line to fix the authentication
                
                // Redirect based on user type
                if ($user_type == 'admin') {
                    redirectTo('dashboard.php');
                } else {
                    redirectTo('committee/dashboard.php');
                }
            } else {
                $errors[] = "Invalid email or password";
            }
        } else {
            $errors[] = "Invalid email or password or you don't have the required privileges";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        /* ===== MODERN ADMIN COLOR PALETTE ===== */
        :root {
            /* Admin-specific color scheme - Dark professional theme */
            --admin-primary: #1a1d29;      /* Deep charcoal */
            --admin-secondary: #2d3748;    /* Dark slate */
            --admin-accent: #00d4aa;       /* Teal accent */
            --admin-highlight: #667eea;    /* Purple-blue */
            --admin-warning: #ff9500;      /* Orange */
            --admin-danger: #ff6b6b;       /* Red */
            --admin-success: #51cf66;      /* Green */
            
            /* Neutral colors */
            --admin-white: #ffffff;
            --admin-light: #f8fafc;
            --admin-gray-100: #f1f5f9;
            --admin-gray-200: #e2e8f0;
            --admin-gray-300: #cbd5e1;
            --admin-gray-400: #94a3b8;
            --admin-gray-500: #64748b;
            --admin-gray-600: #475569;
            --admin-gray-700: #334155;
            --admin-gray-800: #1e293b;
            --admin-gray-900: #0f172a;
            
            /* Modern spacing */
            --admin-space-xs: 0.25rem;
            --admin-space-sm: 0.5rem;
            --admin-space-md: 1rem;
            --admin-space-lg: 1.5rem;
            --admin-space-xl: 2rem;
            --admin-space-2xl: 3rem;
            
            /* Modern radius */
            --admin-radius-sm: 0.375rem;
            --admin-radius-md: 0.5rem;
            --admin-radius-lg: 0.75rem;
            --admin-radius-xl: 1rem;
            
            /* Shadows */
            --admin-shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --admin-shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --admin-shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --admin-shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            
            /* Transitions */
            --admin-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ===== RESET & BASE STYLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: var(--admin-gray-800);
            background: linear-gradient(135deg, var(--admin-primary) 0%, var(--admin-secondary) 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* ===== MODERN HEADER STYLES ===== */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--admin-gray-200);
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--admin-shadow-sm);
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--admin-space-lg) 0;
            max-width: 1200px;
            margin: 0 auto;
            padding-left: var(--admin-space-lg);
            padding-right: var(--admin-space-lg);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: var(--admin-space-md);
        }

        .logo i {
            font-size: 2rem;
            color: var(--admin-accent);
            background: linear-gradient(45deg, var(--admin-accent), var(--admin-highlight));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logo h1 {
            font-size: 1.75rem;
            font-weight: 800;
            background: linear-gradient(45deg, var(--admin-primary), var(--admin-secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.025em;
        }

        nav ul {
            display: flex;
            gap: var(--admin-space-md);
            list-style: none;
        }

        nav ul li a {
            color: var(--admin-gray-600);
            font-weight: 500;
            font-size: 0.875rem;
            padding: var(--admin-space-sm) var(--admin-space-md);
            border-radius: var(--admin-radius-md);
            transition: var(--admin-transition);
            text-decoration: none;
        }

        nav ul li a:hover {
            background-color: var(--admin-gray-100);
            color: var(--admin-gray-800);
            transform: translateY(-1px);
        }

        /* ===== MODERN LOGIN SECTION ===== */
        .login-section {
            padding: var(--admin-space-2xl) 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 120px);
            position: relative;
        }

        /* Animated background elements */
        .login-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(0, 212, 170, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(102, 126, 234, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(255, 149, 0, 0.05) 0%, transparent 50%);
            animation: backgroundFloat 20s ease-in-out infinite;
        }

        @keyframes backgroundFloat {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-20px) rotate(1deg); }
            66% { transform: translateY(10px) rotate(-1deg); }
        }

        .login-container {
            max-width: 480px;
            width: 100%;
            margin: 0 var(--admin-space-lg);
            position: relative;
            z-index: 10;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--admin-radius-xl);
            padding: var(--admin-space-2xl);
            box-shadow: var(--admin-shadow-xl);
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--admin-accent), var(--admin-highlight), var(--admin-accent));
            background-size: 200% 100%;
            animation: gradientShift 3s ease-in-out infinite;
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        /* ===== LOGIN TYPE TABS ===== */
        .login-types {
            display: flex;
            margin-bottom: var(--admin-space-xl);
            background-color: var(--admin-gray-100);
            border-radius: var(--admin-radius-lg);
            padding: var(--admin-space-xs);
            position: relative;
        }

        .login-type {
            flex: 1;
            padding: var(--admin-space-md);
            text-align: center;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: var(--admin-transition);
            border-radius: var(--admin-radius-md);
            position: relative;
            z-index: 2;
            color: var(--admin-gray-600);
        }

        .login-type.active {
            background: linear-gradient(135deg, var(--admin-accent), var(--admin-highlight));
            color: white;
            box-shadow: var(--admin-shadow-md);
            transform: translateY(-1px);
        }

        .login-type:not(.active):hover {
            color: var(--admin-gray-800);
            background-color: rgba(255, 255, 255, 0.5);
        }

        /* ===== FORM STYLES ===== */
        .login-title {
            font-size: 2.25rem;
            font-weight: 800;
            text-align: center;
            margin-bottom: var(--admin-space-lg);
            background: linear-gradient(135deg, var(--admin-primary), var(--admin-secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.025em;
        }

        .login-subtitle {
            text-align: center;
            color: var(--admin-gray-500);
            font-size: 0.875rem;
            margin-bottom: var(--admin-space-xl);
            font-weight: 500;
        }

        .form-group {
            margin-bottom: var(--admin-space-lg);
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: var(--admin-space-sm);
            font-weight: 600;
            color: var(--admin-gray-700);
            font-size: 0.875rem;
            letter-spacing: 0.025em;
        }

        .form-control {
            width: 100%;
            padding: var(--admin-space-md) var(--admin-space-lg);
            border: 2px solid var(--admin-gray-200);
            border-radius: var(--admin-radius-lg);
            font-size: 1rem;
            transition: var(--admin-transition);
            background-color: var(--admin-white);
            font-weight: 500;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--admin-accent);
            box-shadow: 0 0 0 4px rgba(0, 212, 170, 0.1);
            transform: translateY(-1px);
        }

        .login-container.committee .form-control:focus {
            border-color: var(--admin-highlight);
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .password-toggle-wrapper {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: var(--admin-space-lg);
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--admin-gray-400);
            cursor: pointer;
            font-size: 1.125rem;
            transition: var(--admin-transition);
            padding: var(--admin-space-sm);
            border-radius: var(--admin-radius-sm);
        }

        .password-toggle:hover {
            color: var(--admin-gray-600);
            background-color: var(--admin-gray-100);
        }

        .remember-me {
            display: flex;
            align-items: center;
            margin-bottom: var(--admin-space-xl);
            gap: var(--admin-space-md);
        }

        .remember-me input[type="checkbox"] {
            width: 1.125rem;
            height: 1.125rem;
            accent-color: var(--admin-accent);
            cursor: pointer;
        }

        .remember-me label {
            font-size: 0.875rem;
            color: var(--admin-gray-600);
            cursor: pointer;
            margin: 0;
        }

        /* ===== BUTTON STYLES ===== */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: var(--admin-space-sm);
            padding: var(--admin-space-md) var(--admin-space-xl);
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: var(--admin-radius-lg);
            cursor: pointer;
            transition: var(--admin-transition);
            text-decoration: none;
            position: relative;
            overflow: hidden;
        }

        .btn-admin {
            background: linear-gradient(135deg, var(--admin-accent), var(--admin-highlight));
            color: white;
            box-shadow: var(--admin-shadow-md);
        }

        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: var(--admin-shadow-lg);
        }

        .btn-admin:active {
            transform: translateY(0);
        }

        .btn-committee {
            background: linear-gradient(135deg, var(--admin-highlight), var(--admin-accent));
            color: white;
            box-shadow: var(--admin-shadow-md);
        }

        .btn-committee:hover {
            transform: translateY(-2px);
            box-shadow: var(--admin-shadow-lg);
        }

        .btn-full {
            width: 100%;
            padding: var(--admin-space-lg) var(--admin-space-xl);
            font-size: 1.125rem;
        }

        /* ===== ALERT STYLES ===== */
        .alert {
            padding: var(--admin-space-lg);
            border-radius: var(--admin-radius-lg);
            margin-bottom: var(--admin-space-lg);
            border-left: 4px solid;
            font-weight: 500;
        }

        .alert-danger {
            background-color: rgba(255, 107, 107, 0.1);
            color: var(--admin-danger);
            border-left-color: var(--admin-danger);
        }

        .alert-success {
            background-color: rgba(81, 207, 102, 0.1);
            color: var(--admin-success);
            border-left-color: var(--admin-success);
        }

        /* ===== FORM FOOTER ===== */
        .form-footer {
            text-align: center;
            margin-top: var(--admin-space-xl);
            padding-top: var(--admin-space-lg);
            border-top: 1px solid var(--admin-gray-200);
        }

        .form-footer a {
            color: var(--admin-accent);
            font-weight: 600;
            text-decoration: none;
            transition: var(--admin-transition);
        }

        .form-footer a:hover {
            color: var(--admin-highlight);
            text-decoration: underline;
        }

        /* ===== BADGES ===== */
        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: var(--admin-space-xs);
            background: linear-gradient(135deg, var(--admin-accent), var(--admin-highlight));
            color: white;
            padding: var(--admin-space-xs) var(--admin-space-md);
            border-radius: var(--admin-radius-xl);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .committee-badge {
            display: inline-flex;
            align-items: center;
            gap: var(--admin-space-xs);
            background: linear-gradient(135deg, var(--admin-highlight), var(--admin-accent));
            color: white;
            padding: var(--admin-space-xs) var(--admin-space-md);
            border-radius: var(--admin-radius-xl);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* ===== FOOTER ===== */
        footer {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: var(--admin-space-xl) 0;
            margin-top: auto;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        footer .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--admin-space-lg);
            text-align: center;
        }

        footer p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.875rem;
            font-weight: 500;
        }

        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 768px) {
            .header-container {
                padding: var(--admin-space-md) var(--admin-space-lg);
            }
            
            .logo h1 {
                font-size: 1.5rem;
            }
            
            nav ul {
                display: none;
            }
            
            .login-card {
                padding: var(--admin-space-xl);
                margin: var(--admin-space-md);
            }
            
            .login-title {
                font-size: 1.875rem;
            }
            
            .login-types {
                flex-direction: column;
                gap: var(--admin-space-xs);
            }
        }

        @media (max-width: 480px) {
            .login-card {
                padding: var(--admin-space-lg);
            }
            
            .login-title {
                font-size: 1.625rem;
            }
        }

        /* ===== LOADING ANIMATION ===== */
        .btn-loading {
            position: relative;
            color: transparent !important;
        }

        .btn-loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

    <!-- Header -->
    <header>
        <div class="header-container">
            <div class="logo">
                <i class="fas fa-shield-alt"></i>
                <h1><?php echo SITE_NAME; ?></h1>
            </div>
            <nav>
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="../about.php">About</a></li>
                    <li><a href="../contact.php">Contact</a></li>
                    <li><a href="../login.php">User Login</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Login Section -->
    <section class="login-section">
        <div class="login-container <?php echo $login_type == 'committee' ? 'committee' : ''; ?>">
            <div class="login-card">
                <!-- Login Type Tabs -->
                <div class="login-types">
                    <div class="login-type <?php echo $login_type != 'committee' ? 'active' : ''; ?>" onclick="switchLoginType('admin')">
                        <i class="fas fa-user-shield"></i> Admin Portal
                    </div>
                    <div class="login-type <?php echo $login_type == 'committee' ? 'active' : ''; ?>" onclick="switchLoginType('committee')">
                        <i class="fas fa-users-cog"></i> Committee Portal
                    </div>
                </div>
                
                <!-- Login Title -->
                <h2 class="login-title">
                    <?php echo $login_type == 'committee' ? 'Committee Access' : 'Admin Dashboard'; ?>
                </h2>
                <p class="login-subtitle">
                    <?php echo $login_type == 'committee' ? 'Secure access for committee members' : 'Administrative control panel access'; ?>
                </p>
                
                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle" style="margin-right: 8px;"></i>
                        <ul style="margin: 0; padding-left: 20px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                
                <!-- Login Form -->
                <form method="post" action="login.php<?php echo $login_type == 'committee' ? '?type=committee' : ''; ?>" id="loginForm">
                    <input type="hidden" name="login_as" value="<?php echo $login_type; ?>">
                    
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope" style="margin-right: 8px; color: var(--admin-gray-400);"></i>
                            <?php echo $login_type == 'committee' ? 'Committee Email' : 'Admin Email'; ?>
                        </label>
                        <input type="email" id="email" name="email" class="form-control" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                               placeholder="Enter your email address" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock" style="margin-right: 8px; color: var(--admin-gray-400);"></i>
                            Password
                        </label>
                        <div class="password-toggle-wrapper">
                            <input type="password" id="password" name="password" class="form-control" 
                                   placeholder="Enter your password" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('password')" 
                                    aria-label="Toggle password visibility">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Keep me signed in</label>
                    </div>
                    
                    <button type="submit" class="btn btn-full <?php echo $login_type == 'committee' ? 'btn-committee' : 'btn-admin'; ?>" 
                            id="loginBtn">
                        <i class="fas fa-sign-in-alt"></i>
                        Access <?php echo $login_type == 'committee' ? 'Committee Portal' : 'Admin Dashboard'; ?>
                    </button>
                    
                    <div class="form-footer">
                        <p>
                            <i class="fas fa-users" style="margin-right: 8px; color: var(--admin-gray-400);"></i>
                            Need user access? <a href="../login.php">Go to User Login</a>
                        </p>
                        <?php if ($login_type == 'admin'): ?>
                            <p style="margin-top: 12px; font-size: 0.8rem; color: var(--admin-gray-500);">
                                <i class="fas fa-info-circle" style="margin-right: 6px;"></i>
                                Administrative access is restricted to authorized personnel only
                            </p>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?> Admin Portal. All Rights Reserved.</p>
        </div>
    </footer>

    <!-- JavaScript -->
    <script>
        // Modern admin login enhancements
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize form interactions
            initializeFormEnhancements();
            
            // Add loading states
            const loginForm = document.getElementById('loginForm');
            const loginBtn = document.getElementById('loginBtn');
            
            loginForm.addEventListener('submit', function(e) {
                // Add loading state to button
                loginBtn.classList.add('btn-loading');
                loginBtn.disabled = true;
                
                // Remove loading state after a delay (in case of quick redirects)
                setTimeout(() => {
                    loginBtn.classList.remove('btn-loading');
                    loginBtn.disabled = false;
                }, 3000);
            });
        });

        // Enhanced password toggle functionality
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                input.nextElementSibling.setAttribute('aria-label', 'Hide password');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                input.nextElementSibling.setAttribute('aria-label', 'Show password');
            }
        }
        
        // Switch between login types with smooth transition
        function switchLoginType(type) {
            const container = document.querySelector('.login-container');
            
            // Add fade out effect
            container.style.opacity = '0.7';
            container.style.transform = 'translateY(10px)';
            
            setTimeout(() => {
                window.location.href = 'login.php' + (type === 'committee' ? '?type=committee' : '');
            }, 200);
        }
        
        // Form enhancements
        function initializeFormEnhancements() {
            // Add focus/blur effects to form inputs
            const formInputs = document.querySelectorAll('.form-control');
            
            formInputs.forEach(input => {
                // Enhanced focus effects
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('form-group-focused');
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('form-group-focused');
                });
                
                // Input validation feedback
                input.addEventListener('input', function() {
                    if (this.value.length > 0) {
                        this.classList.add('has-value');
                    } else {
                        this.classList.remove('has-value');
                    }
                });
            });
            
            // Enhanced keyboard navigation
            document.addEventListener('keydown', function(e) {
                // Enter key submits form
                if (e.key === 'Enter' && document.activeElement.type !== 'submit') {
                    const form = document.getElementById('loginForm');
                    if (form.checkValidity()) {
                        form.submit();
                    }
                }
                
                // Tab navigation enhancements
                if (e.key === 'Tab') {
                    const focusedElement = document.activeElement;
                    if (focusedElement.classList.contains('form-control')) {
                        focusedElement.parentElement.classList.add('form-group-focused');
                    }
                }
            });
        }
        
        // Auto-hide alerts after a delay
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-10px)';
                    setTimeout(() => {
                        alert.style.display = 'none';
                    }, 300);
                }, 5000);
            });
        });

        // Add subtle animations on page load
        window.addEventListener('load', function() {
            const loginCard = document.querySelector('.login-card');
            loginCard.style.animation = 'slideInUp 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
        });

        // CSS animation keyframes (added via JavaScript)
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideInUp {
                from {
                    opacity: 0;
                    transform: translateY(30px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            .form-group-focused .form-control {
                transform: translateY(-1px);
                box-shadow: 0 0 0 4px rgba(0, 212, 170, 0.1);
            }
            
            .form-control.has-value {
                background-color: var(--admin-gray-50);
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>