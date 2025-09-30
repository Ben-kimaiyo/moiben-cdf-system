<?php
/**
 * Database Connection
 * 
 * This file handles the connection to the MySQL database for the Moiben CDF Scholarship System.
 * It establishes a secure connection and provides error handling.
 */

// Database configuration
define('DB_HOST', 'localhost');     // Database host (usually localhost)
define('DB_USER', 'root');          // Database username
define('DB_PASS', '');              // Database password
define('DB_NAME', 'moiben_cdf_db'); // Database name

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Check if database exists, create if it doesn't
$db_check = mysqli_query($conn, "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'");

if (mysqli_num_rows($db_check) == 0) {
    // Database doesn't exist, create it
    $create_db = "CREATE DATABASE " . DB_NAME;
    if (mysqli_query($conn, $create_db)) {
        // Select the newly created database
        mysqli_select_db($conn, DB_NAME);
        
        // Create necessary tables
        createTables($conn);
    } else {
        die("Error creating database: " . mysqli_error($conn));
    }
} else {
    // Database exists, select it
    mysqli_select_db($conn, DB_NAME);
}

// Set character set
mysqli_set_charset($conn, "utf8mb4");

/**
 * Create necessary tables for the system
 * 
 * @param mysqli $conn Database connection
 */
function createTables($conn) {
    // Users table
    $users_table = "CREATE TABLE users (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        id_number VARCHAR(50) NOT NULL UNIQUE,
        phone VARCHAR(20) NOT NULL,
        student_id VARCHAR(20) NOT NULL UNIQUE,
        institution VARCHAR(100) NOT NULL,
        course VARCHAR(100) NOT NULL,
        year_of_study VARCHAR(20) NOT NULL,
        profile_image VARCHAR(255) DEFAULT 'default.jpg',
        user_type ENUM('admin', 'student') DEFAULT 'student',
        status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    // Loans table
    $loans_table = "CREATE TABLE loans (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        user_id INT(11) NOT NULL,
        loan_amount DECIMAL(10,2) NOT NULL,
        interest_rate DECIMAL(5,2) NOT NULL,
        loan_term INT(11) NOT NULL,
        purpose VARCHAR(255) NOT NULL,
        repayment_method ENUM('monthly', 'quarterly', 'annually') DEFAULT 'monthly',
        status ENUM('pending', 'approved', 'rejected', 'disbursed', 'repaying', 'completed', 'defaulted') DEFAULT 'pending',
        application_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        approval_date TIMESTAMP NULL,
        disbursement_date TIMESTAMP NULL,
        completion_date TIMESTAMP NULL,
        admin_notes TEXT,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    // Repayments table
    $repayments_table = "CREATE TABLE repayments (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        loan_id INT(11) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        payment_method VARCHAR(50) NOT NULL,
        transaction_id VARCHAR(100),
        status ENUM('pending', 'completed', 'failed') DEFAULT 'completed',
        notes TEXT,
        FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE
    )";
    
    // Documents table
    $documents_table = "CREATE TABLE documents (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        user_id INT(11) NOT NULL,
        loan_id INT(11) NULL,
        document_type VARCHAR(50) NOT NULL,
        document_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE SET NULL
    )";
    
    // Messages table
    $messages_table = "CREATE TABLE messages (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        sender_id INT(11) NOT NULL,
        receiver_id INT(11) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    // Settings table
    $settings_table = "CREATE TABLE settings (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        setting_name VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    // Execute table creation queries
    mysqli_query($conn, $users_table);
    mysqli_query($conn, $loans_table);
    mysqli_query($conn, $repayments_table);
    mysqli_query($conn, $documents_table);
    mysqli_query($conn, $messages_table);
    mysqli_query($conn, $settings_table);
    
    // Insert default admin user
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $insert_admin = "INSERT INTO users (full_name, email, password, id_number, phone, student_id, institution, course, year_of_study, user_type) 
                    VALUES ('System Admin', 'admin@example.com', '$admin_password', 'ADMIN-001', '1234567890', 'ADMIN-001', 'System', 'Administration', 'N/A', 'admin')";
    mysqli_query($conn, $insert_admin);
    
    // Insert default settings
    $insert_settings = "INSERT INTO settings (setting_name, setting_value) VALUES 
                        ('site_name', 'Student Loan Funding System'),
                        ('site_email', 'info@studentloan.com'),
                        ('site_phone', '+1234567890'),
                        ('site_address', '123 Education Street, Learning City'),
                        ('default_interest_rate', '5.5'),
                        ('max_loan_amount', '50000'),
                        ('min_loan_amount', '1000'),
                        ('max_loan_term', '60'),
                        ('min_loan_term', '6')";
    mysqli_query($conn, $insert_settings);
}

// Function to close database connection
function closeConnection() {
    global $conn;
    mysqli_close($conn);
}

// Register shutdown function to close connection when script ends
register_shutdown_function('closeConnection');
?>