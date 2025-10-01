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

// Get user documents
$documents_sql = "SELECT * FROM documents WHERE user_id = $user_id ORDER BY uploaded_at DESC";
$documents_result = mysqli_query($conn, $documents_sql);

// Handle document upload
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['upload_document'])) {
    $document_type = sanitizeInput($_POST['document_type']);
    $errors = [];
    
    // Create uploads directory if it doesn't exist
    $target_dir = "../uploads/documents/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    // Document file
    if (isset($_FILES["document_file"]) && $_FILES["document_file"]["error"] == 0) {
        $file_name = $user_id . "_" . time() . "_" . basename($_FILES["document_file"]["name"]);
        $target_file = $target_dir . $file_name;
        
        // Check file size (5MB max)
        if ($_FILES["document_file"]["size"] > 5000000) {
            $errors[] = "File is too large. Maximum size is 5MB.";
        }
        
        // Allow certain file formats
        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        if ($file_type != "pdf" && $file_type != "jpg" && $file_type != "jpeg" && $file_type != "png" && $file_type != "doc" && $file_type != "docx") {
            $errors[] = "Only PDF, JPG, JPEG, PNG, DOC, DOCX files are allowed.";
        }
        
        if (empty($errors)) {
            if (move_uploaded_file($_FILES["document_file"]["tmp_name"], $target_file)) {
                // Insert document into database
                $sql = "INSERT INTO documents (user_id, document_type, file_name, file_path) 
                        VALUES ($user_id, '$document_type', '$file_name', 'uploads/documents/$file_name')";
                
                if (mysqli_query($conn, $sql)) {
                    $_SESSION['message'] = "Document uploaded successfully!";
                    $_SESSION['message_type'] = "success";
                    redirectTo('documents.php');
                } else {
                    $errors[] = "Error: " . mysqli_error($conn);
                }
            } else {
                $errors[] = "There was an error uploading your file.";
            }
        }
    } else {
        $errors[] = "Please select a file to upload.";
    }
}

