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

if (!$result || mysqli_num_rows($result) === 0) {
    die("Error: User not found in database. Please contact support. SQL Error: " . mysqli_error($conn));
}

$user = mysqli_fetch_assoc($result);

// Check if user has existing debt over KES 200,000
// Include pending scholarships in the calculation to prevent users from exceeding the limit
$debt_sql = "SELECT SUM(scholarship_amount) as total_debt FROM scholarships 
             WHERE user_id = $user_id 
             AND status IN ('pending', 'approved', 'disbursed', 'active')";
$debt_result = mysqli_query($conn, $debt_sql);
$debt_data = mysqli_fetch_assoc($debt_result);
$existing_debt = $debt_data['total_debt'] ? $debt_data['total_debt'] : 0;

// Check if user has any pending scholarship applications
$pending_scholarship_sql = "SELECT COUNT(*) as count FROM scholarships 
                     WHERE user_id = $user_id 
                     AND status = 'pending'";
$pending_scholarship_result = mysqli_query($conn, $pending_scholarship_sql);
$pending_scholarship_data = mysqli_fetch_assoc($pending_scholarship_result);
$has_pending_scholarship = $pending_scholarship_data['count'] > 0;

// No need to check for pending repayments since this is a scholarship system
$has_pending_repayment = false;

// Note: Each scholarship application requires its own documents
// Documents are no longer shared between applications
$has_previous_docs = false; // Not used anymore since each application is independent

// Define maximum scholarship amount only if not already defined
if (!defined('MAX_SCHOLARSHIP_AMOUNT')) {
    define('MAX_SCHOLARSHIP_AMOUNT', 100000);
}

// Process scholarship application form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $scholarship_amount = sanitizeInput($_POST['scholarship_amount']);
    $purpose = sanitizeInput($_POST['purpose']);
    if ($purpose == 'Other' && isset($_POST['other_purpose'])) {
        $purpose = sanitizeInput($_POST['other_purpose']);
    }
    $guarantor_name = sanitizeInput($_POST['guarantor_name']);
    $guarantor_phone = sanitizeInput($_POST['guarantor_phone']);
    $guarantor_email = sanitizeInput($_POST['guarantor_email']);
    $guarantor_relationship = sanitizeInput($_POST['guarantor_relationship']);
    
    // Validate input
    $errors = [];
    
// Check if user has existing scholarships over KES 200,000
if ($existing_debt > 200000) {
    $errors[] = "You have existing scholarship allocations of " . formatCurrency($existing_debt) . ". Maximum allowed allocation is " . formatCurrency(200000) . " to qualify for a new scholarship.";
    
    // No need to check for pending payments in scholarship system
}

// Check if user has a pending scholarship application
if ($has_pending_scholarship) {
    $errors[] = "You already have a pending scholarship application. You cannot apply for a new scholarship until your current application is processed.";
}

if (empty($scholarship_amount) || !is_numeric($scholarship_amount) || $scholarship_amount <= 0) {
    $errors[] = "Please enter a valid scholarship amount";
}

