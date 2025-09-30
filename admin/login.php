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
            --committee-color: #059669; /* Green for committee */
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

        .btn-committee {
            background-color: var(--committee-color);
        }

        .btn-committee:hover {
            background-color: #047857; /* Darker green */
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

        /* Login Form Specific Styles */
        .login-section {
            padding: 80px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 200px);
        }
        
        .login-container {
            max-width: 450px;
            width: 100%;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 40px;
            border-top: 5px solid var(--admin-color);
        }
        
        .login-container.committee {
            border-top-color: var(--committee-color);
        }
        
        .login-title {
            font-size: 2rem;
            color: var(--admin-color);
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }
        
        .login-container.committee .login-title {
            color: var(--committee-color);
        }
        
        .login-title:after {
            content: '';
            display: block;
            width: 60px;
            height: 4px;
            background-color: var(--accent-color);
            margin: 15px auto 0;
            border-radius: 2px;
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
            border-color: var(--admin-color);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.2);
        }
        
        .login-container.committee .form-control:focus {
            border-color: var(--committee-color);
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.2);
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
        
        .remember-me {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .remember-me input {
            margin-right: 10px;
        }
        
        .form-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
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
        
        .committee-badge {
            display: inline-block;
            background-color: var(--committee-color);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-left: 10px;
            vertical-align: middle;
        }
        
        /* Login Type Tabs */
        .login-types {
            display: flex;
            margin-bottom: 30px;
            border-radius: var(--border-radius);
            overflow: hidden;
        }
        
        .login-type {
            flex: 1;
            padding: 15px;
            text-align: center;
            background-color: #f1f5f9;
            color: var(--text-color);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .login-type.active {
            background-color: var(--admin-color);
            color: white;
        }
        
        .login-type.committee.active {
            background-color: var(--committee-color);
        }
        
        .login-type:first-child {
            border-top-left-radius: var(--border-radius);
            border-bottom-left-radius: var(--border-radius);
        }
        
        .login-type:last-child {
            border-top-right-radius: var(--border-radius);
            border-bottom-right-radius: var(--border-radius);
        }

        /* Footer */
        footer {
            background-color: var(--dark-color);
            color: white;
            padding: 20px 0;
            margin-top: 60px;
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .section-title {
                font-size: 2rem;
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
            
            .login-container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <div class="logo">
                <i class="fas fa-user-shield" style="font-size: 2rem; color: <?php echo $login_type == 'committee' ? 'var(--committee-color)' : 'var(--admin-color)'; ?>;"></i>
                <h1><?php echo SITE_NAME; ?> 
                    <?php if ($login_type == 'committee'): ?>
                        <span class="committee-badge">Committee</span>
                    <?php else: ?>
                        <span class="admin-badge">Admin</span>
                    <?php endif; ?>
                </h1>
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
                    <li><a href="../login.php">User Login</a></li>
                    <li><a href="login.php" class="active">Staff Login</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Login Section -->
    <section class="login-section">
        <div class="container">
            <div class="login-container <?php echo $login_type == 'committee' ? 'committee' : ''; ?>">
                <div class="login-types">
                    <div class="login-type <?php echo $login_type != 'committee' ? 'active' : ''; ?>" onclick="switchLoginType('admin')">
                        <i class="fas fa-user-shield"></i> Admin
                    </div>
                    <div class="login-type committee <?php echo $login_type == 'committee' ? 'active' : ''; ?>" onclick="switchLoginType('committee')">
                        <i class="fas fa-users-cog"></i> Committee
                    </div>
                </div>
                
                <h2 class="login-title">
                    <?php echo $login_type == 'committee' ? 'Committee Login' : 'Admin Login'; ?>
                </h2>
                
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
                
                <form method="post" action="login.php<?php echo $login_type == 'committee' ? '?type=committee' : ''; ?>">
                    <input type="hidden" name="login_as" value="<?php echo $login_type; ?>">
                    
                    <div class="form-group">
                        <label for="email"><?php echo $login_type == 'committee' ? 'Committee Email' : 'Admin Email'; ?></label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo isset($_POST['email']) ? $_POST['email'] : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-toggle-wrapper">
                            <input type="password" id="password" name="password" class="form-control" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Remember me</label>
                    </div>
                    
                    <button type="submit" class="btn <?php echo $login_type == 'committee' ? 'btn-committee' : 'btn-admin'; ?>" style="width: 100%;">Login</button>
                    
                    <div class="form-footer">
                        <?php if ($login_type == 'committee'): ?>
                           
                        <?php else: ?>
                            
                        <?php endif; ?>
                        <p style="margin-top: 10px;"><a href="../login.php">Go to User Login</a></p>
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
        
        // Switch login type
        function switchLoginType(type) {
            window.location.href = 'login.php' + (type === 'committee' ? '?type=committee' : '');
        }
        
        // Mobile menu toggle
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
    </script>
</body>
</html>