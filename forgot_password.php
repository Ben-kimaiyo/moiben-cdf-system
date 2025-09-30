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

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check which form was submitted
    if (isset($_POST['email'])) {
        // Step 1: Email verification form
        $email = sanitizeInput($_POST['email']);
        
        // Validate input
        if (empty($email)) {
            $errors[] = "Email is required";
        }
        
        // If no errors, check if user exists
        if (empty($errors)) {
            $sql = "SELECT * FROM users WHERE email = '$email' AND status = 'active'";
            $result = mysqli_query($conn, $sql);
            
            if (mysqli_num_rows($result) == 1) {
                $user = mysqli_fetch_assoc($result);
                
                // Generate a security question from the database
                // For this example, we'll use a simple security question
                // In a real application, you would retrieve this from the user's profile
                
                // Store user ID in session for the next step
                $_SESSION['reset_user_id'] = $user['id'];
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_step'] = 'security_question';
                
                // Redirect to the same page to show security question form
                redirectTo('forgot_password.php');
            } else {
                $errors[] = "No account found with that email address";
            }
        }
    } elseif (isset($_POST['security_answer'])) {
        // Step 2: Security question form
        $security_answer = sanitizeInput($_POST['security_answer']);
        
        if (empty($security_answer)) {
            $errors[] = "Security answer is required";
        }
        
        // In a real application, you would verify the security answer against the database
        // For this example, we'll use a simple check
        // The correct answer is "blue" (case insensitive)
        if (empty($errors)) {
            if (strtolower($security_answer) === "blue") {
                // Set session for the next step
                $_SESSION['reset_step'] = 'new_password';
                
                // Redirect to the same page to show new password form
                redirectTo('forgot_password.php');
            } else {
                $errors[] = "Incorrect security answer";
            }
        }
    } elseif (isset($_POST['new_password']) && isset($_POST['confirm_password'])) {
        // Step 3: New password form
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate input
        if (empty($new_password)) {
            $errors[] = "New password is required";
        } elseif (strlen($new_password) < 8) {
            $errors[] = "Password must be at least 8 characters long";
        }
        
        if (empty($confirm_password)) {
            $errors[] = "Confirm password is required";
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        }
        
        // If no errors, update the password
        if (empty($errors)) {
            $user_id = $_SESSION['reset_user_id'];
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $sql = "UPDATE users SET password = '$hashed_password' WHERE id = '$user_id'";
            
            if (mysqli_query($conn, $sql)) {
                // Clear reset session variables
                unset($_SESSION['reset_user_id']);
                unset($_SESSION['reset_email']);
                unset($_SESSION['reset_step']);
                
                // Set success message
                setMessage("Your password has been reset successfully. You can now login with your new password.", "success");
                
                // Redirect to login page
                redirectTo('login.php');
            } else {
                $errors[] = "Error updating password: " . mysqli_error($conn);
            }
        }
    }
}

