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
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* ===== ENHANCED LOGIN PAGE STYLES ===== */
        :root {
            /* Color Palette - Professional Scholarship Theme */
            --primary-color: #1e3a8a; /* Deep professional blue */
            --secondary-color: #3b82f6; /* Bright blue */
            --accent-color: #f59e0b; /* Golden yellow */
            --success-color: #10b981; /* Emerald green */
            --warning-color: #f59e0b; /* Amber */
            --danger-color: #ef4444; /* Red */
            --info-color: #06b6d4; /* Cyan */
            
            /* Neutral Colors */
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
            
            /* Typography */
            --font-family-base: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            --font-size-xs: 0.75rem;
            --font-size-sm: 0.875rem;
            --font-size-base: 1rem;
            --font-size-lg: 1.125rem;
            --font-size-xl: 1.25rem;
            --font-size-2xl: 1.5rem;
            --font-size-3xl: 1.875rem;
            --font-size-4xl: 2.25rem;
            
            /* Spacing */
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
            --space-20: 5rem;
            
            /* Border Radius */
            --radius-sm: 0.375rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
            --radius-2xl: 1.5rem;
            
            /* Shadows */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --shadow-2xl: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            
            /* Transitions */
            --transition-all: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --transition-colors: color 0.3s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.3s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ===== GLOBAL RESET & BASE STYLES ===== */
        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            font-size: 16px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body {
            font-family: var(--font-family-base);
            font-size: var(--font-size-base);
            line-height: 1.6;
            color: var(--gray-700);
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 50%, var(--accent-color) 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ===== ENHANCED HEADER STYLES ===== */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--gray-200);
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: var(--shadow-sm);
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--space-4) 0;
            max-width: 1200px;
            margin: 0 auto;
            padding-left: var(--space-6);
            padding-right: var(--space-6);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: var(--space-3);
        }

        .logo i {
            font-size: var(--font-size-3xl);
            color: var(--primary-color);
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
        }

        .logo h1 {
            font-size: var(--font-size-xl);
            font-weight: 700;
            color: var(--primary-color);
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
            color: var(--gray-600);
            font-weight: 500;
            font-size: var(--font-size-sm);
            padding: var(--space-2) var(--space-4);
            border-radius: var(--radius-md);
            transition: var(--transition-all);
            position: relative;
        }

        nav ul li a:hover,
        nav ul li a.active {
            color: var(--primary-color);
            background: var(--gray-100);
            transform: translateY(-1px);
        }

        nav ul li a.active {
            background: var(--primary-color);
            color: white;
            box-shadow: var(--shadow-md);
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: var(--font-size-xl);
            color: var(--primary-color);
            cursor: pointer;
            padding: var(--space-2);
            border-radius: var(--radius-md);
            transition: var(--transition-all);
        }

        .mobile-menu-btn:hover {
            background: var(--gray-100);
        }

        /* ===== ENHANCED LOGIN SECTION ===== */
        .login-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--space-20) var(--space-6);
            position: relative;
        }

        .login-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            pointer-events: none;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-2xl);
            overflow: hidden;
            position: relative;
            animation: slideInUp 0.6s ease-out;
        }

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

        .login-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            text-align: center;
            padding: var(--space-8) var(--space-6);
            position: relative;
        }

        .login-header::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--accent-color);
        }

        .login-title {
            font-size: var(--font-size-2xl);
            font-weight: 700;
            margin-bottom: var(--space-2);
            letter-spacing: -0.025em;
        }

        .login-subtitle {
            font-size: var(--font-size-sm);
            opacity: 0.9;
            font-weight: 400;
        }

        .login-body {
            padding: var(--space-8) var(--space-6);
        }

        /* ===== ENHANCED FORM STYLES ===== */
        .form-group {
            margin-bottom: var(--space-6);
        }

        .form-group label {
            display: flex;
            align-items: center;
            gap: var(--space-2);
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: var(--space-2);
            font-size: var(--font-size-sm);
        }

        .form-control {
            width: 100%;
            padding: var(--space-4) var(--space-4);
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            font-size: var(--font-size-base);
            transition: var(--transition-all);
            background: white;
            color: var(--gray-700);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            transform: translateY(-1px);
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
            border-radius: var(--radius-md);
            transition: var(--transition-colors);
            font-size: var(--font-size-sm);
        }

        .password-toggle:hover {
            color: var(--primary-color);
            background: var(--gray-50);
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: var(--space-3);
            margin-bottom: var(--space-6);
        }

        .remember-me input[type="checkbox"] {
            width: var(--space-4);
            height: var(--space-4);
            accent-color: var(--primary-color);
            cursor: pointer;
        }

        .remember-me label {
            font-size: var(--font-size-sm);
            color: var(--gray-600);
            cursor: pointer;
            margin: 0;
        }

        /* ===== ENHANCED BUTTON STYLES ===== */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-2);
            padding: var(--space-4) var(--space-6);
            border: none;
            border-radius: var(--radius-lg);
            font-size: var(--font-size-base);
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition-all);
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            box-shadow: var(--shadow-md);
            width: 100%;
            padding: var(--space-5) var(--space-6);
            font-size: var(--font-size-lg);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        /* ===== ALERT STYLES ===== */
        .alert {
            padding: var(--space-4);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-6);
            border: 1px solid;
            font-size: var(--font-size-sm);
        }

        .alert-danger {
            background: #fef2f2;
            color: #991b1b;
            border-color: #fecaca;
        }

        .alert-success {
            background: #f0fdf4;
            color: #166534;
            border-color: #bbf7d0;
        }

        .alert ul {
            list-style: none;
            margin: 0;
        }

        .alert li {
            position: relative;
            padding-left: var(--space-4);
        }

        .alert li::before {
            content: '•';
            position: absolute;
            left: 0;
            color: currentColor;
        }

        /* ===== FOOTER STYLES ===== */
        .form-footer {
            text-align: center;
            padding-top: var(--space-6);
            border-top: 1px solid var(--gray-200);
            margin-top: var(--space-6);
        }

        .form-footer p {
            color: var(--gray-600);
            font-size: var(--font-size-sm);
            margin-bottom: var(--space-2);
        }

        .form-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition-colors);
        }

        .form-footer a:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }

        footer {
            background: rgba(17, 24, 39, 0.95);
            backdrop-filter: blur(10px);
            color: var(--gray-300);
            padding: var(--space-6) 0;
            text-align: center;
            border-top: 1px solid var(--gray-700);
        }

        footer .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--space-6);
        }

        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: var(--space-4);
                text-align: center;
                position: relative;
                padding-top: var(--space-16);
            }

            .mobile-menu-btn {
                display: block;
                position: absolute;
                top: var(--space-4);
                right: var(--space-6);
            }

            nav {
                width: 100%;
                display: none;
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
                padding: var(--space-4);
                background: var(--gray-50);
                border-radius: var(--radius-lg);
                margin-top: var(--space-4);
            }

            .login-section {
                padding: var(--space-8) var(--space-4);
            }

            .login-container {
                max-width: 100%;
                margin: 0 var(--space-4);
            }

            .login-header {
                padding: var(--space-6) var(--space-4);
            }

            .login-body {
                padding: var(--space-6) var(--space-4);
            }

            .login-title {
                font-size: var(--font-size-xl);
            }
        }

        @media (max-width: 480px) {
            .login-container {
                margin: 0 var(--space-2);
            }

            .form-group {
                margin-bottom: var(--space-4);
            }

            .btn-primary {
                padding: var(--space-4) var(--space-5);
            }
        }

        /* ===== LOADING STATE ===== */
        .btn.loading {
            pointer-events: none;
            opacity: 0.7;
        }

        .btn.loading::after {
            content: '';
            width: 16px;
            height: 16px;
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
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="calculator.php">Loan Calculator</a></li>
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