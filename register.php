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

        /* Registration Form Specific Styles */
        .register-section {
            padding: 60px 0;
        }
        
        .register-container {
            max-width: 800px;
            width: 100%;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 40px;
            margin: 0 auto;
        }
        
        .register-title {
            font-size: 2rem;
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }
        
        .register-title:after {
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
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
        }

        .form-row {
            display: flex;
            gap: 20px;
        }

        .form-col {
            flex: 1;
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

        /* Radio button styles */
        .radio-group {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        
        .radio-option input[type="radio"] {
            margin-right: 8px;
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
            
            .register-container {
                padding: 20px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .radio-group {
                flex-direction: column;
                gap: 10px;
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
                    <li><a href="register.php" class="active">Register</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Registration Section -->
    <section class="register-section">
        <div class="container">
            <div class="register-container">
                <h2 class="register-title">Create an Account</h2>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul style="margin-bottom: 0; padding-left: 20px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="post" action="register.php">
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="full_name">Full Name</label>
                                <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo isset($_POST['full_name']) ? $_POST['full_name'] : ''; ?>" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" class="form-control" value="<?php echo isset($_POST['email']) ? $_POST['email'] : ''; ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="id_number">ID Number</label>
                                <input type="text" id="id_number" name="id_number" class="form-control" value="<?php echo isset($_POST['id_number']) ? $_POST['id_number'] : ''; ?>" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo isset($_POST['phone']) ? $_POST['phone'] : ''; ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="institution">Institution</label>
                        <input type="text" id="institution" name="institution" class="form-control" value="<?php echo isset($_POST['institution']) ? $_POST['institution'] : ''; ?>" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="course">Course</label>
                                <input type="text" id="course" name="course" class="form-control" value="<?php echo isset($_POST['course']) ? $_POST['course'] : ''; ?>" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="year_of_study">Year of Study</label>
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
                    
                    <div class="form-group">
                        <label>Identification Type</label>
                        <div class="radio-group">
                            <label class="radio-option">
                                <input type="radio" name="id_type" value="student_id" checked onclick="toggleIdFields('student_id')"> Student ID
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="id_type" value="birth_certificate" onclick="toggleIdFields('birth_certificate')"> Birth Certificate
                            </label>
                        </div>
                    </div>
                    
                    <div id="student_id_field" class="form-group">
                        <label for="student_id">Student ID</label>
                        <input type="text" id="student_id" name="student_id" class="form-control" value="<?php echo isset($_POST['student_id']) ? $_POST['student_id'] : ''; ?>">
                    </div>
                    
                    <div id="birth_certificate_field" class="form-group" style="display: none;">
                        <label for="birth_certificate">Birth Certificate Number</label>
                        <input type="text" id="birth_certificate" name="birth_certificate" class="form-control" value="<?php echo isset($_POST['birth_certificate']) ? $_POST['birth_certificate'] : ''; ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="password">Password</label>
                                <div class="password-toggle-wrapper">
                                    <input type="password" id="password" name="password" class="form-control" required>
                                    <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text">Password must be at least 6 characters long.</div>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="confirm_password">Confirm Password</label>
                                <div class="password-toggle-wrapper">
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                                    <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-top: 20px;">
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Register</button>
                    </div>
                    
                    <div class="form-footer">
                        <p>Already have an account? <a href="login.php">Login here</a></p>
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
        
        // Toggle ID fields based on selection
        function toggleIdFields(idType) {
            const studentIdField = document.getElementById('student_id_field');
            const birthCertificateField = document.getElementById('birth_certificate_field');
            
            if (idType === 'student_id') {
                studentIdField.style.display = 'block';
                birthCertificateField.style.display = 'none';
                document.getElementById('birth_certificate').removeAttribute('required');
                document.getElementById('student_id').setAttribute('required', 'required');
            } else {
                studentIdField.style.display = 'none';
                birthCertificateField.style.display = 'block';
                document.getElementById('student_id').removeAttribute('required');
                document.getElementById('birth_certificate').setAttribute('required', 'required');
            }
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

