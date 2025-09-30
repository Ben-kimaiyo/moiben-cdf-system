<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting (comment this out in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'moiben_cdf_db');

// Connect to database
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
$mysqli = $conn; // Create alias for compatibility

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Check if database exists, if not create it
$db_check = mysqli_query($conn, "SHOW DATABASES LIKE '" . DB_NAME . "'");
if (mysqli_num_rows($db_check) == 0) {
    $sql = "CREATE DATABASE " . DB_NAME;
    if (mysqli_query($conn, $sql)) {
        echo "<script>console.log('Database created successfully');</script>";
    } else {
        die("Error creating database: " . mysqli_error($conn));
    }
}

// Select the database
mysqli_select_db($conn, DB_NAME);

// Import database structure if it doesn't exist
$tables_check = mysqli_query($conn, "SHOW TABLES");
if (mysqli_num_rows($tables_check) == 0) {
    $sql = file_get_contents(__DIR__ . '/../moiben_cdf_db.sql');
    if (mysqli_multi_query($conn, $sql)) {
        do {
            if ($result = mysqli_store_result($conn)) {
                mysqli_free_result($result);
            }
        } while (mysqli_next_result($conn));
        echo "<script>console.log('Database structure created successfully');</script>";
    } else {
        die("Error creating database structure: " . mysqli_error($conn));
    }
}

// Site configuration
define('SITE_NAME', 'Moiben CDF Scholarship System'); // You can change this
define('CURRENCY', 'KES');

// Define scholarship parameters
define('MIN_SCHOLARSHIP_AMOUNT', 10000);
define('MAX_SCHOLARSHIP_AMOUNT', 500000);

// Helper functions - Check if function exists before declaring
if (!function_exists('redirectTo')) {
    function redirectTo($url) {
        header("Location: $url");
        exit;
    }
}

if (!function_exists('redirectWithMessage')) {
    function redirectWithMessage($url, $message, $type = 'success') {
        $_SESSION['message'] = $message;
        $_SESSION['message_type'] = $type;
        redirectTo($url);
    }
}

if (!function_exists('displayMessage')) {
    function displayMessage() {
        if (isset($_SESSION['message'])) {
            $type = isset($_SESSION['message_type']) ? $_SESSION['message_type'] : 'success';
            $message = $_SESSION['message'];
            
            echo '<div class="alert alert-' . $type . '">' . $message . '</div>';
            
            // Clear the message
            unset($_SESSION['message']);
            unset($_SESSION['message_type']);
        }
        
        // Also check for URL parameters
        if (isset($_GET['message'])) {
            $type = isset($_GET['type']) ? $_GET['type'] : 'success';
            $message = $_GET['message'];
            
            echo '<div class="alert alert-' . $type . '">' . $message . '</div>';
        }
    }
}

if (!function_exists('sanitizeInput')) {
    function sanitizeInput($data) {
        global $conn;
        // Check if $data is null or empty before using trim
        if ($data === null || $data === '') {
            return '';
        }
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        $data = mysqli_real_escape_string($conn, $data);
        return $data;
    }
}

if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

