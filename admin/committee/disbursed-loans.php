<?php
include '../../includes/config.php';

// Check if user is logged in and is committee member
if (!isLoggedIn()) {
  redirectTo('../../login.php');
} elseif (!isCommittee()) {
  redirectTo('../../user/dashboard.php');
}

// Get committee user data
$committee_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = $committee_id";
$result = mysqli_query($conn, $sql);
$committee = mysqli_fetch_assoc($result);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Get disbursed loans with pagination
// Modified query to use updated_at instead of disbursed_date which doesn't exist
$loans_sql = "SELECT l.*, u.full_name, u.email FROM loans l 
            JOIN users u ON l.user_id = u.id 
            WHERE l.status = 'disbursed' 
            ORDER BY l.updated_at DESC 
            LIMIT $offset, $records_per_page";
$loans_result = mysqli_query($conn, $loans_sql);

// Get total number of disbursed loans for pagination
$count_sql = "SELECT COUNT(*) as total FROM loans WHERE status = 'disbursed'";
$count_result = mysqli_query($conn, $count_sql);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $records_per_page);
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'dark-mode' : ''; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Disbursed Loans - <?php echo SITE_NAME; ?></title>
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
          --committee-color: #10b981; /* Green for committee */
          --bg-color: #f1f5f9;
          --card-bg-color: white;
          --border-color: #e2e8f0;
      }

      /* Dark Mode Styles */
      .dark-mode {
          --bg-color: #1e293b;
          --card-bg-color: #0f172a;
          --text-color: #e2e8f0;
          --border-color: #334155;
          --dark-color: #f8fafc;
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
          background-color: var(--bg-color);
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

      .btn-committee {
          background-color: var(--committee-color);
      }

      .btn-committee:hover {
          background-color: #0d9488; /* Darker green */
      }

      .btn-sm {
          padding: 6px 12px;
          font-size: 0.875rem;
      }

      /* Header Styles */
      header {
          background-color: var(--card-bg-color);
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
          color: var(--committee-color);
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
          background-color: var(--committee-color);
          color: white;
      }

      .mobile-menu-btn {
          display: none;
          background: none;
          border: none;
          font-size: 1.5rem;
          color: var(--committee-color);
          cursor: pointer;
      }

      .committee-badge {
          display: inline-block;
          background-color: var(--committee-color);
          color: white;
          padding: 5px 10px;
          border-radius: 20px;
          font-size: 0.8rem;
          margin-left: 10px;
          vertical-align: middle;
      }

      /* Dashboard Specific Styles */
      .dashboard-container {
          display: flex;
          min-height: calc(100vh - 140px);
      }
      
      .sidebar {
          width: 250px;
          background-color: var(--card-bg-color);
          border-right: 1px solid var(--border-color);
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
          background-color: rgba(16, 185, 129, 0.1);
          color: var(--committee-color);
          border-left: 3px solid var(--committee-color);
      }
      
      .sidebar-menu a i {
          margin-right: 10px;
          font-size: 1.1rem;
      }
      
      .main-content {
          flex: 1;
          padding: 30px;
          background-color: var(--bg-color);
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
          border-bottom: 1px solid var(--border-color);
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
          color: var(--committee-color);
          cursor: pointer;
      }

      /* Table Styles */
      .loans-card {
          background-color: var(--card-bg-color);
          border-radius: var(--border-radius);
          box-shadow: var(--box-shadow);
          padding: 20px;
          margin-bottom: 30px;
      }
      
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
          border-bottom: 1px solid var(--border-color);
      }
      
      table th {
          background-color: rgba(16, 185, 129, 0.1);
          font-weight: 600;
          color: var(--dark-color);
      }
      
      table tr:hover {
          background-color: rgba(16, 185, 129, 0.05);
      }
      
      .status-badge {
          display: inline-block;
          padding: 4px 8px;
          border-radius: 4px;
          font-size: 0.8rem;
          font-weight: 500;
      }
      
      .status-disbursed {
          background-color: #dbeafe;
          color: #1e40af;
      }
      
      /* Pagination */
      .pagination {
          display: flex;
          justify-content: center;
          margin-top: 20px;
      }
      
      .pagination a, .pagination span {
          display: inline-block;
          padding: 8px 16px;
          margin: 0 4px;
          border-radius: var(--border-radius);
          background-color: var(--card-bg-color);
          color: var(--text-color);
          text-decoration: none;
          transition: all 0.3s;
      }
      
      .pagination a:hover {
          background-color: var(--committee-color);
          color: white;
      }
      
      .pagination .active {
          background-color: var(--committee-color);
          color: white;
      }
      
      .pagination .disabled {
          opacity: 0.5;
          cursor: not-allowed;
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
              border-bottom: 1px solid var(--border-color);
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
      }
  </style>