// Determine which form to show based on the reset step
$reset_step = isset($_SESSION['reset_step']) ? $_SESSION['reset_step'] : 'email';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        a {
            text-decoration: none;
            color: var(--secondary-color);
            transition: color 0.3s;
        }

        a:hover {
            color: var(--primary-color);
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
            color: var(--primary-color);
            font-weight: 700;
        }

        nav ul {
            display: flex;
            gap: 20px;
            list-style: none;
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
            background-color: var(--primary-color);
            color: white;
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-color);
            cursor: pointer;
        }

        /* Main Content */
        main {
            flex: 1;
            padding: 60px 0;
        }

        .forgot-password-section {
            padding: 80px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 200px);
        }

        .forgot-password-container {
            max-width: 500px;
            width: 100%;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 40px;
        }

        .forgot-password-title {
            font-size: 2rem;
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 20px;
            position: relative;
        }

        .forgot-password-title:after {
            content: '';
            display: block;
            width: 60px;
            height: 4px;
            background-color: var(--accent-color);
            margin: 15px auto 0;
            border-radius: 2px;
        }

        .forgot-password-container p {
            margin-bottom: 20px;
            text-align: center;
        }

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
            border: 1px solid #cbd5e1;
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
        }

        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
        }

        .alert {
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
        }

        .alert-success {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .alert-danger {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }

        .step {
            flex: 1;
            text-align: center;
            position: relative;
        }

        .step:not(:last-child):after {
            content: '';
            position: absolute;
            top: 15px;
            right: -50%;
            width: 100%;
            height: 2px;
            background-color: #e2e8f0;
            z-index: 1;
        }

        .step.active:not(:last-child):after {
            background-color: var(--secondary-color);
        }

        .step-number {
            width: 30px;
            height: 30px;
            background-color: #e2e8f0;
            color: #64748b;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: bold;
            position: relative;
            z-index: 2;
        }

        .step.active .step-number {
            background-color: var(--secondary-color);
            color: white;
        }

        .step.completed .step-number {
            background-color: var(--success-color);
            color: white;
        }

        .step-label {
            font-size: 0.9rem;
            color: #64748b;
        }

        .step.active .step-label {
            color: var(--secondary-color);
            font-weight: 600;
        }

        .step.completed .step-label {
            color: var(--success-color);
            font-weight: 600;
        }

        .password-toggle-wrapper {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
        }

        /* Footer */
        footer {
            background-color: var(--dark-color);
            color: white;
            padding: 20px 0;
            margin-top: auto;
        }

        .footer-bottom {
            text-align: center;
            color: #94a3b8;
            font-size: 0.9rem;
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
            
            .form-actions {
                flex-direction: column;
                gap: 15px;
            }
            
            .form-actions .btn {
                width: 100%;
            }
            
            .forgot-password-container {
                padding: 20px;
            }
            
            .steps {
                flex-direction: column;
                gap: 20px;
            }
            
            .step:not(:last-child):after {
                display: none;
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
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="calculator.php">Loan Calculator</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <section class="forgot-password-section">
        <div class="container">
            <div class="forgot-password-container">
                <h2 class="forgot-password-title">Forgot Password</h2>
                
                <!-- Progress Steps -->
                <div class="steps">
                    <div class="step <?php echo ($reset_step == 'email' || $reset_step == 'security_question' || $reset_step == 'new_password') ? 'active' : ''; ?> <?php echo ($reset_step == 'security_question' || $reset_step == 'new_password') ? 'completed' : ''; ?>">
                        <div class="step-number">1</div>
                        <div class="step-label">Email</div>
                    </div>
                    <div class="step <?php echo ($reset_step == 'security_question' || $reset_step == 'new_password') ? 'active' : ''; ?> <?php echo ($reset_step == 'new_password') ? 'completed' : ''; ?>">
                        <div class="step-number">2</div>
                        <div class="step-label">Verify</div>
                    </div>
                    <div class="step <?php echo ($reset_step == 'new_password') ? 'active' : ''; ?>">
                        <div class="step-number">3</div>
                        <div class="step-label">New Password</div>
                    </div>
                </div>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul style="margin-bottom: 0; padding-left: 20px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php displayMessage(); ?>
                
                <?php if ($reset_step == 'email'): ?>
                    <!-- Step 1: Email Form -->
                    <p>Enter your email address below to reset your password.</p>
                    <form method="post" action="forgot_password.php">
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo isset($_POST['email']) ? $_POST['email'] : ''; ?>" required placeholder="Enter your email address">
                        </div>
                        
                        <div class="form-actions">
                            <a href="login.php">Back to Login</a>
                            <button type="submit" class="btn btn-primary">Continue</button>
                        </div>
                    </form>
                <?php elseif ($reset_step == 'security_question'): ?>
                    <!-- Step 2: Security Question Form -->
                    <p>Please answer the security question below to verify your identity.</p>
                    <form method="post" action="forgot_password.php">
                        <div class="form-group">
                            <label for="security_question">Security Question</label>
                            <input type="text" class="form-control" value="What is your favorite color?" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label for="security_answer">Your Answer</label>
                            <input type="text" id="security_answer" name="security_answer" class="form-control" required placeholder="Enter your answer">
                        </div>
                        
                        <div class="form-actions">
                            <a href="forgot_password.php">Back</a>
                            <button type="submit" class="btn btn-primary">Continue</button>
                        </div>
                    </form>
                <?php elseif ($reset_step == 'new_password'): ?>
                    <!-- Step 3: New Password Form -->
                    <p>Create a new password for your account.</p>
                    <form method="post" action="forgot_password.php">
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <div class="password-toggle-wrapper">
                                <input type="password" id="new_password" name="new_password" class="form-control" required placeholder="Enter new password">
                                <button type="button" class="password-toggle" onclick="togglePassword('new_password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm Password</label>
                            <div class="password-toggle-wrapper">
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required placeholder="Confirm new password">
                                <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <a href="forgot_password.php?step=security_question">Back</a>
                            <button type="submit" class="btn btn-primary">Reset Password</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript for Mobile Menu and Password Toggle -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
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
        });
        
        // Toggle password visibility
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>