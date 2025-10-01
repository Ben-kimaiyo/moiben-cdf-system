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
$success = false;

// Process registration form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $id_number = sanitizeInput($_POST['id_number']);
    $phone = sanitizeInput($_POST['phone']);
    $institution = sanitizeInput($_POST['institution']);
    $course = sanitizeInput($_POST['course']);
    $year_of_study = sanitizeInput($_POST['year_of_study']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $id_type = sanitizeInput($_POST['id_type']);
    $birth_certificate = sanitizeInput($_POST['birth_certificate']);
    $student_id = sanitizeInput($_POST['student_id']);
    
    // Validate input
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($id_number)) {
        $errors[] = "ID number is required";
    }
    
    if (empty($phone)) {
        $errors[] = "Phone number is required";
    }
    
    if (empty($institution)) {
        $errors[] = "Institution is required";
    }
    
    if (empty($course)) {
        $errors[] = "Course is required";
    }
    
    if (empty($year_of_study)) {
        $errors[] = "Year of study is required";
    }
    
    if ($id_type == 'student_id' && empty($student_id)) {
        $errors[] = "Student ID is required";
    }
    
    if ($id_type == 'birth_certificate' && empty($birth_certificate)) {
        $errors[] = "Birth Certificate number is required";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Check if email already exists
    $check_email = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email'");
    if (mysqli_num_rows($check_email) > 0) {
        $errors[] = "Email already exists. Please use a different email or login.";
    }
    
    // Check if ID number already exists
    $check_id = mysqli_query($conn, "SELECT * FROM users WHERE id_number = '$id_number'");
    if (mysqli_num_rows($check_id) > 0) {
        $errors[] = "ID number already exists. Please check and try again.";
    }
    
    // If no errors, register the user
    if (empty($errors)) {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Generate student ID if not provided (e.g., STU-2025-1234)
        if ($id_type == 'birth_certificate' || empty($student_id)) {
            $year = date('Y');
            $random = rand(1000, 9999);
            $student_id = "STU-$year-$random";
        }
        
        // Insert user into database
        $sql = "INSERT INTO users (full_name, name, email, id_number, phone, student_id, birth_certificate, institution, course, year_of_study, password, role, status) 
                VALUES ('$full_name', '$full_name', '$email', '$id_number', '$phone', '$student_id', '$birth_certificate', '$institution', '$course', '$year_of_study', '$hashed_password', 'user', 'active')";
        
        if (mysqli_query($conn, $sql)) {
            // Set success message
            $_SESSION['message'] = "Registration successful! You can now login with your email and password.";
            $_SESSION['message_type'] = "success";
            
            // Redirect to login page
            header("Location: login.php");
            exit();
        } else {
            $errors[] = "Error: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* ===== ENHANCED REGISTRATION PAGE STYLES ===== */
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

        /* ===== ENHANCED REGISTRATION SECTION ===== */
        .register-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--space-12) var(--space-6);
            position: relative;
        }

        .register-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            pointer-events: none;
        }

        .register-container {
            width: 100%;
            max-width: 900px;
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

        .register-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            text-align: center;
            padding: var(--space-8) var(--space-6);
            position: relative;
        }

        .register-header::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--accent-color);
        }

        .register-title {
            font-size: var(--font-size-3xl);
            font-weight: 700;
            margin-bottom: var(--space-2);
            letter-spacing: -0.025em;
        }

        .register-subtitle {
            font-size: var(--font-size-base);
            opacity: 0.9;
            font-weight: 400;
        }

        .register-body {
            padding: var(--space-8) var(--space-6);
        }

        /* ===== ENHANCED FORM STYLES ===== */
        .form-section {
            margin-bottom: var(--space-8);
            padding: var(--space-6);
            background: var(--gray-50);
            border-radius: var(--radius-lg);
            border: 1px solid var(--gray-200);
        }

        .form-section-title {
            font-size: var(--font-size-lg);
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: var(--space-4);
            display: flex;
            align-items: center;
            gap: var(--space-2);
        }

        .form-group {
            margin-bottom: var(--space-5);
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

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-6);
        }

        .form-text {
            font-size: var(--font-size-xs);
            color: var(--gray-500);
            margin-top: var(--space-1);
            display: flex;
            align-items: center;
            gap: var(--space-1);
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

        /* ===== ENHANCED RADIO BUTTONS ===== */
        .radio-group {
            display: flex;
            gap: var(--space-6);
            margin-top: var(--space-2);
        }

        .radio-option {
            display: flex;
            align-items: center;
            gap: var(--space-2);
            cursor: pointer;
            padding: var(--space-3) var(--space-4);
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            transition: var(--transition-all);
            background: white;
        }

        .radio-option:hover {
            border-color: var(--primary-color);
            background: var(--gray-50);
        }

        .radio-option input[type="radio"] {
            width: var(--space-4);
            height: var(--space-4);
            accent-color: var(--primary-color);
            margin: 0;
        }

        .radio-option input[type="radio"]:checked + * {
            color: var(--primary-color);
            font-weight: 600;
        }

        .radio-option:has(input[type="radio"]:checked) {
            border-color: var(--primary-color);
            background: rgba(59, 130, 246, 0.05);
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

            .register-section {
                padding: var(--space-8) var(--space-4);
            }

            .register-container {
                max-width: 100%;
                margin: 0 var(--space-2);
            }

            .register-header {
                padding: var(--space-6) var(--space-4);
            }

            .register-body {
                padding: var(--space-6) var(--space-4);
            }

            .register-title {
                font-size: var(--font-size-2xl);
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: var(--space-4);
            }

            .radio-group {
                flex-direction: column;
                gap: var(--space-3);
            }

            .form-section {
                padding: var(--space-4);
            }
        }

        @media (max-width: 480px) {
            .register-container {
                margin: 0 var(--space-1);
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

        /* ===== FIELD VALIDATION STYLES ===== */
        .form-control.error {
            border-color: var(--danger-color) !important;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
        }

        .form-control.success {
            border-color: var(--success-color) !important;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1) !important;
        }

        .field-error {
            color: var(--danger-color);
            font-size: var(--font-size-xs);
            margin-top: var(--space-1);
            display: flex;
            align-items: center;
            gap: var(--space-1);
            animation: slideInDown 0.3s ease-out;
        }

        .field-success {
            color: var(--success-color);
            font-size: var(--font-size-xs);
            margin-top: var(--space-1);
            display: flex;
            align-items: center;
            gap: var(--space-1);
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
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php" class="active">Register</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Registration Section -->
    <section class="register-section">
        <div class="register-container">
            <div class="register-header">
                <h2 class="register-title">Create Your Account</h2>
                <p class="register-subtitle">Join our scholarship program and unlock educational opportunities</p>
            </div>
            
            <div class="register-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="post" action="register.php" id="registrationForm">
                    <!-- Personal Information -->
                    <div class="form-section">
                        <h3 class="form-section-title">
                            <i class="fas fa-user" aria-hidden="true"></i>
                            Personal Information
                        </h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="full_name">
                                    <i class="fas fa-user" aria-hidden="true"></i>
                                    Full Name
                                </label>
                                <input type="text" 
                                       id="full_name" 
                                       name="full_name" 
                                       class="form-control" 
                                       placeholder="Enter your full name"
                                       value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" 
                                       required 
                                       autocomplete="name">
                            </div>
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
                                       autocomplete="email">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="id_number">
                                    <i class="fas fa-id-card" aria-hidden="true"></i>
                                    National ID Number
                                </label>
                                <input type="text" 
                                       id="id_number" 
                                       name="id_number" 
                                       class="form-control" 
                                       placeholder="Enter your ID number"
                                       value="<?php echo isset($_POST['id_number']) ? htmlspecialchars($_POST['id_number']) : ''; ?>" 
                                       required>
                            </div>
                            <div class="form-group">
                                <label for="phone">
                                    <i class="fas fa-phone" aria-hidden="true"></i>
                                    Phone Number
                                </label>
                                <input type="tel" 
                                       id="phone" 
                                       name="phone" 
                                       class="form-control" 
                                       placeholder="e.g., +254 700 000 000"
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" 
                                       required 
                                       autocomplete="tel">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Academic Information -->
                    <div class="form-section">
                        <h3 class="form-section-title">
                            <i class="fas fa-graduation-cap" aria-hidden="true"></i>
                            Academic Information
                        </h3>
                        
                        <div class="form-group">
                            <label for="institution">
                                <i class="fas fa-university" aria-hidden="true"></i>
                                Institution/University
                            </label>
                            <input type="text" 
                                   id="institution" 
                                   name="institution" 
                                   class="form-control" 
                                   placeholder="Enter your institution name"
                                   value="<?php echo isset($_POST['institution']) ? htmlspecialchars($_POST['institution']) : ''; ?>" 
                                   required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="course">
                                    <i class="fas fa-book" aria-hidden="true"></i>
                                    Course/Program
                                </label>
                                <input type="text" 
                                       id="course" 
                                       name="course" 
                                       class="form-control" 
                                       placeholder="Enter your course name"
                                       value="<?php echo isset($_POST['course']) ? htmlspecialchars($_POST['course']) : ''; ?>" 
                                       required>
                            </div>
                            <div class="form-group">
                                <label for="year_of_study">
                                    <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                                    Year of Study
                                </label>
                                <select id="year_of_study" name="year_of_study" class="form-control" required>
                                    <option value="" disabled <?php echo !isset($_POST['year_of_study']) ? 'selected' : ''; ?>>Select your year of study</option>
                                    <option value="1" <?php echo (isset($_POST['year_of_study']) && $_POST['year_of_study'] == '1') ? 'selected' : ''; ?>>1st Year</option>
                                    <option value="2" <?php echo (isset($_POST['year_of_study']) && $_POST['year_of_study'] == '2') ? 'selected' : ''; ?>>2nd Year</option>
                                    <option value="3" <?php echo (isset($_POST['year_of_study']) && $_POST['year_of_study'] == '3') ? 'selected' : ''; ?>>3rd Year</option>
                                    <option value="4" <?php echo (isset($_POST['year_of_study']) && $_POST['year_of_study'] == '4') ? 'selected' : ''; ?>>4th Year</option>
                                    <option value="5" <?php echo (isset($_POST['year_of_study']) && $_POST['year_of_study'] == '5') ? 'selected' : ''; ?>>5th Year</option>
                                    <option value="6" <?php echo (isset($_POST['year_of_study']) && $_POST['year_of_study'] == '6') ? 'selected' : ''; ?>>6th Year</option>
                                    <option value="Postgraduate" <?php echo (isset($_POST['year_of_study']) && $_POST['year_of_study'] == 'Postgraduate') ? 'selected' : ''; ?>>Postgraduate</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Identification Information -->
                    <div class="form-section">
                        <h3 class="form-section-title">
                            <i class="fas fa-id-badge" aria-hidden="true"></i>
                            Identification Type
                        </h3>
                        
                        <div class="form-group">
                            <label>Choose your identification type:</label>
                            <div class="radio-group">
                                <label class="radio-option">
                                    <input type="radio" name="id_type" value="student_id" checked onclick="toggleIdFields('student_id')">
                                    <span>Student ID</span>
                                </label>
                                <label class="radio-option">
                                    <input type="radio" name="id_type" value="birth_certificate" onclick="toggleIdFields('birth_certificate')">
                                    <span>Birth Certificate</span>
                                </label>
                            </div>
                        </div>
                        
                        <div id="student_id_field" class="form-group">
                            <label for="student_id">
                                <i class="fas fa-id-card-alt" aria-hidden="true"></i>
                                Student ID Number
                            </label>
                            <input type="text" 
                                   id="student_id" 
                                   name="student_id" 
                                   class="form-control" 
                                   placeholder="Enter your student ID"
                                   value="<?php echo isset($_POST['student_id']) ? htmlspecialchars($_POST['student_id']) : ''; ?>">
                            <div class="form-text">
                                <i class="fas fa-info-circle" aria-hidden="true"></i>
                                If you don't have a student ID, we'll generate one for you
                            </div>
                        </div>
                        
                        <div id="birth_certificate_field" class="form-group" style="display: none;">
                            <label for="birth_certificate">
                                <i class="fas fa-certificate" aria-hidden="true"></i>
                                Birth Certificate Number
                            </label>
                            <input type="text" 
                                   id="birth_certificate" 
                                   name="birth_certificate" 
                                   class="form-control" 
                                   placeholder="Enter your birth certificate number"
                                   value="<?php echo isset($_POST['birth_certificate']) ? htmlspecialchars($_POST['birth_certificate']) : ''; ?>">
                        </div>
                    </div>
                    
                    <!-- Security Information -->
                    <div class="form-section">
                        <h3 class="form-section-title">
                            <i class="fas fa-lock" aria-hidden="true"></i>
                            Account Security
                        </h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="password">
                                    <i class="fas fa-key" aria-hidden="true"></i>
                                    Password
                                </label>
                                <div class="password-toggle-wrapper">
                                    <input type="password" 
                                           id="password" 
                                           name="password" 
                                           class="form-control" 
                                           placeholder="Create a strong password"
                                           required 
                                           autocomplete="new-password"
                                           minlength="6">
                                    <button type="button" 
                                            class="password-toggle" 
                                            onclick="togglePassword('password')"
                                            aria-label="Toggle password visibility">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="form-text">
                                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                                    Password must be at least 6 characters long
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="confirm_password">
                                    <i class="fas fa-check-double" aria-hidden="true"></i>
                                    Confirm Password
                                </label>
                                <div class="password-toggle-wrapper">
                                    <input type="password" 
                                           id="confirm_password" 
                                           name="confirm_password" 
                                           class="form-control" 
                                           placeholder="Confirm your password"
                                           required 
                                           autocomplete="new-password"
                                           minlength="6">
                                    <button type="button" 
                                            class="password-toggle" 
                                            onclick="togglePassword('confirm_password')"
                                            aria-label="Toggle password visibility">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-top: var(--space-8);">
                        <button type="submit" class="btn btn-primary" id="registerBtn">
                            <i class="fas fa-user-plus" aria-hidden="true"></i>
                            Create Account
                        </button>
                    </div>
                    
                    <div class="form-footer">
                        <p>Already have an account? <a href="login.php">Sign in here</a></p>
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

    <!-- JavaScript -->
    <script>
        // ===== ENHANCED JAVASCRIPT FUNCTIONALITY =====
        
        // Enhanced Mobile Menu Toggle
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        const nav = document.querySelector('nav');
        
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function() {
                nav.classList.toggle('show');
                const icon = this.querySelector('i');
                icon.classList.toggle('fa-bars');
                icon.classList.toggle('fa-times');
                
                // Update accessibility
                const isExpanded = nav.classList.contains('show');
                this.setAttribute('aria-expanded', isExpanded);
                this.setAttribute('aria-label', isExpanded ? 'Close navigation menu' : 'Open navigation menu');
            });
            
            // Close menu when clicking outside
            document.addEventListener('click', function(e) {
                if (!nav.contains(e.target) && !mobileMenuBtn.contains(e.target) && nav.classList.contains('show')) {
                    nav.classList.remove('show');
                    const icon = mobileMenuBtn.querySelector('i');
                    icon.classList.add('fa-bars');
                    icon.classList.remove('fa-times');
                    mobileMenuBtn.setAttribute('aria-expanded', 'false');
                }
            });
            
            // Close menu on escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && nav.classList.contains('show')) {
                    nav.classList.remove('show');
                    const icon = mobileMenuBtn.querySelector('i');
                    icon.classList.add('fa-bars');
                    icon.classList.remove('fa-times');
                    mobileMenuBtn.setAttribute('aria-expanded', 'false');
                    mobileMenuBtn.focus();
                }
            });
        }
        
        // Enhanced Password Toggle with Accessibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = field.nextElementSibling;
            const icon = button.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                button.setAttribute('aria-label', 'Hide password');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                button.setAttribute('aria-label', 'Show password');
            }
        }
        
        // Enhanced ID Field Toggle
        function toggleIdFields(type) {
            const studentIdField = document.getElementById('student_id_field');
            const birthCertField = document.getElementById('birth_certificate_field');
            const studentIdInput = document.getElementById('student_id');
            const birthCertInput = document.getElementById('birth_certificate');
            
            if (type === 'student_id') {
                studentIdField.style.display = 'block';
                birthCertField.style.display = 'none';
                studentIdInput.removeAttribute('disabled');
                birthCertInput.setAttribute('disabled', 'disabled');
                birthCertInput.value = '';
                // Add smooth transition
                requestAnimationFrame(() => {
                    studentIdField.style.opacity = '1';
                    studentIdField.style.transform = 'translateY(0)';
                });
            } else if (type === 'birth_certificate') {
                studentIdField.style.display = 'none';
                birthCertField.style.display = 'block';
                birthCertInput.removeAttribute('disabled');
                studentIdInput.setAttribute('disabled', 'disabled');
                studentIdInput.value = '';
                // Add smooth transition
                requestAnimationFrame(() => {
                    birthCertField.style.opacity = '1';
                    birthCertField.style.transform = 'translateY(0)';
                });
            }
        }
        
        // Enhanced Form Validation and User Experience
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('registrationForm');
            const passwordField = document.getElementById('password');
            const confirmPasswordField = document.getElementById('confirm_password');
            const submitBtn = document.getElementById('registerBtn');
            const emailField = document.getElementById('email');
            const phoneField = document.getElementById('phone');
            const idNumberField = document.getElementById('id_number');
            
            // Real-time Validation Functions
            function validateEmail(email) {
                const emailRegex = /^[^\\s@]+@[^\\s@]+\\.[^\\s@]+$/;
                return emailRegex.test(email);
            }
            
            function validatePhone(phone) {
                const phoneRegex = /^(\\+254|0)[17]\\d{8}$/;
                return phoneRegex.test(phone.replace(/\\s/g, ''));
            }
            
            function validateIdNumber(id) {
                return id.length >= 6 && /^\\d+$/.test(id);
            }
            
            function validatePassword(password) {
                return password.length >= 6;
            }
            
            function showFieldError(field, message) {
                clearFieldValidation(field);
                field.classList.add('error');
                
                const errorElement = document.createElement('div');
                errorElement.className = 'field-error';
                errorElement.innerHTML = `<i class=\"fas fa-exclamation-circle\" aria-hidden=\"true\"></i> ${message}`;
                field.parentNode.appendChild(errorElement);
            }
            
            function showFieldSuccess(field, message = 'Looks good!') {
                clearFieldValidation(field);
                field.classList.add('success');
                
                const successElement = document.createElement('div');
                successElement.className = 'field-success';
                successElement.innerHTML = `<i class=\"fas fa-check-circle\" aria-hidden=\"true\"></i> ${message}`;
                field.parentNode.appendChild(successElement);
            }
            
            function clearFieldValidation(field) {
                field.classList.remove('error', 'success');
                const existingFeedback = field.parentNode.querySelectorAll('.field-error, .field-success');
                existingFeedback.forEach(el => el.remove());
            }
            
            // Real-time Email Validation
            emailField.addEventListener('blur', function() {
                const email = this.value.trim();
                if (email && !validateEmail(email)) {
                    showFieldError(this, 'Please enter a valid email address');
                } else if (email) {
                    showFieldSuccess(this);
                }
            });
            
            emailField.addEventListener('input', function() {
                if (this.classList.contains('error') || this.classList.contains('success')) {
                    clearFieldValidation(this);
                }
            });
            
            // Real-time Phone Validation
            phoneField.addEventListener('blur', function() {
                const phone = this.value.trim();
                if (phone && !validatePhone(phone)) {
                    showFieldError(this, 'Please enter a valid Kenyan phone number (e.g., +254 700 000 000)');
                } else if (phone) {
                    showFieldSuccess(this);
                }
            });
            
            phoneField.addEventListener('input', function() {
                if (this.classList.contains('error') || this.classList.contains('success')) {
                    clearFieldValidation(this);
                }
            });
            
            // Real-time ID Number Validation
            idNumberField.addEventListener('blur', function() {
                const id = this.value.trim();
                if (id && !validateIdNumber(id)) {
                    showFieldError(this, 'ID number must be at least 6 digits');
                } else if (id) {
                    showFieldSuccess(this);
                }
            });
            
            idNumberField.addEventListener('input', function() {
                if (this.classList.contains('error') || this.classList.contains('success')) {
                    clearFieldValidation(this);
                }
            });
            
            // Real-time Password Validation
            passwordField.addEventListener('input', function() {
                const password = this.value;
                if (password && !validatePassword(password)) {
                    showFieldError(this, 'Password must be at least 6 characters long');
                } else if (password) {
                    showFieldSuccess(this);
                }
                
                // Check confirm password if it has a value
                if (confirmPasswordField.value) {
                    validatePasswordMatch();
                }
            });
            
            // Real-time Password Confirmation
            function validatePasswordMatch() {
                const password = passwordField.value;
                const confirmPassword = confirmPasswordField.value;
                
                if (confirmPassword && password !== confirmPassword) {
                    showFieldError(confirmPasswordField, 'Passwords do not match');
                    return false;
                } else if (confirmPassword && password === confirmPassword && validatePassword(password)) {
                    showFieldSuccess(confirmPasswordField, 'Passwords match!');
                    return true;
                }
                return false;
            }
            
            confirmPasswordField.addEventListener('input', function() {
                if (this.value) {
                    validatePasswordMatch();
                } else {
                    clearFieldValidation(this);
                }
            });
            
            // Enhanced Form Submission
            form.addEventListener('submit', function(e) {
                let isValid = true;
                
                // Clear all previous validations
                const allFields = form.querySelectorAll('.form-control');
                allFields.forEach(field => clearFieldValidation(field));
                
                // Validate Email
                if (emailField.value && !validateEmail(emailField.value.trim())) {
                    showFieldError(emailField, 'Please enter a valid email address');
                    isValid = false;
                }
                
                // Validate Phone
                if (phoneField.value && !validatePhone(phoneField.value.trim())) {
                    showFieldError(phoneField, 'Please enter a valid Kenyan phone number');
                    isValid = false;
                }
                
                // Validate ID Number
                if (idNumberField.value && !validateIdNumber(idNumberField.value.trim())) {
                    showFieldError(idNumberField, 'ID number must be at least 6 digits');
                    isValid = false;
                }
                
                // Validate Password
                if (!validatePassword(passwordField.value)) {
                    showFieldError(passwordField, 'Password must be at least 6 characters long');
                    isValid = false;
                }
                
                // Validate Password Match
                if (passwordField.value !== confirmPasswordField.value) {
                    showFieldError(confirmPasswordField, 'Passwords do not match');
                    isValid = false;
                }
                
                if (!isValid) {
                    e.preventDefault();
                    
                    // Focus on first error field
                    const firstError = form.querySelector('.form-control.error');
                    if (firstError) {
                        firstError.focus();
                        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    
                    return false;
                }
                
                // Show loading state
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;
                
                // Re-enable button after a delay if form doesn't submit
                setTimeout(() => {
                    submitBtn.classList.remove('loading');
                    submitBtn.disabled = false;
                }, 10000);
            });
            
            // Auto-format phone number
            phoneField.addEventListener('input', function() {
                let value = this.value.replace(/\\D/g, '');
                
                if (value.startsWith('254')) {
                    value = '+' + value;
                } else if (value.startsWith('0')) {
                    value = '+254' + value.substring(1);
                } else if (value.length > 0 && !value.startsWith('+254')) {
                    value = '+254' + value;
                }
                
                // Format with spaces
                if (value.length > 4) {
                    value = value.substring(0, 4) + ' ' + value.substring(4);
                }
                if (value.length > 8) {
                    value = value.substring(0, 8) + ' ' + value.substring(8);
                }
                if (value.length > 12) {
                    value = value.substring(0, 12) + ' ' + value.substring(12, 15);
                }
                
                this.value = value;
            });
            
            // Initialize ID field toggle
            toggleIdFields('student_id');
            
            // Add smooth animations to form sections
            const formSections = document.querySelectorAll('.form-section');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.animation = 'slideInUp 0.6s ease-out';
                    }
                });
            }, { threshold: 0.1 });
            
            formSections.forEach(section => {
                observer.observe(section);
            });
        });
        
        // Enhanced Accessibility
        document.addEventListener('keydown', function(e) {
            // Skip to main content with Ctrl+Shift+M
            if (e.ctrlKey && e.shiftKey && e.key === 'M') {
                e.preventDefault();
                const mainContent = document.querySelector('.register-section');
                if (mainContent) {
                    mainContent.focus();
                    mainContent.scrollIntoView({ behavior: 'smooth' });
                }
            }
        });
        
        // Form Auto-save (save to localStorage)
        const formFields = ['full_name', 'email', 'id_number', 'phone', 'institution', 'course', 'year_of_study'];
        
        function saveFormData() {
            const formData = {};
            formFields.forEach(fieldName => {
                const field = document.getElementById(fieldName);
                if (field && field.value) {
                    formData[fieldName] = field.value;
                }
            });
            localStorage.setItem('slfs_registration_draft', JSON.stringify(formData));
        }
        
        function loadFormData() {
            try {
                const savedData = localStorage.getItem('slfs_registration_draft');
                if (savedData) {
                    const formData = JSON.parse(savedData);
                    Object.keys(formData).forEach(fieldName => {
                        const field = document.getElementById(fieldName);
                        if (field && !field.value) {
                            field.value = formData[fieldName];
                        }
                    });
                }
            } catch (e) {
                console.log('Could not load saved form data');
            }
        }
        
        // Auto-save form data as user types
        formFields.forEach(fieldName => {
            const field = document.getElementById(fieldName);
            if (field) {
                field.addEventListener('input', debounce(saveFormData, 1000));
            }
        });
        
        // Debounce function to limit auto-save frequency
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
        
        // Load saved data when page loads
        window.addEventListener('load', loadFormData);
        
        // Clear saved data when form is successfully submitted
        document.getElementById('registrationForm').addEventListener('submit', function() {
            setTimeout(() => {
                localStorage.removeItem('slfs_registration_draft');
            }, 1000);
        });
    </script>
</body>
</html>