</head>
<body>
  <!-- Header -->
  <header>
      <div class="container header-container">
          <div class="logo">
              <i class="fas fa-users-cog" style="font-size: 2rem; color: var(--committee-color);"></i>
              <h1><?php echo SITE_NAME; ?> <span class="committee-badge">Committee</span></h1>
          </div>
          <button class="mobile-menu-btn" id="mobile-menu-btn">
              <i class="fas fa-bars"></i>
          </button>
          <nav id="main-nav">
              <ul>
                  
                  <li><a href="dashboard.php">Dashboard</a></li>
                  <li><a href="loan-requests.php">Loan Requests</a></li>
                  
                  <li><a href="disbursed-loans.php" class="active">Disbursed Loans</a></li>
                  
                  <li><a href="../../logout.php">Logout</a></li>
              </ul>
          </nav>
      </div>
  </header>

  <!-- Dashboard -->
  <div class="dashboard-container">
      <!-- Sidebar -->
      <div class="sidebar" id="sidebar">
          <div class="">
              <div class="">
        
              </div>
              <div class="user-info">
                 
              </div>
          </div>
          <ul class="sidebar-menu">
              <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
              <li><a href="loan-requests.php"><i class="fas fa-hand-holding-usd"></i> Loan Requests</a></li>
            
              <li><a href="disbursed-loans.php" class="active"><i class="fas fa-money-bill-wave"></i> Disbursed Loans</a></li>
              <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
              <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
              <li><a href="../../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
          </ul>
      </div>

      <!-- Main Content -->
      <div class="main-content">
          <button class="mobile-menu-toggle" id="mobile-menu-toggle">
              <i class="fas fa-bars"></i> Menu
          </button>
          
          <div class="page-header">
              <h2 class="page-title">Disbursed Loans</h2>
              <div>
                  <a href="dashboard.php" class="btn btn-committee btn-sm"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
              </div>
          </div>
          
          <?php displayMessage(); ?>
          
          <div class="loans-card">
              <div class="table-responsive">
                  <table>
                      <thead>
                          <tr>
                              <th>Loan ID</th>
                              <th>Student</th>
                              <th>Amount</th>
                              <th>Purpose</th>
                              <th>Disbursement Date</th>
                              <th>Action</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php if (mysqli_num_rows($loans_result) > 0): ?>
                              <?php while ($loan = mysqli_fetch_assoc($loans_result)): ?>
                                  <tr>
                                      <td><?php echo !empty($loan['application_number']) ? $loan['application_number'] : '#LOAN-'.safeArrayAccess($loan, 'id'); ?></td>
                                      <td><?php echo safeArrayAccess($loan, 'full_name'); ?></td>
                                      <td><?php echo formatCurrency(safeArrayAccess($loan, 'loan_amount')); ?></td>
                                      <td><?php echo safeArrayAccess($loan, 'purpose'); ?></td>
                                      <td><?php echo date('d M, Y', strtotime(safeArrayAccess($loan, 'updated_at'))); ?></td>
                                      <td>
                                          <a href="view-loan.php?id=<?php echo safeArrayAccess($loan, 'id'); ?>" class="btn btn-primary btn-sm" style="padding: 5px 10px; font-size: 0.8rem;">View</a>
                                      </td>
                                  </tr>
                              <?php endwhile; ?>
                          <?php else: ?>
                              <tr>
                                  <td colspan="6" style="text-align: center;">No disbursed loan applications found.</td>
                              </tr>
                          <?php endif; ?>
                      </tbody>
                  </table>
              </div>
              
              <!-- Pagination -->
              <?php if ($total_pages > 1): ?>
                  <div class="pagination">
                      <?php if ($page > 1): ?>
                          <a href="?page=1">&laquo; First</a>
                          <a href="?page=<?php echo $page - 1; ?>">Previous</a>
                      <?php else: ?>
                          <span class="disabled">&laquo; First</span>
                          <span class="disabled">Previous</span>
                      <?php endif; ?>
                      
                      <?php
                      $start_page = max(1, $page - 2);
                      $end_page = min($total_pages, $start_page + 4);
                      
                      for ($i = $start_page; $i <= $end_page; $i++): ?>
                          <?php if ($i == $page): ?>
                              <span class="active"><?php echo $i; ?></span>
                          <?php else: ?>
                              <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                          <?php endif; ?>
                      <?php endfor; ?>
                      
                      <?php if ($page < $total_pages): ?>
                          <a href="?page=<?php echo $page + 1; ?>">Next</a>
                          <a href="?page=<?php echo $total_pages; ?>">Last &raquo;</a>
                      <?php else: ?>
                          <span class="disabled">Next</span>
                          <span class="disabled">Last &raquo;</span>
                      <?php endif; ?>
                  </div>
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
      });
  </script>
</body>
</html>