// Check if scholarship amount exceeds maximum allowed
if ($scholarship_amount > MAX_SCHOLARSHIP_AMOUNT) {
    $errors[] = "Maximum scholarship amount allowed is " . formatCurrency(MAX_SCHOLARSHIP_AMOUNT);
}    // Check if the new scholarship would push the user over the 200,000 limit
    if (($existing_debt + $scholarship_amount) > 200000) {
        $errors[] = "This scholarship would exceed your maximum allowed allocation of " . formatCurrency(200000) . ". You can apply for a maximum of " . formatCurrency(max(0, 200000 - $existing_debt)) . " at this time.";
    }
    
    if (empty($purpose)) {
        $errors[] = "Please specify the purpose of the scholarship";
    }
    
    
    if (empty($guarantor_name)) {
        $errors[] = "Guarantor name is required";
    }
    
    if (empty($guarantor_phone)) {
        $errors[] = "Guarantor phone number is required";
    }
    
    if (empty($guarantor_email)) {
        $errors[] = "Guarantor email is required";
    }
    
    if (empty($guarantor_relationship)) {
        $errors[] = "Guarantor relationship is required";
    }
    
    // Handle file uploads
    if (isset($_FILES)) {
        $upload_dir = '../uploads/scholarships/';
        
        // Create uploads directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $uploaded_files = [];
        $file_fields = ['id_copy', 'fee_structure', 'academic_transcripts', 'admission_letter'];
        
        foreach ($file_fields as $field) {
            if (isset($_FILES[$field]) && $_FILES[$field]['error'] == 0) {
                $file_tmp = $_FILES[$field]['tmp_name'];
                $file_name = $_FILES[$field]['name'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
                
                if (in_array($file_ext, $allowed_extensions)) {
                    $new_file_name = $field . '_' . $user_id . '_' . time() . '.' . $file_ext;
                    if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
                        $uploaded_files[$field] = $new_file_name;
                    } else {
                        $errors[] = "Failed to upload " . str_replace('_', ' ', $field) . ".";
                    }
                } else {
                    $errors[] = "Invalid file format for " . str_replace('_', ' ', $field) . ". Allowed formats: PDF, JPG, JPEG, PNG.";
                }
            } else {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . " is required.";
            }
        }
    }
    
    // If no errors, insert scholarship application
    if (empty($errors)) {
        $sql = "INSERT INTO scholarships (
                    user_id, scholarship_amount, purpose, 
                    guarantor_name, guarantor_phone, guarantor_email, guarantor_relationship,
                    status, created_at
                ) VALUES (
                    '$user_id', '$scholarship_amount', '$purpose',
                    '$guarantor_name', '$guarantor_phone', '$guarantor_email', '$guarantor_relationship',
                    'pending', NOW()
                )";
        
        if (mysqli_query($conn, $sql)) {
            $scholarship_id = mysqli_insert_id($conn);
            
            // Store uploaded files in documents table
            foreach ($uploaded_files as $doc_type => $file_path) {
                if (!empty($file_path)) {
                    $doc_sql = "INSERT INTO documents (user_id, document_type, file_name, file_path) 
                               VALUES ('$user_id', '$doc_type', '$file_path', '$file_path')";
                    mysqli_query($conn, $doc_sql);
                }
            }
            
            $_SESSION['message'] = "Scholarship application submitted successfully! Your application ID is: SCH$scholarship_id";
            $_SESSION['message_type'] = "success";
            redirectTo('scholarships.php');
        } else {
            $errors[] = "Error submitting application: " . mysqli_error($conn);
        }
    }
}