// Handle document deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $document_id = $_GET['delete'];
    
    // Check if document belongs to user
    $check_sql = "SELECT * FROM documents WHERE id = $document_id AND user_id = $user_id";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($check_result) > 0) {
        $document = mysqli_fetch_assoc($check_result);
        $file_path = "../" . $document['file_path'];
        
        // Delete file from server
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        
        // Delete from database
        $delete_sql = "DELETE FROM documents WHERE id = $document_id";
        if (mysqli_query($conn, $delete_sql)) {
            $_SESSION['message'] = "Document deleted successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error deleting document: " . mysqli_error($conn);
            $_SESSION['message_type'] = "danger";
        }
        
        redirectTo('documents.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Documents - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        /* ===== ENHANCED UPLOADS PAGE STYLES - DASHBOARD MATCHING ===== */
        :root {
            /* Enhanced Color System - Dashboard Matching */
            --primary-color: #1e3a8a; /* Deep royal blue */
            --secondary-color: #0ea5e9; /* Sky blue */
            --accent-color: #f59e0b; /* Golden yellow */
            --success-color: #10b981; /* Emerald */
            --warning-color: #f59e0b; /* Amber */
            --danger-color: #ef4444; /* Red */
            --info-color: #06b6d4; /* Cyan */
            
            /* Neutral Palette */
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
            
            /* Typography System */
            --font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --text-xs: 0.75rem;
            --text-sm: 0.875rem;
            --text-base: 1rem;
            --text-lg: 1.125rem;
            --text-xl: 1.25rem;
            --text-2xl: 1.5rem;
            --text-3xl: 1.875rem;
            --text-4xl: 2.25rem;
            
            /* Font Weights */
            --font-weight-normal: 400;
            --font-weight-medium: 500;
            --font-weight-semibold: 600;
            --font-weight-bold: 700;
            
            /* Text Colors */
            --text-primary: var(--gray-900);
            --text-secondary: var(--gray-700);
            --text-muted: var(--gray-500);
            
            /* Spacing System */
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
            
            /* Border Radius */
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
            
            /* Glass Morphism Effects */
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --glass-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
        }

        /* ===== BASE STYLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-family);
            background: linear-gradient(135deg, 
                #667eea 0%, 
                #764ba2 25%, 
                #f093fb 50%, 
                #f5576c 75%, 
                #4facfe 100%);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
            color: var(--text-primary);
            line-height: 1.6;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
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

        .btn-sm {
            padding: 8px 16px;
            font-size: 0.875rem;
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

        /* Card Styles */
        .card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .card-title {
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        /* Form Styles */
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

        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th, 
        table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        table th {
            background-color: #f8fafc;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        table tr:hover {
            background-color: #f1f5f9;
        }
        
        .document-icon {
            font-size: 1.5rem;
            color: var(--primary-color);
        }
        
        .document-preview {
            max-width: 100px;
            max-height: 100px;
            border-radius: 4px;
            object-fit: cover;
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
                <li><a href="loans.php"><i class="fas fa-money-check-alt"></i> My Loans</a></li>
                <li><a href="repayments.php"><i class="fas fa-receipt"></i> Repayments</a></li>
                <li><a href="documents.php" class="active"><i class="fas fa-file-alt"></i> Documents</a></li>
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
                <h2 class="page-title">My Documents</h2>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#uploadModal">
                    <i class="fas fa-upload"></i> Upload New Document
                </button>
            </div>
            
            <?php displayMessage(); ?>
            
            <div class="card">
                <h3 class="card-title">All Documents</h3>
                
                <?php if (mysqli_num_rows($documents_result) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Document Type</th>
                                    <th>Preview</th>
                                    <th>File Name</th>
                                    <th>Upload Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($document = mysqli_fetch_assoc($documents_result)): ?>
                                    <tr>
                                        <td><?php echo $document['document_type']; ?></td>
                                        <td>
                                            <?php
                                            $file_ext = strtolower(pathinfo($document['file_name'], PATHINFO_EXTENSION));
                                            if (in_array($file_ext, ['jpg', 'jpeg', 'png'])):
                                            ?>
                                                <img src="../<?php echo $document['file_path']; ?>" alt="Document Preview" class="document-preview">
                                            <?php else: ?>
                                                <?php if ($file_ext == 'pdf'): ?>
                                                    <i class="fas fa-file-pdf document-icon"></i>
                                                <?php elseif (in_array($file_ext, ['doc', 'docx'])): ?>
                                                    <i class="fas fa-file-word document-icon"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-file document-icon"></i>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $document['file_name']; ?></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($document['uploaded_at'])); ?></td>
                                        <td>
                                            <a href="../<?php echo $document['file_path']; ?>" class="btn btn-primary btn-sm" target="_blank">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                            <a href="documents.php?delete=<?php echo $document['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this document?');">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <p>You haven't uploaded any documents yet. Click the "Upload New Document" button to add documents.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Upload Document Modal -->
    <div class="modal" id="uploadModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 1000; overflow: auto;">
        <div class="modal-content" style="background-color: white; margin: 10% auto; padding: 20px; width: 80%; max-width: 600px; border-radius: var(--border-radius); box-shadow: var(--box-shadow);">
            <span class="close" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            <h2 style="margin-bottom: 20px;">Upload New Document</h2>
            
            <form method="post" action="documents.php" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="document_type">Document Type</label>
                    <select id="document_type" name="document_type" class="form-control" required>
                        <option value="" disabled selected>Select document type</option>
                        <option value="National ID">National ID</option>
                        <option value="Passport">Passport</option>
                        <option value="Student ID">Student ID</option>
                        <option value="Fee Structure">Fee Structure</option>
                        <option value="Admission Letter">Admission Letter</option>
                        <option value="Academic Transcript">Academic Transcript</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="document_file">Document File (PDF, JPG, PNG, DOC, DOCX)</label>
                    <div class="file-upload">
                        <label for="document_file" class="file-upload-label">
                            <i class="fas fa-upload"></i> Choose File
                        </label>
                        <input type="file" id="document_file" name="document_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                        <div class="file-name" id="document_file_name">No file chosen</div>
                    </div>
                </div>
                
                <div class="form-group" style="margin-top: 30px;">
                    <button type="submit" name="upload_document" class="btn btn-primary">Upload Document</button>
                    <button type="button" class="btn" id="cancelUpload" style="margin-left: 10px;">Cancel</button>
                </div>
            </form>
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
            
            // Modal functionality
            const modal = document.getElementById('uploadModal');
            const uploadBtn = document.querySelector('[data-toggle="modal"]');
            const closeBtn = document.querySelector('.close');
            const cancelBtn = document.getElementById('cancelUpload');
            
            uploadBtn.addEventListener('click', function() {
                modal.style.display = 'block';
            });
            
            closeBtn.addEventListener('click', function() {
                modal.style.display = 'none';
            });
            
            cancelBtn.addEventListener('click', function() {
                modal.style.display = 'none';
            });
            
            window.addEventListener('click', function(event) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
            
            // Display file name when selected
            const documentFile = document.getElementById('document_file');
            const documentFileName = document.getElementById('document_file_name');
            
            documentFile.addEventListener('change', function() {
                if (this.files.length > 0) {
                    documentFileName.textContent = this.files[0].name;
                } else {
                    documentFileName.textContent = 'No file chosen';
                }
            });
        });
    </script>
</body>
</html>

