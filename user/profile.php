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

// Process profile update form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  // Get form data (only fields that exist in database)
  $full_name = sanitizeInput($_POST['full_name']);
  $phone = sanitizeInput($_POST['phone']);
  $student_id = sanitizeInput($_POST['student_id']);
  $institution = sanitizeInput($_POST['institution']);
  $course = sanitizeInput($_POST['course']);
  $year_of_study = sanitizeInput($_POST['year_of_study']);
  $county = sanitizeInput($_POST['county'] ?? '');
  $subcounty = sanitizeInput($_POST['subcounty'] ?? '');
  $ward = sanitizeInput($_POST['ward'] ?? '');
  $constituency = sanitizeInput($_POST['constituency'] ?? '');
  
  // Validate input
  $errors = [];
  
  if (empty($full_name)) {
      $errors[] = "Full name is required";
  }
  
  if (empty($phone)) {
      $errors[] = "Phone number is required";
  }
  
  // Handle profile image upload
  $profile_image = $user['profile_image'] ?? 'default.jpg';
  
  if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
      $upload_dir = '../uploads/profiles/';
      
      // Create uploads directory if it doesn't exist
      if (!is_dir($upload_dir)) {
          mkdir($upload_dir, 0777, true);
      }
      
      $file_tmp = $_FILES['profile_image']['tmp_name'];
      $file_name = $_FILES['profile_image']['name'];
      $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
      $allowed_extensions = ['jpg', 'jpeg', 'png'];
      
      if (in_array($file_ext, $allowed_extensions)) {
          $new_file_name = 'profile_' . $user_id . '_' . time() . '.' . $file_ext;
          if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
              $profile_image = $new_file_name;
          } else {
              $errors[] = "Failed to upload profile image.";
          }
      } else {
          $errors[] = "Invalid file format for profile image. Allowed formats: JPG, JPEG, PNG.";
      }
  }
  
  // If no errors, update profile
  if (empty($errors)) {
      $sql = "UPDATE users SET 
              full_name = '$full_name', 
              phone = '$phone', 
              student_id = '$student_id', 
              institution = '$institution', 
              course = '$course', 
              year_of_study = '$year_of_study',
              county = '$county',
              subcounty = '$subcounty',
              ward = '$ward',
              constituency = '$constituency',
              profile_image = '$profile_image' 
              WHERE id = $user_id";
      
      if (mysqli_query($conn, $sql)) {
          // Refresh user data after update
          $result = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
          $user = mysqli_fetch_assoc($result);
          
          $_SESSION['message'] = "Profile updated successfully!";
          $_SESSION['message_type'] = "success";
      } else {
          $errors[] = "Error updating profile: " . mysqli_error($conn);
      }
  }
}

// Get scholarship statistics
$scholarships_count = 0;
$active_scholarships = 0;
$total_amount = 0;

// Count total scholarships
$scholarships_sql = "SELECT COUNT(*) as count FROM scholarships WHERE user_id = $user_id";
$scholarships_result = mysqli_query($conn, $scholarships_sql);
if ($scholarships_result && mysqli_num_rows($scholarships_result) > 0) {
    $scholarships_count = mysqli_fetch_assoc($scholarships_result)['count'];
}

// Count active scholarships
$active_scholarships_sql = "SELECT COUNT(*) as count FROM scholarships WHERE user_id = $user_id AND status IN ('approved', 'disbursed', 'active')";
$active_scholarships_result = mysqli_query($conn, $active_scholarships_sql);
if ($active_scholarships_result && mysqli_num_rows($active_scholarships_result) > 0) {
    $active_scholarships = mysqli_fetch_assoc($active_scholarships_result)['count'];
}

// Get total approved amount
$total_amount_sql = "SELECT SUM(scholarship_amount) as total FROM scholarships WHERE user_id = $user_id AND status IN ('approved', 'disbursed', 'active')";
$total_amount_result = mysqli_query($conn, $total_amount_sql);
if ($total_amount_result && mysqli_num_rows($total_amount_result) > 0) {
    $total_amount = mysqli_fetch_assoc($total_amount_result)['total'] ?: 0;
}