if (!function_exists('isAdmin')) {
    function isAdmin() {
        return (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') || 
               (isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin');
    }
}

// Add this function to check if user is a committee member
if (!function_exists('isCommittee')) {
    function isCommittee() {
        return (isset($_SESSION['role']) && $_SESSION['role'] == 'committee') || 
               (isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'committee');
    }
}

// Add this function to check user permissions and redirect appropriately
if (!function_exists('checkPermission')) {
    function checkPermission($requiredType) {
        if (!isLoggedIn()) {
            setMessage("Please log in to access this page.", "error");
            redirectTo('/slfs/login.php');
            return false;
        }
        
        if ($_SESSION['role'] != $requiredType) {
            setMessage("You don't have permission to access this page.", "error");
            
            // Redirect based on user type
            if ($_SESSION['role'] == 'admin') {
                redirectTo('/slfs/admin/dashboard.php');
            } elseif ($_SESSION['role'] == 'user') {
                redirectTo('/slfs/committee/dashboard.php');
            } else {
                redirectTo('/slfs/student/dashboard.php');
            }
            return false;
        }
        
        return true;
    }
}

if (!function_exists('formatCurrency')) {
    function formatCurrency($amount) {
        return CURRENCY . ' ' . number_format($amount, 2);
    }
}

// Helper function to safely access array elements
if (!function_exists('safeArrayAccess')) {
    function safeArrayAccess($array, $key, $default = '') {
        return isset($array[$key]) ? $array[$key] : $default;
    }
}

// Function to calculate monthly payment
if (!function_exists('calculateMonthlyPayment')) {
    function calculateMonthlyPayment($principal, $rate, $term) {
        // Convert interest rate from annual percentage to monthly decimal
        $monthlyRate = ($rate / 100) / 12;
        
        // Convert term from years to months
        $termMonths = $term;
        
        // Calculate monthly payment using the loan payment formula
        if ($monthlyRate == 0) {
            return $principal / $termMonths;
        } else {
            return $principal * $monthlyRate * pow(1 + $monthlyRate, $termMonths) / (pow(1 + $monthlyRate, $termMonths) - 1);
        }
    }
}

// Function to set a message
if (!function_exists('setMessage')) {
    function setMessage($message, $type = 'info') {
        $_SESSION['message'] = $message;
        $_SESSION['message_type'] = $type;
    }
}

// Function to get user dashboard URL based on user type
if (!function_exists('getUserDashboardUrl')) {
    function getUserDashboardUrl() {
        if (!isLoggedIn()) {
            return '/slfs/login.php';
        }
        
        switch ($_SESSION['role']) {
            case 'admin':
                return '/slfs/admin/dashboard.php';
            case 'committee':
                return '/slfs/committee/dashboard.php';
            case 'student':
            default:
                return '/slfs/student/dashboard.php';
        }
    }
}

// Create database tables if they don't exist
function createDatabaseTables() {
    global $conn;
    
    // Drop all existing tables in the correct order to avoid foreign key constraints - DISABLED
    // $tables = array('loan_documents', 'guarantors', 'repayments', 'loans', 'documents', 'scholarships', 'enquiries', 'pages', 'users');
    // foreach ($tables as $table) {
    //     mysqli_query($conn, "DROP TABLE IF EXISTS $table");
    // }
    
    // Users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
        full_name VARCHAR(100) DEFAULT NULL,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        id_number VARCHAR(20) DEFAULT NULL,
        student_id VARCHAR(50) DEFAULT NULL,
        institution VARCHAR(100) DEFAULT NULL,
        course VARCHAR(100) DEFAULT NULL,
        year_of_study VARCHAR(20) DEFAULT NULL,
        birth_certificate VARCHAR(20) DEFAULT NULL,
        profile_image VARCHAR(255) DEFAULT 'default.jpg',
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
        status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    mysqli_query($conn, $sql);
    
    // Documents table
    $sql = "CREATE TABLE IF NOT EXISTS documents (
        id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT(11) UNSIGNED NOT NULL,
        scholarship_id INT(11) UNSIGNED NULL,
        document_type VARCHAR(50) NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (scholarship_id) REFERENCES scholarships(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    mysqli_query($conn, $sql);
    
    // Add scholarship_id column to existing documents table if it doesn't exist
    $check_column = "SHOW COLUMNS FROM documents LIKE 'scholarship_id'";
    $column_result = mysqli_query($conn, $check_column);
    if (mysqli_num_rows($column_result) == 0) {
        $alter_sql = "ALTER TABLE documents ADD COLUMN scholarship_id INT(11) UNSIGNED NULL";
        mysqli_query($conn, $alter_sql);
        
        // Add foreign key constraint
        $fk_sql = "ALTER TABLE documents ADD CONSTRAINT fk_documents_scholarship 
                   FOREIGN KEY (scholarship_id) REFERENCES scholarships(id) ON DELETE CASCADE";
        mysqli_query($conn, $fk_sql);
    }
    
    // Scholarships table
    $sql = "CREATE TABLE IF NOT EXISTS admin_users (
        id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        id_number VARCHAR(20) NOT NULL UNIQUE,
        phone VARCHAR(20) NOT NULL,
        role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
        status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    mysqli_query($conn, $sql);
    
    // Check if admin user exists, if not create one
    $admin_check = mysqli_query($conn, "SELECT * FROM users WHERE role = 'admin' LIMIT 1");
    
    if (mysqli_num_rows($admin_check) == 0) {
        // Create default admin user
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (name, email, password, phone, role) 
                VALUES ('Admin User', 'admin@slfs.co.ke', '$admin_password', '+254700000000', 'admin')";
        mysqli_query($conn, $sql);
    }
    // Since we're using a single users table with role column, we don't need to create separate admin users
    // The admin user is already created in the users table when checking for admin role
    
    // Scholarships table
    $sql = "CREATE TABLE IF NOT EXISTS scholarships (
        id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT(11) UNSIGNED NOT NULL,
        scholarship_amount DECIMAL(10,2) NOT NULL,
        purpose TEXT NOT NULL,
        guarantor_name VARCHAR(255) NOT NULL,
        guarantor_phone VARCHAR(20) NOT NULL,
        guarantor_email VARCHAR(255) NOT NULL,
        guarantor_relationship VARCHAR(100) NOT NULL,
        status ENUM('pending', 'approved', 'rejected', 'disbursed', 'active', 'completed') NOT NULL DEFAULT 'pending',
        admin_remarks TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    mysqli_query($conn, $sql);
    
    // Enquiries table
    $sql = "CREATE TABLE IF NOT EXISTS enquiries (
        id INT(11) NOT NULL AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('pending', 'responded') NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    mysqli_query($conn, $sql);
    
    // Pages table
    $sql = "CREATE TABLE IF NOT EXISTS pages (
        id INT(11) NOT NULL AUTO_INCREMENT,
        title VARCHAR(255) NOT NULL,
        slug VARCHAR(255) NOT NULL,
        content TEXT NOT NULL,
        status ENUM('published', 'draft') NOT NULL DEFAULT 'published',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY slug (slug)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    mysqli_query($conn, $sql);
}

// Create database tables
// createDatabaseTables(); // DISABLED - This was deleting user data on every page load

// Debug function to help troubleshoot
if (!function_exists('debug')) {
    function debug($data, $die = false) {
        echo '<pre>';
        print_r($data);
        echo '</pre>';
        if ($die) die();
    }
}

// Function to check if a URL exists (file exists)
if (!function_exists('urlExists')) {
    function urlExists($url) {
        $file = $_SERVER['DOCUMENT_ROOT'] . $url;
        return file_exists($file);
    }
}

// Add navigation menu items based on user type
if (!function_exists('getNavMenuItems')) {
    function getNavMenuItems() {
        $menu = [
            'Home' => '/slfs/index.php',
            'About Us' => '/slfs/about.php',
            'Loan Calculator' => '/slfs/calculator.php',
            'Contact Us' => '/slfs/contact.php'
        ];
        
        if (isLoggedIn()) {
            if (isAdmin()) {
                $menu['Admin Panel'] = '/slfs/admin/dashboard.php';
            } elseif (isCommittee()) {
                $menu['Committee Panel'] = '/slfs/committee/dashboard.php';
                $menu['Loan Requests'] = '/slfs/committee/loan-requests.php';
            } else {
                $menu['My Loans'] = '/slfs/student/my-loans.php';
                $menu['Apply for Loan'] = '/slfs/student/apply.php';
            }
            
            $menu['Logout'] = '/slfs/logout.php';
        } else {
            $menu['Login'] = '/slfs/login.php';
            $menu['Register'] = '/slfs/register.php';
        }
        
        return $menu;
    }
}
?>