// Get user's allowed scholarship amount
$max_allowed = max(0, 200000 - $existing_debt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Scholarship - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ===== ENHANCED USER DASHBOARD STYLES ===== */
        :root {
            /* Enhanced Color Palette */
            --primary-color: #1e3a8a; /* Deep royal blue */
            --primary-light: #3b82f6; /* Lighter blue */
            --primary-dark: #1e40af; /* Darker blue */
            --secondary-color: #0ea5e9; /* Sky blue */
            --secondary-light: #38bdf8; /* Light sky blue */
            --accent-color: #f59e0b; /* Golden yellow */
            --accent-light: #fbbf24; /* Light golden */
            --success-color: #10b981; /* Emerald */
            --warning-color: #f59e0b; /* Amber */
            --danger-color: #ef4444; /* Red */
            --info-color: #06b6d4; /* Cyan */
            
            /* Neutral Colors */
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
            
            /* Text Colors */
            --text-primary: var(--gray-900);
            --text-secondary: var(--gray-700);
            --text-muted: var(--gray-500);
            --text-light: var(--gray-400);
            
            /* Background Colors */
            --bg-primary: var(--white);
            --bg-secondary: var(--gray-50);
            --bg-muted: var(--gray-100);
            
            /* Design System */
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
            
            /* Gradients */
            --gradient-primary: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            --gradient-secondary: linear-gradient(135deg, var(--secondary-color) 0%, var(--accent-color) 100%);
            --gradient-success: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
            --gradient-warning: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);
            --gradient-danger: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
            
            /* Transitions */
            --transition-fast: 0.15s ease-in-out;
            --transition-normal: 0.3s ease-in-out;
            --transition-slow: 0.5s ease-in-out;
            
            /* Typography */
            --font-family-sans: 'Inter', 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;
            --font-family-serif: 'Georgia', 'Times New Roman', serif;
            --font-family-mono: 'Fira Code', 'Monaco', 'Consolas', monospace;
            
            /* Font Weights */
            --font-weight-light: 300;
            --font-weight-normal: 400;
            --font-weight-medium: 500;
            --font-weight-semibold: 600;
            --font-weight-bold: 700;
            --font-weight-extrabold: 800;
            
            /* Font Sizes */
            --text-xs: 0.75rem; /* 12px */
            --text-sm: 0.875rem; /* 14px */
            --text-base: 1rem; /* 16px */
            --text-lg: 1.125rem; /* 18px */
            --text-xl: 1.25rem; /* 20px */
            --text-2xl: 1.5rem; /* 24px */
            --text-3xl: 1.875rem; /* 30px */
            --text-4xl: 2.25rem; /* 36px */
            --text-5xl: 3rem; /* 48px */
            --text-6xl: 3.75rem; /* 60px */
        }

        /* Enhanced Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        *:focus {
            outline: 2px solid var(--primary-color);
            outline-offset: 2px;
        }

        body {
            font-family: var(--font-family-sans);
            line-height: 1.6;
            color: var(--text-primary);
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--bg-secondary) 100%);
            min-height: 100vh;
            font-size: var(--text-base);
            font-weight: var(--font-weight-normal);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        /* Enhanced Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.875rem 2rem;
            background: var(--gradient-primary);
            color: var(--white);
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: var(--text-sm);
            font-weight: var(--font-weight-semibold);
            text-align: center;
            text-decoration: none;
            transition: all var(--transition-normal);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-xl);
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn:active {
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }

        .btn-primary {
            background: var(--gradient-primary);
            box-shadow: 0 4px 15px rgba(30, 58, 138, 0.3);
        }

        .btn-primary:hover {
            box-shadow: 0 8px 25px rgba(30, 58, 138, 0.4);
        }

        .btn-sm {
            padding: 0.625rem 1.5rem;
            font-size: var(--text-xs);
        }

        /* Enhanced Header with Glass Morphism */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            position: sticky;
            top: 0;
            z-index: 100;
            padding: 1rem 0;
            box-shadow: var(--shadow-lg);
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo h1 {
            font-size: var(--text-2xl);
            font-weight: var(--font-weight-bold);
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.025em;
        }

        nav ul {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            list-style: none;
        }

        nav ul li a {
            color: var(--text-secondary);
            font-weight: var(--font-weight-medium);
            font-size: var(--text-sm);
            padding: 0.75rem 1.25rem;
            border-radius: var(--border-radius);
            text-decoration: none;
            position: relative;
            transition: all var(--transition-normal);
            border: 1px solid transparent;
        }

        nav ul li a::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-primary);
            border-radius: var(--border-radius);
            opacity: 0;
            transition: opacity var(--transition-normal);
            z-index: -1;
        }

        nav ul li a:hover,
        nav ul li a.active {
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        nav ul li a:hover::before,
        nav ul li a.active::before {
            opacity: 1;
        }

        .mobile-menu-btn {
            display: none;
            background: var(--gradient-primary);
            border: none;
            padding: 0.75rem;
            border-radius: var(--border-radius);
            color: var(--white);
            font-size: var(--text-lg);
            cursor: pointer;
            transition: all var(--transition-normal);
            box-shadow: var(--shadow-md);
        }

        .mobile-menu-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Enhanced Dashboard Layout */
        .dashboard-container {
            display: flex;
            min-height: calc(100vh - 90px);
            position: relative;
        }
        
        .sidebar {
            width: 280px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--shadow-lg);
            position: fixed;
            top: 90px;
            left: 0;
            height: calc(100vh - 90px);
            overflow-y: auto;
            z-index: 50;
            transition: all var(--transition-normal);
        }
        
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: var(--gray-300);
            border-radius: 3px;
        }
        
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: var(--gray-400);
        }
        
        .user-profile {
            padding: 1.25rem 1rem;
            border-bottom: 1px solid var(--gray-200);
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: var(--white);
            position: relative;
            overflow: hidden;
        }
        
        .user-profile::before {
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
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            overflow: hidden;
            margin: 0 auto 0.75rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
            box-shadow: var(--shadow-lg);
            position: relative;
            z-index: 1;
        }
        
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .user-info {
            text-align: center;
            position: relative;
            z-index: 1;
        }
        
        .user-name {
            font-size: var(--text-base);
            font-weight: var(--font-weight-bold);
            margin-bottom: 0.125rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .user-email {
            font-size: var(--text-xs);
            opacity: 0.9;
            font-weight: var(--font-weight-medium);
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 1rem 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 0.25rem;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: var(--text-secondary);
            font-weight: var(--font-weight-medium);
            font-size: var(--text-sm);
            text-decoration: none;
            transition: all var(--transition-normal);
            position: relative;
            border-left: 3px solid transparent;
        }
        
        .sidebar-menu a::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            opacity: 0;
            transition: opacity var(--transition-normal);
            z-index: -1;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            color: var(--white);
            border-left-color: var(--accent-color);
            transform: translateX(5px);
        }
        
        .sidebar-menu a:hover::before,
        .sidebar-menu a.active::before {
            opacity: 1;
        }
        
        .sidebar-menu a i {
            margin-right: 1rem;
            font-size: var(--text-lg);
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 2rem;
            background: var(--bg-secondary);
            min-height: calc(100vh - 90px);
            overflow-x: hidden;
        }
        
        .mobile-menu-toggle {
            display: none;
            background: var(--gradient-primary);
            color: var(--white);
            border: none;
            padding: 0.75rem 1rem;
            border-radius: var(--border-radius);
            font-size: var(--text-sm);
            font-weight: var(--font-weight-medium);
            cursor: pointer;
            margin-bottom: 1.5rem;
            transition: all var(--transition-normal);
            box-shadow: var(--shadow-md);
        }
        
        .mobile-menu-toggle:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
        }
        
        .page-title {
            font-size: var(--text-3xl);
            font-weight: var(--font-weight-bold);
            color: var(--text-primary);
            letter-spacing: -0.025em;
        }

        /* Form Styles */
        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-xl);
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .form-section {
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: var(--text-xl);
            font-weight: var(--font-weight-bold);
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--gray-100);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: var(--font-weight-semibold);
            color: var(--text-primary);
            font-size: var(--text-sm);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--border-radius);
            font-size: var(--text-base);
            font-family: inherit;
            transition: all var(--transition-normal);
            background: var(--white);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.1);
            outline: none;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }

        .required {
            color: var(--danger-color);
        }

        /* File Upload Styles */
        .file-upload {
            border: 2px dashed var(--gray-300);
            border-radius: var(--border-radius);
            padding: 2rem;
            text-align: center;
            background: var(--gray-50);
            transition: all var(--transition-normal);
            cursor: pointer;
        }

        .file-upload:hover {
            border-color: var(--primary-color);
            background: var(--bg-secondary);
        }

        .file-upload input[type="file"] {
            display: none;
        }

        .file-upload-label {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.875rem 1.5rem;
            background: var(--gradient-primary);
            color: var(--white);
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: var(--font-weight-semibold);
            font-size: var(--text-sm);
            transition: all var(--transition-normal);
            box-shadow: var(--shadow-md);
        }

        .file-upload-label:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .file-upload-text {
            margin-top: 1rem;
            color: var(--text-muted);
            font-size: var(--text-sm);
        }

        /* Alert Styles */
        .error-message {
            background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
            color: var(--white);
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
            box-shadow: var(--shadow-md);
        }

        .success-message {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
            color: var(--white);
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
            box-shadow: var(--shadow-md);
        }

        .alert-info {
            background: linear-gradient(135deg, var(--info-color) 0%, #0891b2 100%);
            color: var(--white);
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
            box-shadow: var(--shadow-md);
        }

        /* Enhanced Footer */
        footer {
            background: linear-gradient(135deg, var(--gray-900) 0%, var(--gray-800) 100%);
            color: var(--white);
            padding: 1.5rem 0;
            margin-top: auto;
            box-shadow: var(--shadow-lg);
        }

        footer .container {
            text-align: center;
        }

        footer p {
            font-size: var(--text-sm);
            opacity: 0.9;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header-container {
                padding: 0 1rem;
            }
            
            nav ul {
                position: fixed;
                top: 90px;
                left: 0;
                right: 0;
                background: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(20px);
                flex-direction: column;
                gap: 0;
                padding: 1rem 0;
                box-shadow: var(--shadow-lg);
                border-top: 1px solid var(--gray-200);
                transform: translateY(-100%);
                opacity: 0;
                visibility: hidden;
                transition: all var(--transition-normal);
                z-index: 999;
            }
            
            nav ul.show {
                transform: translateY(0);
                opacity: 1;
                visibility: visible;
            }
            
            nav ul li a {
                display: block;
                width: 100%;
                text-align: center;
                padding: 1rem;
                margin: 0;
                border-radius: 0;
                border-bottom: 1px solid var(--gray-100);
            }
            
            nav ul li:last-child a {
                border-bottom: none;
            }
            
            .mobile-menu-btn {
                display: block;
                position: absolute;
                top: 50%;
                right: 1rem;
                transform: translateY(-50%);
                z-index: 1001;
            }
            
            .dashboard-container {
                flex-direction: column;
            }
            
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
                border-right: none;
                border-bottom: 1px solid var(--gray-200);
                display: none;
            }
            
            .sidebar.show {
                display: block;
                animation: slideDown 0.3s ease-out;
            }
            
            .mobile-menu-toggle {
                display: block;
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .page-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 0.5rem;
            }
            
            .form-container {
                padding: 1rem;
            }
            
            .page-title {
                font-size: var(--text-2xl);
            }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-100%);
            }
            to {
                opacity: 1;
                transform: translateY(0);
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
                    <li><a href="../contact.php">Contact Us</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Dashboard Container -->
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="user-profile">
                <div class="user-avatar">
                    <img src="<?php echo !empty($user['profile_image']) ? '../uploads/profiles/' . $user['profile_image'] : 'https://via.placeholder.com/80x80/1e40af/ffffff?text=' . substr($user['full_name'], 0, 1); ?>" alt="Profile">
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo $user['full_name']; ?></div>
                    <div class="user-email"><?php echo $user['email']; ?></div>
                </div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="apply.php" class="active"><i class="fas fa-plus-circle"></i> Apply for Scholarship</a></li>
                <li><a href="scholarships.php"><i class="fas fa-list-ul"></i> My Applications</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> My Profile</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <button class="mobile-menu-toggle" id="mobile-menu-toggle">
                <i class="fas fa-bars"></i> Menu
            </button>

            <div class="page-header">
                <h1 class="page-title">Apply for Scholarship</h1>
                <a href="scholarships.php" class="btn btn-primary">
                    <i class="fas fa-list"></i> View Applications
                </a>
            </div>

            <!-- Error/Success Messages -->
            <?php if (!empty($errors)): ?>
                <div class="error-message">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['message'])): ?>
                <div class="<?php echo ($_SESSION['message_type'] == 'success') ? 'success-message' : 'error-message'; ?>">
                    <i class="fas fa-<?php echo ($_SESSION['message_type'] == 'success') ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $_SESSION['message']; ?>
                </div>
                <?php 
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
                ?>
            <?php endif; ?>

            <!-- Application Form -->
            <div class="form-container">
                <?php if ($has_pending_scholarship): ?>
                    <div class="alert-info">
                        <i class="fas fa-info-circle"></i>
                        You already have a pending scholarship application. You cannot apply for a new scholarship until your current application is processed.
                    </div>
                <?php elseif ($existing_debt > 200000): ?>
                    <div class="alert-info">
                        <i class="fas fa-info-circle"></i>
                        You have existing scholarship allocations of <?php echo formatCurrency($existing_debt); ?>. Maximum allowed allocation is <?php echo formatCurrency(200000); ?> to qualify for a new scholarship.
                    </div>
                <?php else: ?>
                    <form method="POST" enctype="multipart/form-data" id="scholarship-form">
                        <!-- Scholarship Details -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-graduation-cap"></i>
                                Scholarship Details
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="scholarship_amount">Scholarship Amount <span class="required">*</span></label>
                                    <input type="number" id="scholarship_amount" name="scholarship_amount" 
                                           min="1" max="<?php echo $max_allowed; ?>" 
                                           placeholder="Enter amount" required>
                                    <small style="color: var(--text-muted); font-size: var(--text-xs);">
                                        Maximum allowed: <?php echo formatCurrency($max_allowed); ?>
                                    </small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="purpose">Purpose <span class="required">*</span></label>
                                    <select id="purpose" name="purpose" required onchange="toggleOtherPurpose()">
                                        <option value="">Select purpose</option>
                                        <option value="School Fees">School Fees</option>
                                        <option value="Books and Supplies">Books and Supplies</option>
                                        <option value="Accommodation">Accommodation</option>
                                        <option value="Transport">Transport</option>
                                        <option value="Medical Expenses">Medical Expenses</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group" id="other-purpose-group" style="display: none;">
                                <label for="other_purpose">Specify Other Purpose <span class="required">*</span></label>
                                <textarea id="other_purpose" name="other_purpose" placeholder="Please specify the purpose"></textarea>
                            </div>
                        </div>

                        <!-- Guarantor Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-user-shield"></i>
                                Guarantor Information
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="guarantor_name">Guarantor Full Name <span class="required">*</span></label>
                                    <input type="text" id="guarantor_name" name="guarantor_name" placeholder="Enter full name" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="guarantor_phone">Guarantor Phone Number <span class="required">*</span></label>
                                    <input type="tel" id="guarantor_phone" name="guarantor_phone" placeholder="Enter phone number" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="guarantor_email">Guarantor Email <span class="required">*</span></label>
                                    <input type="email" id="guarantor_email" name="guarantor_email" placeholder="Enter email address" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="guarantor_relationship">Relationship <span class="required">*</span></label>
                                    <select id="guarantor_relationship" name="guarantor_relationship" required>
                                        <option value="">Select relationship</option>
                                        <option value="Parent">Parent</option>
                                        <option value="Guardian">Guardian</option>
                                        <option value="Relative">Relative</option>
                                        <option value="Friend">Friend</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Document Uploads -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-file-upload"></i>
                                Required Documents
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="id_copy">National ID/Passport Copy <span class="required">*</span></label>
                                    <div class="file-upload">
                                        <input type="file" id="id_copy" name="id_copy" accept=".pdf,.jpg,.jpeg,.png" required>
                                        <label for="id_copy" class="file-upload-label">
                                            <i class="fas fa-cloud-upload-alt"></i>
                                            Choose File
                                        </label>
                                        <div class="file-upload-text">
                                            Upload your National ID or Passport copy (PDF, JPG, PNG)
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="fee_structure">Fee Structure <span class="required">*</span></label>
                                    <div class="file-upload">
                                        <input type="file" id="fee_structure" name="fee_structure" accept=".pdf,.jpg,.jpeg,.png" required>
                                        <label for="fee_structure" class="file-upload-label">
                                            <i class="fas fa-cloud-upload-alt"></i>
                                            Choose File
                                        </label>
                                        <div class="file-upload-text">
                                            Upload your school fee structure (PDF, JPG, PNG)
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="academic_transcripts">Academic Transcripts <span class="required">*</span></label>
                                    <div class="file-upload">
                                        <input type="file" id="academic_transcripts" name="academic_transcripts" accept=".pdf,.jpg,.jpeg,.png" required>
                                        <label for="academic_transcripts" class="file-upload-label">
                                            <i class="fas fa-cloud-upload-alt"></i>
                                            Choose File
                                        </label>
                                        <div class="file-upload-text">
                                            Upload your academic transcripts (PDF, JPG, PNG)
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="admission_letter">Admission Letter <span class="required">*</span></label>
                                    <div class="file-upload">
                                        <input type="file" id="admission_letter" name="admission_letter" accept=".pdf,.jpg,.jpeg,.png" required>
                                        <label for="admission_letter" class="file-upload-label">
                                            <i class="fas fa-cloud-upload-alt"></i>
                                            Choose File
                                        </label>
                                        <div class="file-upload-text">
                                            Upload your admission letter (PDF, JPG, PNG)
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="form-section">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i>
                                Submit Application
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All Rights Reserved.</p>
        </div>
    </footer>

    <!-- Enhanced JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile menu functionality
            const mobileMenuBtn = document.getElementById('mobile-menu-btn');
            const mainNav = document.getElementById('main-nav');
            const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
            const sidebar = document.getElementById('sidebar');
            
            if (mobileMenuBtn && mainNav) {
                mobileMenuBtn.addEventListener('click', function() {
                    mainNav.classList.toggle('show');
                });
            }
            
            if (mobileMenuToggle && sidebar) {
                mobileMenuToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('show');
                });
            }
            
            // File upload feedback
            const fileInputs = document.querySelectorAll('input[type="file"]');
            fileInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const label = this.nextElementSibling;
                    const fileName = this.files[0] ? this.files[0].name : 'Choose File';
                    label.innerHTML = `<i class="fas fa-check-circle"></i> ${fileName}`;
                    label.style.background = 'var(--gradient-success)';
                });
            });
            
            // Form validation
            const form = document.getElementById('scholarship-form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
                    submitBtn.disabled = true;
                });
            }
        });
        
        function toggleOtherPurpose() {
            const purposeSelect = document.getElementById('purpose');
            const otherPurposeGroup = document.getElementById('other-purpose-group');
            const otherPurposeInput = document.getElementById('other_purpose');
            
            if (purposeSelect.value === 'Other') {
                otherPurposeGroup.style.display = 'block';
                otherPurposeInput.required = true;
            } else {
                otherPurposeGroup.style.display = 'none';
                otherPurposeInput.required = false;
                otherPurposeInput.value = '';
            }
        }
    </script>
</body>
</html>