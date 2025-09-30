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
          border: 5px solid #fff;
          box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      }
      
      .profile-details {
          margin-bottom: 30px;
      }
      
      .stats-container {
          display: grid;
          grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
          gap: 20px;
          margin-bottom: 30px;
      }
      
      .stat-card {
          background-color: #fff;
          border-radius: 10px;
          padding: 20px;
          text-align: center;
          box-shadow: 0 2px 5px rgba(0,0,0,0.1);
          transition: transform 0.3s ease;
      }
      
      .stat-card:hover {
          transform: translateY(-5px);
      }
      
      .stat-icon {
          font-size: 2rem;
          color: var(--primary-color);
          margin-bottom: 10px;
      }
      
      .stat-value {
          font-size: 1.5rem;
          font-weight: bold;
          color: #333;
          margin-bottom: 5px;
      }
      
      .stat-label {
          color: #6c757d;
          font-size: 0.9rem;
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
                  <li><a href="../calculator.php">Scholarship Calculator</a></li>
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
                  <img src="<?php echo isset($user['profile_image']) && $user['profile_image'] != '' ? '../uploads/profiles/' . $user['profile_image'] : '../assets/images/default.jpg'; ?>" alt="<?php echo $user['full_name']; ?>">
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
                              <img src="<?php echo isset($user['profile_image']) && $user['profile_image'] != '' ? '../uploads/profiles/' . $user['profile_image'] : '../assets/images/default.jpg'; ?>" alt="Profile Image" class="profile-image">
                              <h3><?php echo $user['full_name']; ?></h3>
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
                                  <img src="<?php echo isset($user['profile_image']) && $user['profile_image'] != '' ? '../uploads/profiles/' . $user['profile_image'] : '../assets/images/default.jpg'; ?>" alt="Profile Image" class="profile-image" id="profile-preview">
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