// Helper function for ordinal suffixes
function getOrdinalSuffix($number) {
    if (!in_array(($number % 100), array(11, 12, 13))) {
        switch ($number % 10) {
            case 1:  return 'st';
            case 2:  return 'nd';
            case 3:  return 'rd';
        }
    }
    return 'th';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile - <?php echo SITE_NAME; ?></title>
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

        /* Additional CSS Variables */
        :root {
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

      .btn-secondary {
          background-color: #6c757d;
      }

      .btn-secondary:hover {
          background-color: #5a6268;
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
          position: fixed;
          top: 90px; /* Adjust based on header height */
          left: 0;
          height: calc(100vh - 90px);
          overflow-y: auto;
          z-index: 50;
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
          margin-left: 250px; /* Account for fixed sidebar width */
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
          background: rgba(255, 255, 255, 0.95);
          backdrop-filter: blur(20px);
          -webkit-backdrop-filter: blur(20px);
          border: 1px solid rgba(255, 255, 255, 0.2);
          border-radius: var(--border-radius-lg);
          box-shadow: var(--shadow-xl);
          padding: 2rem;
          margin-bottom: 2rem;
          transition: all var(--transition-normal);
          position: relative;
          overflow: hidden;
      }
      
      .form-card::before {
          content: '';
          position: absolute;
          top: 0;
          left: 0;
          right: 0;
          height: 4px;
          background: var(--gradient-primary);
          border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;
      }
      
      .form-card:hover {
          transform: translateY(-4px);
          box-shadow: var(--shadow-2xl);
          border-color: rgba(30, 58, 138, 0.3);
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

      /* Profile specific styles */
      .profile-container {
          display: flex;
          flex-wrap: wrap;
          gap: 30px;
      }
      
      .profile-sidebar {
          flex: 0 0 250px;
          background-color: #f8f9fa;
          border-radius: 10px;
          padding: 20px;
          text-align: center;
          box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      }
      
      .profile-content {
          flex: 1;
          min-width: 300px;
      }
      
      .profile-image {
          width: 150px;
          height: 150px;
          border-radius: 50%;
          object-fit: cover;
          margin: 0 auto 20px;
          border: 4px solid var(--white);
          box-shadow: var(--shadow-lg);
          transition: all var(--transition-normal);
          display: block;
      }
      
      .profile-image:hover {
          transform: scale(1.05);
          box-shadow: var(--shadow-xl);
      }
      
      .profile-details {
          margin-bottom: 30px;
      }
      
      .stats-container {
          display: grid;
          grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
          gap: 1.5rem;
          margin-bottom: 2rem;
          padding: 0;
      }
      
      .stat-card {
          background: rgba(255, 255, 255, 0.9);
          backdrop-filter: blur(20px);
          -webkit-backdrop-filter: blur(20px);
          border: 1px solid rgba(255, 255, 255, 0.3);
          border-radius: var(--border-radius-lg);
          padding: 1.75rem;
          text-align: center;
          box-shadow: var(--shadow-lg);
          transition: all var(--transition-normal);
          position: relative;
          overflow: hidden;
          min-height: 140px;
          display: flex;
          flex-direction: column;
          justify-content: center;
          align-items: center;
      }
      
      .stat-card::before {
          content: '';
          position: absolute;
          top: 0;
          left: 0;
          right: 0;
          bottom: 0;
          background: var(--gradient-primary);
          opacity: 0;
          transition: opacity var(--transition-normal);
          border-radius: var(--border-radius-lg);
      }
      
      .stat-card:hover {
          transform: translateY(-6px) scale(1.02);
          box-shadow: var(--shadow-2xl);
          border-color: rgba(30, 58, 138, 0.4);
      }
      
      .stat-card:hover::before {
          opacity: 0.05;
      }
      
      .stat-card:hover .stat-icon {
          transform: scale(1.1);
          color: var(--primary-color);
      }
      
      .stat-card:hover .stat-value {
          color: var(--primary-color);
      }
      
      .stat-icon {
          font-size: 2.5rem;
          color: var(--secondary-color);
          margin-bottom: 1rem;
          transition: all var(--transition-normal);
          position: relative;
          z-index: 2;
          display: flex;
          align-items: center;
          justify-content: center;
          width: 60px;
          height: 60px;
          margin: 0 auto 1rem;
          border-radius: var(--border-radius-full);
          background: rgba(30, 58, 138, 0.1);
      }
      
      .stat-icon i {
          position: relative;
          z-index: 1;
      }
      
      .stat-value {
          font-size: var(--text-xl);
          font-weight: var(--font-weight-bold);
          color: var(--text-primary);
          margin-bottom: 0.5rem;
          transition: all var(--transition-normal);
          position: relative;
          z-index: 2;
          line-height: 1.2;
      }
      
      .stat-label {
          font-size: var(--text-sm);
          color: var(--text-muted);
          font-weight: var(--font-weight-medium);
          text-transform: uppercase;
          letter-spacing: 0.5px;
          position: relative;
          z-index: 2;
          line-height: 1.4;
      }
      
      .tab-container {
          margin-bottom: 30px;
      }
      
      .tab-nav {
          display: flex;
          border-bottom: 1px solid #e2e8f0;
          margin-bottom: 20px;
      }
      
      .tab-btn {
          padding: 10px 20px;
          background: none;
          border: none;
          border-bottom: 3px solid transparent;
          cursor: pointer;
          font-weight: 600;
          color: #6c757d;
          transition: all 0.3s ease;
      }
      
      .tab-btn.active {
          color: var(--primary-color);
          border-bottom-color: var(--primary-color);
      }
      
      .tab-content {
          display: none;
      }
      
      .tab-content.active {
          display: block;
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
          
          .main-content {
              margin-left: 0; /* Remove left margin on mobile */
              padding: 1rem;
          }
          
          .stats-container {
              grid-template-columns: 1fr;
              gap: 1rem;
          }
          
          .stat-card {
              min-height: 120px;
              padding: 1.5rem;
          }
          
          .stat-icon {
              font-size: 2rem;
              width: 50px;
              height: 50px;
          }
          
          .form-card {
              padding: 1.5rem;
              margin-bottom: 1.5rem;
          }
          
          footer {
              margin-left: 0;
          }
          
          .mobile-menu-toggle {
              display: block;
              margin-bottom: 20px;
          }
          
          .form-row {
              flex-direction: column;
              gap: 0;
          }
          
          .profile-container {
              flex-direction: column;
          }
          
          .profile-sidebar {
              flex: 0 0 100%;
          }
      }
      
      /* Tablet Styles */
      @media (min-width: 769px) and (max-width: 1024px) {
          .sidebar {
              width: 200px; /* Slightly narrower on tablets */
          }
          
          .main-content {
              margin-left: 200px; /* Adjust margin for narrower sidebar */
              padding: 1.5rem;
          }
          
          .stats-container {
              grid-template-columns: repeat(2, 1fr);
              gap: 1.25rem;
          }
          
          .stat-card {
              min-height: 130px;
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
                  <img src="<?php echo (!empty($user['profile_image']) && file_exists('../uploads/profiles/' . $user['profile_image'])) ? '../uploads/profiles/' . $user['profile_image'] : 'https://via.placeholder.com/80x80/1e3a8a/ffffff?text=' . substr($user['full_name'], 0, 1); ?>" alt="<?php echo htmlspecialchars($user['full_name']); ?>" onerror="this.src='https://via.placeholder.com/80x80/1e3a8a/ffffff?text=' + '<?php echo substr($user['full_name'], 0, 1); ?>';">
              </div>
              <div class="user-info">
                  <div class="user-name"><?php echo $user['full_name']; ?></div>
                  <div class="user-email"><?php echo $user['email']; ?></div>
              </div>
          </div>
          <ul class="sidebar-menu">
              <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
              <li><a href="apply.php"><i class="fas fa-hand-holding-usd"></i> Apply for Scholarship</a></li>
              <li><a href="scholarships.php"><i class="fas fa-money-check-alt"></i> My Scholarships</a></li>
              <!-- <li><a href="repayments.php"><i class="fas fa-receipt"></i> Repayments</a></li> -->
              <li><a href="profile.php" class="active"><i class="fas fa-user"></i> My Profile</a></li>
              <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
          </ul>
      </div>

      <!-- Main Content -->
      <div class="main-content">
          <button class="mobile-menu-toggle" id="mobile-menu-toggle">
              <i class="fas fa-bars"></i> Menu
          </button>
          
          <div class="page-header">
              <h2 class="page-title">My Profile</h2>
          </div>
          
          <?php displayMessage(); ?>
          
          <?php if(isset($errors) && !empty($errors)): ?>
              <div class="alert alert-danger">
                  <ul style="margin-bottom: 0; padding-left: 20px;">
                      <?php foreach($errors as $error): ?>
                          <li><?php echo $error; ?></li>
                      <?php endforeach; ?>
                  </ul>
              </div>
          <?php endif; ?>
          
          <!-- Profile Statistics -->
          <div class="stats-container">
              <div class="stat-card">
                  <div class="stat-icon">
                      <i class="fas fa-user-graduate"></i>
                  </div>
                  <div class="stat-value"><?php echo isset($user['student_id']) && $user['student_id'] ? $user['student_id'] : 'N/A'; ?></div>
                  <div class="stat-label">Student ID</div>
              </div>
              
              <div class="stat-card">
                  <div class="stat-icon">
                      <i class="fas fa-money-check-alt"></i>
                  </div>
                  <div class="stat-value"><?php echo $scholarships_count; ?></div>
                  <div class="stat-label">Total Scholarship Applications</div>
              </div>
              
              <div class="stat-card">
                  <div class="stat-icon">
                      <i class="fas fa-check-circle"></i>
                  </div>
                  <div class="stat-value"><?php echo $active_scholarships; ?></div>
                  <div class="stat-label">Active Scholarships</div>
              </div>
              
              <div class="stat-card">
                  <div class="stat-icon">
                      <i class="fas fa-coins"></i>
                  </div>
                  <div class="stat-value"><?php echo formatCurrency($total_amount); ?></div>
                  <div class="stat-label">Total Approved Amount</div>
              </div>
          </div>
          
          <div class="form-card">
              <div class="tab-container">
                  <div class="tab-nav">
                      <button class="tab-btn active" data-tab="profile-info">Profile Information</button>
                      <button class="tab-btn" data-tab="edit-profile">Edit Profile</button>
                  </div>
                  
                  <!-- Profile Information Tab -->
                  <div class="tab-content active" id="profile-info">
                      <div class="profile-container">
                          <div class="profile-sidebar">
                              <img src="<?php echo (!empty($user['profile_image']) && file_exists('../uploads/profiles/' . $user['profile_image'])) ? '../uploads/profiles/' . $user['profile_image'] : 'https://via.placeholder.com/150x150/1e3a8a/ffffff?text=' . substr($user['full_name'], 0, 1); ?>" alt="Profile Image" class="profile-image" onerror="this.src='https://via.placeholder.com/150x150/1e3a8a/ffffff?text=' + '<?php echo substr($user['full_name'], 0, 1); ?>';">
                              <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                              <p><?php echo $user['email']; ?></p>
                              <p><i class="fas fa-phone"></i> <?php echo $user['phone']; ?></p>
                              <p><i class="fas fa-id-card"></i> <?php echo isset($user['id_number']) ? $user['id_number'] : 'N/A'; ?></p>
                          </div>
                          
                          <div class="profile-content">
                              <h3>Personal Information</h3>
                              <div class="profile-details">
                                  <div class="form-row">
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>Full Name</label>
                                              <p><?php echo $user['full_name']; ?></p>
                                          </div>
                                      </div>
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>Email Address</label>
                                              <p><?php echo $user['email']; ?></p>
                                          </div>
                                      </div>
                                  </div>
                                  
                                  <div class="form-row">
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>Phone Number</label>
                                              <p><?php echo $user['phone']; ?></p>
                                          </div>
                                      </div>
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>ID Number</label>
                                              <p><?php echo isset($user['id_number']) ? $user['id_number'] : 'N/A'; ?></p>
                                          </div>
                                      </div>
                                  </div>
                                  

                                  
                                  <div class="form-row">
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>State/Province</label>
                                              <p><?php echo isset($user['state']) && $user['state'] ? $user['state'] : 'Not provided'; ?></p>
                                          </div>
                                      </div>
                                  </div>
                                  

                              </div>
                              
                              <h3>Location Information</h3>
                              <div class="profile-details">
                                  <div class="form-row">
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>County</label>
                                              <p><?php echo isset($user['county']) && $user['county'] ? $user['county'] : 'Not provided'; ?></p>
                                          </div>
                                      </div>
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>Subcounty</label>
                                              <p><?php echo isset($user['subcounty']) && $user['subcounty'] ? $user['subcounty'] : 'Not provided'; ?></p>
                                          </div>
                                      </div>
                                  </div>
                                  
                                  <div class="form-row">
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>Ward</label>
                                              <p><?php echo isset($user['ward']) && $user['ward'] ? $user['ward'] : 'Not provided'; ?></p>
                                          </div>
                                      </div>
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>Constituency</label>
                                              <p><?php echo isset($user['constituency']) && $user['constituency'] ? $user['constituency'] : 'Not provided'; ?></p>
                                          </div>
                                      </div>
                                  </div>
                              </div>
                              
                              <h3>Academic Information</h3>
                              <div class="profile-details">
                                  <div class="form-row">
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>Student ID</label>
                                              <p><?php echo isset($user['student_id']) && $user['student_id'] ? $user['student_id'] : 'Not provided'; ?></p>
                                          </div>
                                      </div>
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>Institution</label>
                                              <p><?php echo isset($user['institution']) && $user['institution'] ? $user['institution'] : 'Not provided'; ?></p>
                                          </div>
                                      </div>
                                  </div>
                                  
                                  <div class="form-row">
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>Course</label>
                                              <p><?php echo isset($user['course']) && $user['course'] ? $user['course'] : 'Not provided'; ?></p>
                                          </div>
                                      </div>
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>Year of Study</label>
                                              <p>
                                                  <?php 
                                                  if (isset($user['year_of_study']) && !empty($user['year_of_study'])) {
                                                      if ($user['year_of_study'] == 'Postgraduate') {
                                                          echo 'Postgraduate';
                                                      } else {
                                                          echo $user['year_of_study'] . getOrdinalSuffix($user['year_of_study']) . ' Year';
                                                      }
                                                  } else {
                                                      echo 'Not provided';
                                                  }
                                                  ?>
                                              </p>
                                          </div>
                                      </div>
                                  </div>
                              </div>
                              
                              <h3>Account Information</h3>
                              <div class="profile-details">
                                  <div class="form-row">
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>Account Status</label>
                                              <p>
                                                  <?php if (isset($user['status']) && $user['status'] == 'active'): ?>
                                                      <span style="color: #22c55e;"><i class="fas fa-check-circle"></i> Active</span>
                                                  <?php elseif (isset($user['status']) && $user['status'] == 'inactive'): ?>
                                                      <span style="color: #f97316;"><i class="fas fa-exclamation-circle"></i> Inactive</span>
                                                  <?php else: ?>
                                                      <span style="color: #ef4444;"><i class="fas fa-times-circle"></i> Suspended</span>
                                                  <?php endif; ?>
                                              </p>
                                          </div>
                                      </div>
                                      <div class="form-col">
                                          <div class="form-group">
                                              <label>Registration Date</label>
                                              <p><?php echo isset($user['created_at']) ? date('F j, Y', strtotime($user['created_at'])) : 'N/A'; ?></p>
                                          </div>
                                      </div>
                                  </div>
                              </div>
                              
                              <div style="margin-top: 20px;">
                                  <button class="btn btn-primary" onclick="showTab('edit-profile')">Edit Profile</button>
                                  <a href="settings.php" class="btn btn-secondary">Change Password</a>
                              </div>
                          </div>
                      </div>
                  </div>
                  
                  <!-- Edit Profile Tab -->
                  <div class="tab-content" id="edit-profile">
                      <form method="post" action="profile.php" enctype="multipart/form-data">
                          <div class="profile-container">
                              <div class="profile-sidebar">
                                  <img src="<?php echo (!empty($user['profile_image']) && file_exists('../uploads/profiles/' . $user['profile_image'])) ? '../uploads/profiles/' . $user['profile_image'] : 'https://via.placeholder.com/150x150/1e3a8a/ffffff?text=' . substr($user['full_name'], 0, 1); ?>" alt="Profile Image" class="profile-image" id="profile-preview" onerror="this.src='https://via.placeholder.com/150x150/1e3a8a/ffffff?text=' + '<?php echo substr($user['full_name'], 0, 1); ?>';">
                                  <div class="form-group">
                                      <label for="profile_image">Change Profile Image</label>
                                      <div class="file-upload">
                                          <label for="profile_image" class="file-upload-label">
                                              <i class="fas fa-upload"></i> Choose File
                                          </label>
                                          <input type="file" id="profile_image" name="profile_image" accept=".jpg,.jpeg,.png">
                                          <div class="file-name" id="profile_image_name">No file chosen</div>
                                      </div>
                                      <div class="form-text">Allowed formats: JPG, JPEG, PNG</div>
                                  </div>
                              </div>
                              
                              <div class="profile-content">
                                  <h3>Personal Information</h3>
                                  <div class="profile-details">
                                      <div class="form-row">
                                          <div class="form-col">
                                              <div class="form-group">
                                                  <label for="full_name">Full Name</label>
                                                  <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo $user['full_name']; ?>" required>
                                              </div>
                                          </div>
                                          <div class="form-col">
                                              <div class="form-group">
                                                  <label for="email">Email Address</label>
                                                  <input type="email" id="email" class="form-control" value="<?php echo $user['email']; ?>" disabled>
                                                  <div class="form-text">Email cannot be changed</div>
                                              </div>
                                          </div>
                                      </div>
                                      
                                      <div class="form-row">
                                          <div class="form-col">
                                              <div class="form-group">
                                                  <label for="phone">Phone Number</label>
                                                  <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo $user['phone']; ?>" required>
                                              </div>
                                          </div>
                                          <div class="form-col">
                                              <div class="form-group">
                                                  <label for="id_number">ID Number</label>
                                                  <input type="text" id="id_number" class="form-control" value="<?php echo isset($user['id_number']) ? $user['id_number'] : ''; ?>" disabled>
                                                  <div class="form-text">ID number cannot be changed</div>
                                              </div>
                                          </div>
                                      </div>
                                      

                                      

                                  </div>
                                  
                                  <h3>Location Information</h3>
                                  <div class="profile-details">
                                      <div class="form-row">
                                          <div class="form-col">
                                              <div class="form-group">
                                                  <label for="county">County</label>
                                                  <input type="text" id="county" name="county" class="form-control" value="<?php echo isset($user['county']) ? $user['county'] : ''; ?>">
                                              </div>
                                          </div>
                                          <div class="form-col">
                                              <div class="form-group">
                                                  <label for="subcounty">Subcounty</label>
                                                  <input type="text" id="subcounty" name="subcounty" class="form-control" value="<?php echo isset($user['subcounty']) ? $user['subcounty'] : ''; ?>">
                                              </div>
                                          </div>
                                      </div>
                                      
                                      <div class="form-row">
                                          <div class="form-col">
                                              <div class="form-group">
                                                  <label for="ward">Ward</label>
                                                  <input type="text" id="ward" name="ward" class="form-control" value="<?php echo isset($user['ward']) ? $user['ward'] : ''; ?>">
                                              </div>
                                          </div>
                                          <div class="form-col">
                                              <div class="form-group">
                                                  <label for="constituency">Constituency</label>
                                                  <input type="text" id="constituency" name="constituency" class="form-control" value="<?php echo isset($user['constituency']) ? $user['constituency'] : ''; ?>">
                                              </div>
                                          </div>
                                      </div>
                                  </div>
                                  
                                  <h3>Academic Information</h3>
                                  <div class="profile-details">
                                      <div class="form-row">
                                          <div class="form-col">
                                              <div class="form-group">
                                                  <label for="student_id">Student ID</label>
                                                  <input type="text" id="student_id" name="student_id" class="form-control" value="<?php echo isset($user['student_id']) ? $user['student_id'] : ''; ?>">
                                              </div>
                                          </div>
                                          <div class="form-col">
                                              <div class="form-group">
                                                  <label for="institution">Institution</label>
                                                  <input type="text" id="institution" name="institution" class="form-control" value="<?php echo isset($user['institution']) ? $user['institution'] : ''; ?>">
                                              </div>
                                          </div>
                                      </div>
                                      
                                      <div class="form-row">
                                          <div class="form-col">
                                              <div class="form-group">
                                                  <label for="course">Course</label>
                                                  <input type="text" id="course" name="course" class="form-control" value="<?php echo isset($user['course']) ? $user['course'] : ''; ?>">
                                              </div>
                                          </div>
                                          <div class="form-col">
                                              <div class="form-group">
                                                  <label for="year_of_study">Year of Study</label>
                                                  <select id="year_of_study" name="year_of_study" class="form-control">
                                                      <option value="">Select Year of Study</option>
                                                      <option value="1" <?php echo isset($user['year_of_study']) && $user['year_of_study'] == '1' ? 'selected' : ''; ?>>1st Year</option>
                                                      <option value="2" <?php echo isset($user['year_of_study']) && $user['year_of_study'] == '2' ? 'selected' : ''; ?>>2nd Year</option>
                                                      <option value="3" <?php echo isset($user['year_of_study']) && $user['year_of_study'] == '3' ? 'selected' : ''; ?>>3rd Year</option>
                                                      <option value="4" <?php echo isset($user['year_of_study']) && $user['year_of_study'] == '4' ? 'selected' : ''; ?>>4th Year</option>
                                                      <option value="5" <?php echo isset($user['year_of_study']) && $user['year_of_study'] == '5' ? 'selected' : ''; ?>>5th Year</option>
                                                      <option value="6" <?php echo isset($user['year_of_study']) && $user['year_of_study'] == '6' ? 'selected' : ''; ?>>6th Year</option>
                                                      <option value="Postgraduate" <?php echo isset($user['year_of_study']) && $user['year_of_study'] == 'Postgraduate' ? 'selected' : ''; ?>>Postgraduate</option>
                                                  </select>
                                              </div>
                                          </div>
                                      </div>
                                  </div>
                                  
                                  <div style="margin-top: 20px;">
                                      <button type="submit" class="btn btn-primary">Update Profile</button>
                                      <button type="button" class="btn btn-secondary" onclick="showTab('profile-info')">Cancel</button>
                                  </div>
                              </div>
                          </div>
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
          
          // Tab functionality
          function showTab(tabId) {
              // Hide all tab contents
              const tabContents = document.querySelectorAll('.tab-content');
              tabContents.forEach(content => {
                  content.classList.remove('active');
              });
              
              // Deactivate all tab buttons
              const tabButtons = document.querySelectorAll('.tab-btn');
              tabButtons.forEach(button => {
                  button.classList.remove('active');
              });
              
              // Show the selected tab content
              document.getElementById(tabId).classList.add('active');
              
              // Activate the corresponding tab button
              document.querySelector(`[data-tab="${tabId}"]`).classList.add('active');
          }
          
          // Add click event listeners to tab buttons
          document.querySelectorAll('.tab-btn').forEach(button => {
              button.addEventListener('click', function() {
                  const tabId = this.getAttribute('data-tab');
                  showTab(tabId);
              });
          });
          
          // Preview profile image before upload
          const profileImage = document.getElementById('profile_image');
          const profilePreview = document.getElementById('profile-preview');
          const profileImageName = document.getElementById('profile_image_name');
          
          if (profileImage) {
              profileImage.addEventListener('change', function() {
                  if (this.files && this.files[0]) {
                      const reader = new FileReader();
                      
                      reader.onload = function(e) {
                          profilePreview.src = e.target.result;
                      }
                      
                      reader.readAsDataURL(this.files[0]);
                      
                      if (profileImageName) {
                          profileImageName.textContent = this.files[0].name;
                      }
                  }
              });
          }
          
          // Make showTab function globally available
          window.showTab = showTab;
      });
  </script>
</body>
</html>
