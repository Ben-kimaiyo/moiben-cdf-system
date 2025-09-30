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

// Check if scholarship ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = "Invalid scholarship ID.";
    $_SESSION['message_type'] = "danger";
    redirectTo('scholarships.php');
}

$scholarship_id = sanitizeInput($_GET['id']);

// Check if the scholarship belongs to the current user and is in pending status
$scholarship_sql = "SELECT * FROM scholarships WHERE id = $scholarship_id AND user_id = $user_id";
$scholarship_result = mysqli_query($conn, $scholarship_sql);

if (mysqli_num_rows($scholarship_result) == 0) {
    $_SESSION['message'] = "Scholarship not found or you don't have permission to edit it.";
    $_SESSION['message_type'] = "danger";
    redirectTo('scholarships.php');
}

$scholarship = mysqli_fetch_assoc($scholarship_result);

// Check if scholarship is in pending status
if ($scholarship['status'] !== 'pending') {
    $_SESSION['message'] = "Only pending scholarships can be edited.";
    $_SESSION['message_type'] = "warning";
    redirectTo('scholarships.php');
}

// Get guarantor information
$guarantor_sql = "SELECT * FROM guarantors WHERE scholarship_id = $scholarship_id";
$guarantor_result = mysqli_query($conn, $guarantor_sql);
$guarantor = mysqli_fetch_assoc($guarantor_result);

