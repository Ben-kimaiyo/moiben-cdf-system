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

// Get guarantor information (stored in scholarships table)
// Guarantor data is already available in the $scholarship variable
$guarantor = [
    'guarantor_name' => $scholarship['guarantor_name'],
    'guarantor_phone' => $scholarship['guarantor_phone'], 
    'guarantor_email' => $scholarship['guarantor_email'],
    'guarantor_relationship' => $scholarship['guarantor_relationship']
];

// Get documents for this user (get most recent documents by type since documents table doesn't have scholarship_id)
$documents_sql = "SELECT d1.* FROM documents d1 
                 INNER JOIN (
                     SELECT document_type, MAX(uploaded_at) as max_date 
                     FROM documents 
                     WHERE user_id = $user_id 
                     GROUP BY document_type
                 ) d2 ON d1.document_type = d2.document_type AND d1.uploaded_at = d2.max_date
                 WHERE d1.user_id = $user_id";
$documents_result = mysqli_query($conn, $documents_sql);
$documents = [];
while ($doc = mysqli_fetch_assoc($documents_result)) {
    $documents[$doc['document_type']] = $doc;
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if cancel button was clicked
    if (isset($_POST['cancel_scholarship'])) {
        // Update scholarship status to cancelled
        $cancel_sql = "UPDATE scholarships SET status = 'cancelled' WHERE id = $scholarship_id AND user_id = $user_id";
        
        if (mysqli_query($conn, $cancel_sql)) {
            $_SESSION['message'] = "Scholarship application has been cancelled successfully.";
            $_SESSION['message_type'] = "success";
            redirectTo('scholarships.php');
        } else {
            $_SESSION['message'] = "Error cancelling scholarship application: " . mysqli_error($conn);
            $_SESSION['message_type'] = "danger";
        }
    } else {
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
        
        // Check if user has existing scholarships over the limit
        $total_sql = "SELECT SUM(scholarship_amount) as total_amount FROM scholarships 
                    WHERE user_id = $user_id 
                    AND status IN ('approved', 'disbursed')
                    AND id != $scholarship_id";
        $total_result = mysqli_query($conn, $total_sql);
        $total_data = mysqli_fetch_assoc($total_result);
        $existing_amount = $total_data['total_amount'] ? $total_data['total_amount'] : 0;
        
        if (empty($scholarship_amount) || !is_numeric($scholarship_amount) || $scholarship_amount <= 0) {
            $errors[] = "Please enter a valid scholarship amount";
        }
        
        if (empty($purpose)) {
            $errors[] = "Please specify the purpose of the scholarship";
        }
        
        if (empty($guarantor_name)) {
            $errors[] = "Referee name is required";
        }
        
        if (empty($guarantor_phone)) {
            $errors[] = "Referee phone number is required";
        }
        
        if (empty($guarantor_email) || !filter_var($guarantor_email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid referee email";
        }
        
        if (empty($guarantor_relationship)) {
            $errors[] = "Please specify your relationship with the referee";
        }
        
        // Process document uploads if provided
        $target_dir = "../uploads/scholarships/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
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
                    if (move_uploaded_file($file_tmp, $target_dir . $new_file_name)) {
                        $uploaded_files[$field] = $new_file_name;
                    } else {
                        $errors[] = "Failed to upload " . str_replace('_', ' ', $field) . ".";
                    }
                } else {
                    $errors[] = "Invalid file format for " . str_replace('_', ' ', $field) . ". Allowed formats: PDF, JPG, JPEG, PNG.";
                }
            }
        }
        
        // If no errors, update scholarship application
        if (empty($errors)) {
            // Start transaction
            mysqli_begin_transaction($conn);
            
            try {
                // Update scholarship in database
                $sql = "UPDATE scholarships SET 
                        scholarship_amount = $scholarship_amount, 
                        purpose = '$purpose', 
                        guarantor_name = '$guarantor_name',
                        guarantor_phone = '$guarantor_phone',
                        guarantor_email = '$guarantor_email', 
                        guarantor_relationship = '$guarantor_relationship',
                        updated_at = NOW()
                        WHERE id = $scholarship_id AND user_id = $user_id";
                
                if (mysqli_query($conn, $sql)) {
                    // Scholarship updated successfully
                    
                    // Update documents if new ones were uploaded
                    foreach ($uploaded_files as $doc_type => $file_path) {
                        if (!empty($file_path)) {
                            // Check if document already exists for this user and type
                            $existing_doc_sql = "SELECT id FROM documents WHERE user_id = $user_id AND document_type = '$doc_type' ORDER BY uploaded_at DESC LIMIT 1";
                            $existing_doc_result = mysqli_query($conn, $existing_doc_sql);
                            
                            if (mysqli_num_rows($existing_doc_result) > 0) {
                                // Update existing document
                                $existing_doc = mysqli_fetch_assoc($existing_doc_result);
                                $doc_sql = "UPDATE documents SET 
                                            file_name = '$file_path', 
                                            file_path = '$file_path',
                                            uploaded_at = NOW()
                                            WHERE id = " . $existing_doc['id'];
                            } else {
                                // Insert new document
                                $doc_sql = "INSERT INTO documents (user_id, document_type, file_name, file_path) 
                                           VALUES ($user_id, '$doc_type', '$file_path', '$file_path')";
                            }
                            mysqli_query($conn, $doc_sql);
                        }
                    }
                    
                    // Commit transaction
                    mysqli_commit($conn);
                    
                    // Set success message
                    $_SESSION['message'] = "Scholarship application updated successfully!";
                    $_SESSION['message_type'] = "success";
                    
                    // Redirect to scholarships page
                    redirectTo('scholarships.php');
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
    <title>Edit Scholarship Application - <?php echo SITE_NAME; ?></title>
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
            width: 280px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--box-shadow);
            position: fixed;
            top: 90px;
            left: 0;
            height: calc(100vh - 90px);
            overflow-y: auto;
            z-index: 50;
            transition: all 0.3s;
        }
        
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
        
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        .user-profile {
            padding: 1.25rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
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
            box-shadow: var(--box-shadow);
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
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 0.125rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .user-email {
            font-size: 0.75rem;
            opacity: 0.9;
            font-weight: 500;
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
            color: #64748b;
            font-weight: 500;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all 0.3s;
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
            transition: opacity 0.3s;
            z-index: -1;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            color: white;
            border-left-color: #f59e0b;
            transform: translateX(4px);
            box-shadow: var(--box-shadow);
        }
        
        .sidebar-menu a:hover::before,
        .sidebar-menu a.active::before {
            opacity: 1;
        }
        
        .sidebar-menu a i {
            margin-right: 0.75rem;
            font-size: 1.125rem;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            flex: 1;
            padding: 30px;
            background-color: #f8fafc;
            margin-left: 280px;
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
        
        .form-control-static {
            padding: 12px 15px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: var(--border-radius);
            color: var(--text-color);
            font-weight: 500;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .status-approved {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .status-rejected {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        .status-disbursed {
            background-color: #dbeafe;
            color: #1e40af;
        }
        
        .admin-remarks {
            background-color: #f0f9ff;
            border-left: 4px solid var(--secondary-color);
            padding: 15px;
            margin-top: 5px;
            border-radius: 0 var(--border-radius) var(--border-radius) 0;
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
            margin-left: 280px;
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
                position: relative;
                top: auto;
                left: auto;
                height: auto;
                border-right: none;
                border-bottom: 1px solid #e2e8f0;
                padding: 10px 0;
                display: none;
            }
            
            .sidebar.show {
                display: block;
            }
            
            .user-profile {
                padding: 1rem;
                text-align: center;
            }
            
            .user-avatar {
                width: 40px;
                height: 40px;
                margin: 0 auto 0.5rem;
            }
            
            .user-name {
                font-size: 0.875rem;
            }
            
            .user-email {
                font-size: 0.7rem;
            }
            
            .sidebar-menu a {
                padding: 0.75rem 1rem;
                font-size: 0.8rem;
            }
            
            .sidebar-menu a i {
                margin-right: 0.5rem;
                font-size: 1rem;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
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
        
        /* Tablet Styles */
        @media (min-width: 769px) and (max-width: 1024px) {
            .sidebar {
                width: 200px;
            }
            
            .main-content {
                margin-left: 200px;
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
                    <li><a href="../instructions.php">Scholarship Instructions</a></li>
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
                <li><a href="apply.php"><i class="fas fa-graduation-cap"></i> Apply for Scholarship</a></li>
                <li><a href="scholarships.php" class="active"><i class="fas fa-award"></i> My Scholarships</a></li>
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
                <h2 class="page-title">Edit Scholarship Application</h2>
                <a href="scholarships.php" class="btn">Back to Scholarships</a>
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
            
            <form method="post" action="edit-scholarship.php?id=<?php echo $scholarship_id; ?>" enctype="multipart/form-data">
                <div class="form-card">
                    <div class="form-section">
                        <h3 class="form-section-title">Application Details</h3>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label>Application ID</label>
                                    <div class="form-control-static"><?php echo !empty($scholarship['application_number']) ? $scholarship['application_number'] : '#SCH-'.$scholarship['id']; ?></div>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label>Current Status</label>
                                    <div class="form-control-static">
                                        <span class="status-badge status-<?php echo $scholarship['status']; ?>">
                                            <?php echo ucfirst($scholarship['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label>Application Date</label>
                                    <div class="form-control-static"><?php echo date('F j, Y g:i A', strtotime($scholarship['created_at'])); ?></div>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label>Last Updated</label>
                                    <div class="form-control-static"><?php echo date('F j, Y g:i A', strtotime($scholarship['updated_at'])); ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!empty($scholarship['admin_remarks'])): ?>
                        <div class="form-group">
                            <label>Admin Remarks</label>
                            <div class="form-control-static admin-remarks"><?php echo nl2br(htmlspecialchars($scholarship['admin_remarks'])); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-section">
                        <h3 class="form-section-title">Scholarship Details</h3>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="scholarship_amount">Scholarship Amount (<?php echo CURRENCY; ?>)</label>
                                    <input type="number" id="scholarship_amount" name="scholarship_amount" class="form-control" min="1000" max="<?php echo defined('MAX_SCHOLARSHIP_AMOUNT') ? MAX_SCHOLARSHIP_AMOUNT : 100000; ?>" step="500" value="<?php echo $scholarship['scholarship_amount']; ?>" required>
                                    <div class="form-text">Minimum: <?php echo formatCurrency(1000); ?>, Maximum: <?php echo formatCurrency(defined('MAX_SCHOLARSHIP_AMOUNT') ? MAX_SCHOLARSHIP_AMOUNT : 100000); ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="purpose">Purpose of Scholarship</label>
                            <select id="purpose" name="purpose" class="form-control" required>
                                <option value="" disabled>Select purpose</option>
                                <option value="Tuition Fees" <?php echo $scholarship['purpose'] == 'Tuition Fees' ? 'selected' : ''; ?>>Tuition Fees</option>
                                <option value="Accommodation" <?php echo $scholarship['purpose'] == 'Accommodation' ? 'selected' : ''; ?>>Accommodation</option>
                                <option value="Books and Supplies" <?php echo $scholarship['purpose'] == 'Books and Supplies' ? 'selected' : ''; ?>>Books and Supplies</option>
                                <option value="Living Expenses" <?php echo $scholarship['purpose'] == 'Living Expenses' ? 'selected' : ''; ?>>Living Expenses</option>
                                <option value="Other" <?php echo !in_array($scholarship['purpose'], ['Tuition Fees', 'Accommodation', 'Books and Supplies', 'Living Expenses']) ? 'selected' : ''; ?>>Other (Please specify)</option>
                            </select>
                        </div>
                        
                        <div class="form-group" id="other_purpose_group" style="display: <?php echo !in_array($scholarship['purpose'], ['Tuition Fees', 'Accommodation', 'Books and Supplies', 'Living Expenses']) ? 'block' : 'none'; ?>;">
                            <label for="other_purpose">Specify Other Purpose</label>
                            <input type="text" id="other_purpose" name="other_purpose" class="form-control" value="<?php echo !in_array($scholarship['purpose'], ['Tuition Fees', 'Accommodation', 'Books and Supplies', 'Living Expenses']) ? $scholarship['purpose'] : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3 class="form-section-title">Guarantor Information</h3>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="guarantor_name">Guarantor Full Name</label>
                                    <input type="text" id="guarantor_name" name="guarantor_name" class="form-control" value="<?php echo $scholarship['guarantor_name']; ?>" required>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="guarantor_relationship">Relationship to Guarantor</label>
                                    <select id="guarantor_relationship" name="guarantor_relationship" class="form-control" required>
                                        <option value="" disabled>Select relationship</option>
                                        <option value="Parent" <?php echo $scholarship['guarantor_relationship'] == 'Parent' ? 'selected' : ''; ?>>Parent</option>
                                        <option value="Guardian" <?php echo $scholarship['guarantor_relationship'] == 'Guardian' ? 'selected' : ''; ?>>Guardian</option>
                                        <option value="Sibling" <?php echo $scholarship['guarantor_relationship'] == 'Sibling' ? 'selected' : ''; ?>>Sibling</option>
                                        <option value="Relative" <?php echo $scholarship['guarantor_relationship'] == 'Relative' ? 'selected' : ''; ?>>Relative</option>
                                        <option value="Employer" <?php echo $scholarship['guarantor_relationship'] == 'Employer' ? 'selected' : ''; ?>>Employer</option>
                                        <option value="Other" <?php echo $scholarship['guarantor_relationship'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="guarantor_phone">Guarantor Phone Number</label>
                                    <input type="tel" id="guarantor_phone" name="guarantor_phone" class="form-control" value="<?php echo $scholarship['guarantor_phone']; ?>" required>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="guarantor_email">Guarantor Email</label>
                                    <input type="email" id="guarantor_email" name="guarantor_email" class="form-control" value="<?php echo $scholarship['guarantor_email']; ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3 class="form-section-title">Required Documents</h3>
                        
                        <div class="form-group">
                            <label for="id_copy">National ID / Passport Copy (PDF, JPG, PNG)</label>
                            <?php if (isset($documents['id_copy'])): ?>
                                <div class="current-file">
                                    <i class="fas fa-file-alt"></i>
                                    <div class="current-file-name"><?php echo $documents['id_copy']['file_name']; ?></div>
                                </div>
                            <?php endif; ?>
                            <div class="file-upload">
                                <label for="id_copy" class="file-upload-label">
                                    <i class="fas fa-upload"></i> Choose New File (Optional)
                                </label>
                                <input type="file" id="id_copy" name="id_copy" accept=".pdf,.jpg,.jpeg,.png">
                                <div class="file-name" id="id_copy_name">No file chosen</div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="fee_structure">Fee Structure / Invoice (PDF, JPG, PNG)</label>
                            <?php if (isset($documents['fee_structure'])): ?>
                                <div class="current-file">
                                    <i class="fas fa-file-alt"></i>
                                    <div class="current-file-name"><?php echo $documents['fee_structure']['file_name']; ?></div>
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
                        
                        <div class="form-group">
                            <label for="academic_transcripts">Academic Transcripts (PDF, JPG, PNG)</label>
                            <?php if (isset($documents['academic_transcripts'])): ?>
                                <div class="current-file">
                                    <i class="fas fa-file-alt"></i>
                                    <div class="current-file-name"><?php echo $documents['academic_transcripts']['file_name']; ?></div>
                                </div>
                            <?php endif; ?>
                            <div class="file-upload">
                                <label for="academic_transcripts" class="file-upload-label">
                                    <i class="fas fa-upload"></i> Choose New File (Optional)
                                </label>
                                <input type="file" id="academic_transcripts" name="academic_transcripts" accept=".pdf,.jpg,.jpeg,.png">
                                <div class="file-name" id="academic_transcripts_name">No file chosen</div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="admission_letter">Admission Letter (PDF, JPG, PNG)</label>
                            <?php if (isset($documents['admission_letter'])): ?>
                                <div class="current-file">
                                    <i class="fas fa-file-alt"></i>
                                    <div class="current-file-name"><?php echo $documents['admission_letter']['file_name']; ?></div>
                                </div>
                            <?php endif; ?>
                            <div class="file-upload">
                                <label for="admission_letter" class="file-upload-label">
                                    <i class="fas fa-upload"></i> Choose New File (Optional)
                                </label>
                                <input type="file" id="admission_letter" name="admission_letter" accept=".pdf,.jpg,.jpeg,.png">
                                <div class="file-name" id="admission_letter_name">No file chosen</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <div class="action-buttons-left">
                            <button type="submit" class="btn btn-primary">Update Application</button>
                            <a href="scholarships.php" class="btn">Cancel</a>
                        </div>
                        <div class="action-buttons-right">
                            <button type="button" id="cancel_scholarship_btn" class="btn btn-danger">Cancel Application</button>
                        </div>
                    </div>
                </div>
            </form>
            
            <!-- Cancel Scholarship Confirmation Modal -->
            <div id="cancel_scholarship_modal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3 class="modal-title">Cancel Scholarship Application</h3>
                        <button type="button" class="modal-close" id="modal_close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to cancel this scholarship application? This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn" id="modal_cancel">No, Keep Application</button>
                        <form method="post" action="edit-scholarship.php?id=<?php echo $scholarship_id; ?>">
                            <input type="hidden" name="cancel_scholarship" value="1">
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
            const fileInputs = [
                { input: 'id_copy', display: 'id_copy_name' },
                { input: 'fee_structure', display: 'fee_structure_name' },
                { input: 'academic_transcripts', display: 'academic_transcripts_name' },
                { input: 'admission_letter', display: 'admission_letter_name' }
            ];
            
            fileInputs.forEach(function(fileInput) {
                const inputElement = document.getElementById(fileInput.input);
                const displayElement = document.getElementById(fileInput.display);
                
                if (inputElement && displayElement) {
                    inputElement.addEventListener('change', function() {
                        if (this.files.length > 0) {
                            displayElement.textContent = this.files[0].name;
                        } else {
                            displayElement.textContent = 'No file chosen';
                        }
                    });
                }
            });
            
            // Cancel scholarship modal
            const cancelScholarshipBtn = document.getElementById('cancel_scholarship_btn');
            const cancelScholarshipModal = document.getElementById('cancel_scholarship_modal');
            const modalClose = document.getElementById('modal_close');
            const modalCancel = document.getElementById('modal_cancel');
            
            cancelScholarshipBtn.addEventListener('click', function() {
                cancelScholarshipModal.style.display = 'flex';
            });
            
            modalClose.addEventListener('click', function() {
                cancelScholarshipModal.style.display = 'none';
            });
            
            modalCancel.addEventListener('click', function() {
                cancelScholarshipModal.style.display = 'none';
            });
            
            // Close modal when clicking outside
            window.addEventListener('click', function(event) {
                if (event.target === cancelScholarshipModal) {
                    cancelScholarshipModal.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>

