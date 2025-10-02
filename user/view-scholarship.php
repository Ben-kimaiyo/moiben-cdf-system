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

// Check if scholarship ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    redirectWithMessage('scholarships.php', 'Invalid scholarship ID', 'danger');
}

$scholarship_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Get scholarship details
$sql = "SELECT * FROM scholarships WHERE id = $scholarship_id AND user_id = $user_id";
$result = mysqli_query($conn, $sql);

// Check if scholarship exists and belongs to the user
if (mysqli_num_rows($result) == 0) {
    redirectWithMessage('scholarships.php', 'Scholarship not found or you do not have permission to view it', 'danger');
}

$scholarship = mysqli_fetch_assoc($result);

// Get user data
$sql = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($result);

// Handle scholarship cancellation
if (isset($_POST['cancel_scholarship']) && $scholarship['status'] === 'pending') {
    $cancel_sql = "DELETE FROM scholarships WHERE id = $scholarship_id AND user_id = $user_id AND status = 'pending'";
    if (mysqli_query($conn, $cancel_sql)) {
        redirectWithMessage('scholarships.php', 'Scholarship application has been cancelled successfully', 'success');
    } else {
        redirectWithMessage('view-scholarship.php?id=' . $scholarship_id, 'Failed to cancel scholarship application. Please try again.', 'danger');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Scholarship - <?php echo SITE_NAME; ?></title>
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
            text-decoration: none;
            margin: 5px;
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
            background-color: #dc2626; /* Darker red */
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
            position: fixed;
            top: 80px;
            left: 0;
            width: 280px;
            height: calc(100vh - 80px);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            padding: 0;
            overflow-y: auto;
            z-index: 1000;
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
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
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
            margin-left: 280px;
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
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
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
        
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-color);
            cursor: pointer;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        /* Scholarship Details Styles */
        .scholarship-details-container {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .scholarship-header {
            background-color: var(--primary-color);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .scholarship-header h3 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .scholarship-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .status-approved {
            background-color: #dcfce7;
            color: #166534;
        }
        
        .status-rejected {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        
        .status-disbursed {
            background-color: #dbeafe;
            color: #1e40af;
        }
        
        .status-completed {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .scholarship-body {
            padding: 20px;
        }
        
        .scholarship-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .scholarship-info-item {
            margin-bottom: 20px;
        }
        
        .scholarship-info-label {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 5px;
        }
        
        .scholarship-info-value {
            font-size: 1.1rem;
            font-weight: 500;
            color: var(--dark-color);
        }
        
        .loan-actions {
            margin-top: 30px;
            display: flex;
            gap: 10px;
        }
        
        .scholarship-section {
            margin-bottom: 30px;
        }
        
        .scholarship-section-title {
            font-size: 1.3rem;
            color: var(--dark-color);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .scholarship-timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline-item {
            position: relative;
            padding-bottom: 20px;
        }
        
        .timeline-item:before {
            content: '';
            position: absolute;
            left: -30px;
            top: 0;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background-color: var(--primary-color);
            z-index: 1;
        }
        
        .timeline-item:after {
            content: '';
            position: absolute;
            left: -23px;
            top: 15px;
            width: 2px;
            height: calc(100% - 15px);
            background-color: #e2e8f0;
        }
        
        .timeline-item:last-child:after {
            display: none;
        }
        
        .timeline-date {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 5px;
        }
        
        .timeline-title {
            font-size: 1.1rem;
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .timeline-description {
            font-size: 0.95rem;
            color: var(--text-color);
        }
        
        .scholarship-documents {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .document-item {
            background-color: #f8fafc;
            border-radius: var(--border-radius);
            padding: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        
        .document-icon {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .document-name {
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 10px;
        }
        
        .document-actions {
            display: flex;
            gap: 10px;
        }
        
        /* Footer */
        footer {
            background-color: var(--dark-color);
            color: white;
            padding: 20px 0;
            margin-top: 60px;
            margin-left: 250px;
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
                position: fixed;
                top: 80px;
                left: -280px;
                width: 280px;
                height: calc(100vh - 80px);
                background: rgba(255, 255, 255, 0.95);
                backdrop-filter: blur(20px) saturate(180%);
                border-right: 1px solid rgba(255, 255, 255, 0.2);
                padding: 0;
                transition: left 0.3s ease;
                z-index: 1000;
                overflow-y: auto;
            }
            
            .sidebar.show {
                left: 0;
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

            .sidebar-overlay.show {
                display: block;
            }
            
            .scholarship-info-grid {
                grid-template-columns: 1fr;
            }
            
            .scholarship-actions {
                flex-direction: column;
            }
            
            .scholarship-actions .btn {
                width: 100%;
            }
            
            footer {
                margin-left: 0;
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

    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebar-overlay"></div>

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
                <h2 class="page-title">Scholarship Details</h2>
                <a href="scholarships.php" class="btn btn-sm">Back to Scholarships</a>
            </div>
            
            <?php displayMessage(); ?>
            
            <div class="scholarship-details-container">
                <div class="scholarship-header">
                    <h3>
                        <?php echo !empty($scholarship['application_number']) ? $scholarship['application_number'] : '#SCH-'.$scholarship['id']; ?>
                    </h3>
                    <span class="scholarship-status status-<?php echo strtolower($scholarship['status']); ?>">
                        <?php echo ucfirst($scholarship['status']); ?>
                    </span>
                </div>
                
                <div class="scholarship-body">
                    <div class="scholarship-section">
                        <h4 class="scholarship-section-title">Scholarship Information</h4>
                        <div class="scholarship-info-grid">
                            <div class="scholarship-info-item">
                                <div class="scholarship-info-label">Scholarship Amount</div>
                                <div class="scholarship-info-value"><?php echo formatCurrency($scholarship['scholarship_amount']); ?></div>
                            </div>
                            
                            <div class="scholarship-info-item">
                                <div class="scholarship-info-label">Purpose</div>
                                <div class="scholarship-info-value"><?php echo $scholarship['purpose']; ?></div>
                            </div>
                            
                            <div class="scholarship-info-item">
                                <div class="scholarship-info-label">Application Date</div>
                                <div class="scholarship-info-value"><?php echo date('d M, Y', strtotime($scholarship['created_at'])); ?></div>
                            </div>
                            
                            <?php if (!empty($scholarship['approval_date'])): ?>
                            <div class="scholarship-info-item">
                                <div class="scholarship-info-label">Approval Date</div>
                                <div class="scholarship-info-value"><?php echo date('d M, Y', strtotime($scholarship['approval_date'])); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($scholarship['disbursement_date'])): ?>
                            <div class="scholarship-info-item">
                                <div class="scholarship-info-label">Disbursement Date</div>
                                <div class="scholarship-info-value"><?php echo date('d M, Y', strtotime($scholarship['disbursement_date'])); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (isset($scholarship['rejection_date']) && !empty($scholarship['rejection_date'])): ?>
                            <div class="scholarship-info-item">
                                <div class="scholarship-info-label">Rejection Date</div>
                                <div class="scholarship-info-value"><?php echo date('d M, Y', strtotime($scholarship['rejection_date'])); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if (isset($scholarship['rejection_reason']) && !empty($scholarship['rejection_reason'])): ?>
                    <div class="scholarship-section">
                        <h4 class="scholarship-section-title">Rejection Reason</h4>
                        <p><?php echo $scholarship['rejection_reason']; ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($scholarship['admin_notes'])): ?>
                    <div class="scholarship-section">
                        <h4 class="scholarship-section-title">Admin Notes</h4>
                        <p><?php echo $scholarship['admin_notes']; ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="scholarship-actions">
                        <?php if ($scholarship['status'] === 'pending'): ?>
                            <a href="edit-scholarship.php?id=<?php echo $scholarship['id']; ?>" class="btn btn-primary">Edit Application</a>
                            
                            <form method="post" onsubmit="return confirm('Are you sure you want to cancel this scholarship application? This action cannot be undone.');">
                                <button type="submit" name="cancel_scholarship" class="btn btn-danger">Cancel Application</button>
                            </form>
                        <?php endif; ?>
                        
                        <a href="scholarships.php" class="btn">Back to Scholarships</a>
                    </div>
                </div>
            </div>
            
            <?php
            // Get documents for this scholarship
            $docs_sql = "SELECT * FROM documents WHERE scholarship_id = $scholarship_id";
            $docs_result = mysqli_query($conn, $docs_sql);
            
            if (mysqli_num_rows($docs_result) > 0):
            ?>
            <div class="scholarship-details-container">
                <div class="scholarship-body">
                    <div class="scholarship-section">
                        <h4 class="scholarship-section-title">Uploaded Documents</h4>
                        <div class="scholarship-documents">
                            <?php while ($doc = mysqli_fetch_assoc($docs_result)): ?>
                                <div class="document-item">
                                    <div class="document-icon">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                    <div class="document-name"><?php echo $doc['document_type']; ?></div>
                                    <div class="document-actions">
                                        <a href="<?php echo $doc['file_path']; ?>" target="_blank" class="btn btn-sm">View</a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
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
            const sidebarOverlay = document.getElementById('sidebar-overlay');
            
            mobileMenuToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
                sidebarOverlay.classList.toggle('show');
            });

            // Close sidebar when clicking overlay
            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
            });
        });
    </script>
</body>
</html>