// Get documents
$documents_sql = "SELECT * FROM documents WHERE loan_id = $loan_id";
$documents_result = mysqli_query($conn, $documents_sql);
$documents = [];
while ($doc = mysqli_fetch_assoc($documents_result)) {
    $documents[$doc['document_type']] = $doc;
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if cancel button was clicked
    if (isset($_POST['cancel_loan'])) {
        // Update loan status to cancelled
        $cancel_sql = "UPDATE loans SET status = 'cancelled' WHERE id = $loan_id AND user_id = $user_id";
        
        if (mysqli_query($conn, $cancel_sql)) {
            $_SESSION['message'] = "Loan application has been cancelled successfully.";
            $_SESSION['message_type'] = "success";
            redirectTo('loans.php');
        } else {
            $_SESSION['message'] = "Error cancelling loan application: " . mysqli_error($conn);
            $_SESSION['message_type'] = "danger";
        }
    } else {
        // Get form data
        $loan_amount = sanitizeInput($_POST['loan_amount']);
        $purpose = sanitizeInput($_POST['purpose']);
        if ($purpose == 'Other' && isset($_POST['other_purpose'])) {
            $purpose = sanitizeInput($_POST['other_purpose']);
        }
        $repayment_period = sanitizeInput($_POST['repayment_period']);
        $guarantor_name = sanitizeInput($_POST['guarantor_name']);
        $guarantor_phone = sanitizeInput($_POST['guarantor_phone']);
        $guarantor_email = sanitizeInput($_POST['guarantor_email']);
        $guarantor_relationship = sanitizeInput($_POST['guarantor_relationship']);
        
        // Validate input
        $errors = [];
        
        // Check if user has existing debt over KES 20,000
        $debt_sql = "SELECT SUM(loan_amount) as total_debt FROM loans 
                    WHERE user_id = $user_id 
                    AND status IN ('approved', 'disbursed', 'repaying')
                    AND id != $loan_id";
        $debt_result = mysqli_query($conn, $debt_sql);
        $debt_data = mysqli_fetch_assoc($debt_result);
        $existing_debt = $debt_data['total_debt'] ? $debt_data['total_debt'] : 0;
        
        if ($existing_debt > 20000) {
            $errors[] = "You have an existing debt of " . formatCurrency($existing_debt) . ". Maximum allowed debt is " . formatCurrency(20000) . " to qualify for a loan.";
        }
        
        if (empty($loan_amount) || !is_numeric($loan_amount) || $loan_amount <= 0) {
            $errors[] = "Please enter a valid loan amount";
        }
        
        // Check if loan amount exceeds maximum allowed
        if (!defined('MAX_LOAN_AMOUNT')) {
            define('MAX_LOAN_AMOUNT', 100000);
        }
        
        if ($loan_amount > MAX_LOAN_AMOUNT) {
            $errors[] = "Maximum loan amount allowed is " . formatCurrency(MAX_LOAN_AMOUNT);
        }
        
        if (empty($purpose)) {
            $errors[] = "Please specify the purpose of the loan";
        }
        
        if (empty($repayment_period) || !is_numeric($repayment_period)) {
            $errors[] = "Please select a valid repayment period";
        }
        
        if (empty($guarantor_name)) {
            $errors[] = "Guarantor name is required";
        }
        
        if (empty($guarantor_phone)) {
            $errors[] = "Guarantor phone number is required";
        }
        
        if (empty($guarantor_email) || !filter_var($guarantor_email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid guarantor email";
        }
        
        if (empty($guarantor_relationship)) {
            $errors[] = "Please specify your relationship with the guarantor";
        }
        
        // Process document uploads if provided
        $target_dir = "../uploads/documents/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        // ID document
        $id_document = "";
        if (isset($_FILES["id_document"]) && $_FILES["id_document"]["error"] == 0) {
            $id_document = $user_id . "_id_" . time() . "_" . basename($_FILES["id_document"]["name"]);
            $target_file = $target_dir . $id_document;
            
            // Check file size (5MB max)
            if ($_FILES["id_document"]["size"] > 5000000) {
                $errors[] = "ID document file is too large. Maximum size is 5MB.";
            }
            
            // Allow certain file formats
            $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
            if ($file_type != "pdf" && $file_type != "jpg" && $file_type != "jpeg" && $file_type != "png") {
                $errors[] = "Only PDF, JPG, JPEG, PNG files are allowed for ID document.";
            }
            
            if (empty($errors)) {
                if (!move_uploaded_file($_FILES["id_document"]["tmp_name"], $target_file)) {
                    $errors[] = "There was an error uploading your ID document.";
                }
            }
        }
        
        // Fee structure document
        $fee_structure = "";
        if (isset($_FILES["fee_structure"]) && $_FILES["fee_structure"]["error"] == 0) {
            $fee_structure = $user_id . "_fee_" . time() . "_" . basename($_FILES["fee_structure"]["name"]);
            $target_file = $target_dir . $fee_structure;
            
            // Check file size (5MB max)
            if ($_FILES["fee_structure"]["size"] > 5000000) {
                $errors[] = "Fee structure file is too large. Maximum size is 5MB.";
            }
            
            // Allow certain file formats
            $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
            if ($file_type != "pdf" && $file_type != "jpg" && $file_type != "jpeg" && $file_type != "png") {
                $errors[] = "Only PDF, JPG, JPEG, PNG files are allowed for fee structure.";
            }
            
            if (empty($errors)) {
                if (!move_uploaded_file($_FILES["fee_structure"]["tmp_name"], $target_file)) {
                    $errors[] = "There was an error uploading your fee structure.";
                }
            }
        }
        
        // If no errors, update loan application
        if (empty($errors)) {
            // Start transaction
            mysqli_begin_transaction($conn);
            
            try {
                // Calculate interest rate (e.g., 10% per annum)
                $interest_rate = 10;
                
                // Calculate total repayment amount
                $interest_amount = ($loan_amount * $interest_rate * $repayment_period) / 100;
                $total_repayment = $loan_amount + $interest_amount;
                
                // Calculate monthly repayment
                $monthly_repayment = $total_repayment / ($repayment_period * 12);
                
                // Update loan in database
                $sql = "UPDATE loans SET 
                        loan_amount = $loan_amount, 
                        purpose = '$purpose', 
                        repayment_period = $repayment_period, 
                        interest_rate = $interest_rate, 
                        total_payment = $total_repayment, 
                        monthly_payment = $monthly_repayment,
                        application_date = NOW()
                        WHERE id = $loan_id AND user_id = $user_id";
                
                if (mysqli_query($conn, $sql)) {
                    // Update guarantor information
                    $sql = "UPDATE guarantors SET 
                            full_name = '$guarantor_name', 
                            relationship = '$guarantor_relationship', 
                            phone = '$guarantor_phone', 
                            email = '$guarantor_email'
                            WHERE loan_id = $loan_id";
                    mysqli_query($conn, $sql);
                    
                    // Update documents if new ones were uploaded
                    if (!empty($id_document)) {
                        if (isset($documents['ID Document'])) {
                            $sql = "UPDATE documents SET 
                                    file_name = '$id_document', 
                                    file_path = 'uploads/documents/$id_document'
                                    WHERE id = " . $documents['ID Document']['id'];
                        } else {
                            $sql = "INSERT INTO documents (user_id, loan_id, document_type, file_name, file_path) 
                                    VALUES ($user_id, $loan_id, 'ID Document', '$id_document', 'uploads/documents/$id_document')";
                        }
                        mysqli_query($conn, $sql);
                    }
                    
                    if (!empty($fee_structure)) {
                        if (isset($documents['Fee Structure'])) {
                            $sql = "UPDATE documents SET 
                                    file_name = '$fee_structure', 
                                    file_path = 'uploads/documents/$fee_structure'
                                    WHERE id = " . $documents['Fee Structure']['id'];
                        } else {
                            $sql = "INSERT INTO documents (user_id, loan_id, document_type, file_name, file_path) 
                                    VALUES ($user_id, $loan_id, 'Fee Structure', '$fee_structure', 'uploads/documents/$fee_structure')";
                        }
                        mysqli_query($conn, $sql);
                    }
                    
                    // Commit transaction
                    mysqli_commit($conn);
                    
                    // Set success message
                    $_SESSION['message'] = "Loan application updated successfully!";
                    $_SESSION['message_type'] = "success";
                    
                    // Redirect to loans page
                    redirectTo('loans.php');
                } else {
                    throw new Exception(mysqli_error($conn));
                }
            } catch (Exception $e) {
                // Rollback transaction on error
                mysqli_rollback($conn);
                $errors[] = "Error: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Loan Application - <?php echo SITE_NAME; ?></title>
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

        .btn-accent {
            background-color: var(--accent-color);
        }

        .btn-accent:hover {
            background-color: #ea580c; /* Darker orange */
        }

        .btn-danger {
            background-color: var(--danger-color);
        }

        .btn-danger:hover {
            background-color: #b91c1c; /* Darker red */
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

        /* Dashboard Layout */
        .dashboard-container {
            display: flex;
            min-height: calc(100vh - 140px);
        }
        
        .sidebar {
            width: 250px;
            background-color: white;
            border-right: 1px solid #e2e8f0;
            padding: 20px 0;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--text-color);
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover, 
        .sidebar-menu a.active {
            background-color: #f1f5f9;
            color: var(--primary-color);
            border-left: 3px solid var(--primary-color);
        }
        
        .sidebar-menu a i {
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        .main-content {
            flex: 1;
            padding: 30px;
            background-color: #f8fafc;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-title {
            font-size: 1.8rem;
            color: var(--dark-color);
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 15px;
        }
        
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .user-info {
            flex: 1;
        }
        
        .user-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .user-email {
            color: #64748b;
            font-size: 0.9rem;
        }
        
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-color);
            cursor: pointer;
        }

        /* Form Styles */
        .form-card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .form-section {
            margin-bottom: 30px;
        }
        
        .form-section-title {
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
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
        
        .form-text {
            font-size: 0.875rem;
            color: #64748b;
            margin-top: 5px;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
        }
        
        .form-col {
            flex: 1;
        }
        
        .alert {
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
        }
        
        .alert-danger {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        
        .alert-success {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        
        .alert-warning {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        
        .file-upload {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        
        .file-upload-label {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px 15px;
            background-color: #f1f5f9;
            border: 1px dashed #cbd5e1;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .file-upload-label:hover {
            background-color: #e2e8f0;
        }
        
        .file-upload-label i {
            margin-right: 10px;
            font-size: 1.2rem;
            color: var(--secondary-color);
        }
        
        .file-upload input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-name {
            margin-top: 8px;
            font-size: 0.875rem;
            color: #64748b;
        }

        .current-file {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            padding: 8px 12px;
            background-color: #f8fafc;
            border-radius: var(--border-radius);
            border: 1px solid #e2e8f0;
        }
        
        .current-file i {
            margin-right: 10px;
            color: var(--secondary-color);
        }
        
        .current-file-name {
            flex: 1;
            font-size: 0.875rem;
        }
        
        .action-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }
        
        .action-buttons-left {
            display: flex;
            gap: 10px;
        }
        
        .action-buttons-right {
            display: flex;
            gap: 10px;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 30px;
            width: 90%;
            max-width: 500px;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-title {
            font-size: 1.5rem;
            color: var(--dark-color);
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #64748b;
            cursor: pointer;
        }
        
        .modal-body {
            margin-bottom: 20px;
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        /* Footer */
        footer {
            background-color: var(--dark-color);
            color: white;
            padding: 20px 0;
            margin-top: 60px;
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
            
            .dashboard-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                border-right: none;
                border-bottom: 1px solid #e2e8f0;
                padding: 10px 0;
                display: none;
            }
            
            .sidebar.show {
                display: block;
            }
            
            .mobile-menu-toggle {
                display: block;
                margin-bottom: 20px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 10px;
            }
            
            .action-buttons-left,
            .action-buttons-right {
                width: 100%;
            }
            
            .action-buttons-left .btn,
            .action-buttons-right .btn {
                width: 100%;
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
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="apply.php"><i class="fas fa-hand-holding-usd"></i> Apply for Loan</a></li>
                <li><a href="loans.php" class="active"><i class="fas fa-money-check-alt"></i> My Loans</a></li>
                <li><a href="repayments.php"><i class="fas fa-receipt"></i> Repayments</a></li>
                <li><a href="documents.php"><i class="fas fa-file-alt"></i> Documents</a></li>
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
                <h2 class="page-title">Edit Loan Application</h2>
                <a href="loans.php" class="btn">Back to Loans</a>
            </div>
            
            <?php if (isset($errors) && !empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul style="margin-bottom: 0; padding-left: 20px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php displayMessage(); ?>
            
            <form method="post" action="edit-loan.php?id=<?php echo $loan_id; ?>" enctype="multipart/form-data">
                <div class="form-card">
                    <div class="form-section">
                        <h3 class="form-section-title">Loan Details</h3>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="loan_amount">Loan Amount (<?php echo CURRENCY; ?>)</label>
                                    <input type="number" id="loan_amount" name="loan_amount" class="form-control" min="1000" max="<?php echo defined('MAX_LOAN_AMOUNT') ? MAX_LOAN_AMOUNT : 100000; ?>" step="500" value="<?php echo $loan['loan_amount']; ?>" required>
                                    <div class="form-text">Minimum: <?php echo formatCurrency(1000); ?>, Maximum: <?php echo formatCurrency(defined('MAX_LOAN_AMOUNT') ? MAX_LOAN_AMOUNT : 100000); ?></div>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="repayment_period">Repayment Period (Years)</label>
                                    <select id="repayment_period" name="repayment_period" class="form-control" required>
                                        <option value="1" <?php echo $loan['repayment_period'] == 1 ? 'selected' : ''; ?>>1 Year</option>
                                        <option value="2" <?php echo $loan['repayment_period'] == 2 ? 'selected' : ''; ?>>2 Years</option>
                                        <option value="3" <?php echo $loan['repayment_period'] == 3 ? 'selected' : ''; ?>>3 Years</option>
                                        <option value="4" <?php echo $loan['repayment_period'] == 4 ? 'selected' : ''; ?>>4 Years</option>
                                        <option value="5" <?php echo $loan['repayment_period'] == 5 ? 'selected' : ''; ?>>5 Years</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="purpose">Purpose of Loan</label>
                            <select id="purpose" name="purpose" class="form-control" required>
                                <option value="" disabled>Select purpose</option>
                                <option value="Tuition Fees" <?php echo $loan['purpose'] == 'Tuition Fees' ? 'selected' : ''; ?>>Tuition Fees</option>
                                <option value="Accommodation" <?php echo $loan['purpose'] == 'Accommodation' ? 'selected' : ''; ?>>Accommodation</option>
                                <option value="Books and Supplies" <?php echo $loan['purpose'] == 'Books and Supplies' ? 'selected' : ''; ?>>Books and Supplies</option>
                                <option value="Living Expenses" <?php echo $loan['purpose'] == 'Living Expenses' ? 'selected' : ''; ?>>Living Expenses</option>
                                <option value="Other" <?php echo !in_array($loan['purpose'], ['Tuition Fees', 'Accommodation', 'Books and Supplies', 'Living Expenses']) ? 'selected' : ''; ?>>Other (Please specify)</option>
                            </select>
                        </div>
                        
                        <div class="form-group" id="other_purpose_group" style="display: <?php echo !in_array($loan['purpose'], ['Tuition Fees', 'Accommodation', 'Books and Supplies', 'Living Expenses']) ? 'block' : 'none'; ?>;">
                            <label for="other_purpose">Specify Other Purpose</label>
                            <input type="text" id="other_purpose" name="other_purpose" class="form-control" value="<?php echo !in_array($loan['purpose'], ['Tuition Fees', 'Accommodation', 'Books and Supplies', 'Living Expenses']) ? $loan['purpose'] : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3 class="form-section-title">Guarantor Information</h3>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="guarantor_name">Guarantor Full Name</label>
                                    <input type="text" id="guarantor_name" name="guarantor_name" class="form-control" value="<?php echo $guarantor['full_name']; ?>" required>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="guarantor_relationship">Relationship to Guarantor</label>
                                    <select id="guarantor_relationship" name="guarantor_relationship" class="form-control" required>
                                        <option value="" disabled>Select relationship</option>
                                        <option value="Parent" <?php echo $guarantor['relationship'] == 'Parent' ? 'selected' : ''; ?>>Parent</option>
                                        <option value="Guardian" <?php echo $guarantor['relationship'] == 'Guardian' ? 'selected' : ''; ?>>Guardian</option>
                                        <option value="Sibling" <?php echo $guarantor['relationship'] == 'Sibling' ? 'selected' : ''; ?>>Sibling</option>
                                        <option value="Relative" <?php echo $guarantor['relationship'] == 'Relative' ? 'selected' : ''; ?>>Relative</option>
                                        <option value="Employer" <?php echo $guarantor['relationship'] == 'Employer' ? 'selected' : ''; ?>>Employer</option>
                                        <option value="Other" <?php echo $guarantor['relationship'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="guarantor_phone">Guarantor Phone Number</label>
                                    <input type="tel" id="guarantor_phone" name="guarantor_phone" class="form-control" value="<?php echo $guarantor['phone']; ?>" required>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="guarantor_email">Guarantor Email</label>
                                    <input type="email" id="guarantor_email" name="guarantor_email" class="form-control" value="<?php echo $guarantor['email']; ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3 class="form-section-title">Required Documents</h3>
                        
                        <div class="form-group">
                            <label for="id_document">National ID / Passport (PDF, JPG, PNG)</label>
                            <?php if (isset($documents['ID Document'])): ?>
                                <div class="current-file">
                                    <i class="fas fa-file-alt"></i>
                                    <div class="current-file-name"><?php echo $documents['ID Document']['file_name']; ?></div>
                                </div>
                            <?php endif; ?>
                            <div class="file-upload">
                                <label for="id_document" class="file-upload-label">
                                    <i class="fas fa-upload"></i> Choose New File (Optional)
                                </label>
                                <input type="file" id="id_document" name="id_document" accept=".pdf,.jpg,.jpeg,.png">
                                <div class="file-name" id="id_document_name">No file chosen</div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="fee_structure">Fee Structure / Invoice (PDF, JPG, PNG)</label>
                            <?php if (isset($documents['Fee Structure'])): ?>
                                <div class="current-file">
                                    <i class="fas fa-file-alt"></i>
                                    <div class="current-file-name"><?php echo $documents['Fee Structure']['file_name']; ?></div>
                                </div>
                            <?php endif; ?>
                            <div class="file-upload">
                                <label for="fee_structure" class="file-upload-label">
                                    <i class="fas fa-upload"></i> Choose New File (Optional)
                                </label>
                                <input type="file" id="fee_structure" name="fee_structure" accept=".pdf,.jpg,.jpeg,.png">
                                <div class="file-name" id="fee_structure_name">No file chosen</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <div class="action-buttons-left">
                            <button type="submit" class="btn btn-primary">Update Application</button>
                            <a href="loans.php" class="btn">Cancel</a>
                        </div>
                        <div class="action-buttons-right">
                            <button type="button" id="cancel_loan_btn" class="btn btn-danger">Cancel Application</button>
                        </div>
                    </div>
                </div>
            </form>
            
            <!-- Cancel Loan Confirmation Modal -->
            <div id="cancel_loan_modal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3 class="modal-title">Cancel Loan Application</h3>
                        <button type="button" class="modal-close" id="modal_close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to cancel this loan application? This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn" id="modal_cancel">No, Keep Application</button>
                        <form method="post" action="edit-loan.php?id=<?php echo $loan_id; ?>">
                            <input type="hidden" name="cancel_loan" value="1">
                            <button type="submit" class="btn btn-danger">Yes, Cancel Application</button>
                        </form>
                    </div>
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

    <!-- JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile menu toggle for main navigation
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
            
            // Dashboard sidebar toggle
            const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
            const sidebar = document.getElementById('sidebar');
            
            mobileMenuToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
            
            // Show/hide other purpose field
            const purposeSelect = document.getElementById('purpose');
            const otherPurposeGroup = document.getElementById('other_purpose_group');
            
            purposeSelect.addEventListener('change', function() {
                if (this.value === 'Other') {
                    otherPurposeGroup.style.display = 'block';
                } else {
                    otherPurposeGroup.style.display = 'none';
                }
            });
            
            // Display file names when selected
            const idDocument = document.getElementById('id_document');
            const idDocumentName = document.getElementById('id_document_name');
            
            idDocument.addEventListener('change', function() {
                if (this.files.length > 0) {
                    idDocumentName.textContent = this.files[0].name;
                } else {
                    idDocumentName.textContent = 'No file chosen';
                }
            });
            
            const feeStructure = document.getElementById('fee_structure');
            const feeStructureName = document.getElementById('fee_structure_name');
            
            feeStructure.addEventListener('change', function() {
                if (this.files.length > 0) {
                    feeStructureName.textContent = this.files[0].name;
                } else {
                    feeStructureName.textContent = 'No file chosen';
                }
            });
            
            // Cancel loan modal
            const cancelLoanBtn = document.getElementById('cancel_loan_btn');
            const cancelLoanModal = document.getElementById('cancel_loan_modal');
            const modalClose = document.getElementById('modal_close');
            const modalCancel = document.getElementById('modal_cancel');
            
            cancelLoanBtn.addEventListener('click', function() {
                cancelLoanModal.style.display = 'flex';
            });
            
            modalClose.addEventListener('click', function() {
                cancelLoanModal.style.display = 'none';
            });
            
            modalCancel.addEventListener('click', function() {
                cancelLoanModal.style.display = 'none';
            });
            
            // Close modal when clicking outside
            window.addEventListener('click', function(event) {
                if (event.target === cancelLoanModal) {
                    cancelLoanModal.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>

