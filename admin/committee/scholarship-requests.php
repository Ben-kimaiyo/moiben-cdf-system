<?php
include '../../includes/config.php';

// Check if user is logged in and is committee
if (!isLoggedIn()) {
    redirectTo('../../login.php');
} elseif ($_SESSION['user_type'] != 'committee') {
    setMessage("You don't have permission to access this page.", "error");
    redirectTo('../../index.php');
}

// Get committee user data
$committee_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = $committee_id";
$result = mysqli_query($conn, $sql);
$committee = mysqli_fetch_assoc($result);

// Process scholarship approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_scholarship'])) {
        $scholarship_id = (int)$_POST['scholarship_id'];
        $notes = sanitizeInput($_POST['approval_notes']);
        
        // Update scholarship status to approved
        $update_sql = "UPDATE scholarships SET status = 'approved', admin_notes = '$notes', updated_at = NOW() WHERE id = $scholarship_id AND status = 'pending'";
        
        if (mysqli_query($conn, $update_sql)) {
            // Get scholarship details for notification
            $scholarship_sql = "SELECT s.*, u.email, u.full_name FROM scholarships s JOIN users u ON s.user_id = u.id WHERE s.id = $scholarship_id";
            $scholarship_result = mysqli_query($conn, $scholarship_sql);
            $scholarship = mysqli_fetch_assoc($scholarship_result);
            
            // Send email notification (placeholder)
            // sendApprovalEmail($scholarship['email'], $scholarship['full_name'], $scholarship['scholarship_amount']);
            
            setMessage("Scholarship has been approved successfully.", "success");
        } else {
            setMessage("Error approving scholarship: " . mysqli_error($conn), "error");
        }
        
        redirectTo('scholarship-requests.php');
    } elseif (isset($_POST['reject_scholarship'])) {
        $scholarship_id = (int)$_POST['scholarship_id'];
        $notes = sanitizeInput($_POST['rejection_notes']);
        
        // Update scholarship status to rejected
        $update_sql = "UPDATE scholarships SET status = 'rejected', admin_notes = '$notes', updated_at = NOW() WHERE id = $scholarship_id AND status = 'pending'";
        
        if (mysqli_query($conn, $update_sql)) {
            // Get scholarship details for notification
            $scholarship_sql = "SELECT s.*, u.email, u.full_name FROM scholarships s JOIN users u ON s.user_id = u.id WHERE s.id = $scholarship_id";
            $scholarship_result = mysqli_query($conn, $scholarship_sql);
            $scholarship = mysqli_fetch_assoc($scholarship_result);
            
            // Send email notification (placeholder)
            // sendRejectionEmail($scholarship['email'], $scholarship['full_name'], $scholarship['scholarship_amount'], $notes);
            
            setMessage("Scholarship has been rejected.", "success");
        } else {
            setMessage("Error rejecting scholarship: " . mysqli_error($conn), "error");
        }
        
        redirectTo('scholarship-requests.php');
    }
}

// Get the active tab (pending or approved only)
$active_tab = isset($_GET['tab']) && in_array($_GET['tab'], ['pending', 'approved']) ? $_GET['tab'] : 'pending';

// Pagination settings
$records_per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Get pending scholarships with pagination
if ($active_tab == 'pending') {
    $scholarships_sql = "SELECT s.*, u.full_name, u.email, u.phone, u.student_id 
                        FROM scholarships s 
                        JOIN users u ON s.user_id = u.id 
                        WHERE s.status = 'pending' 
                        ORDER BY s.created_at DESC 
                        LIMIT $offset, $records_per_page";
    $scholarships_result = mysqli_query($conn, $scholarships_sql);
    
    // Get total number of pending scholarships for pagination
    $count_sql = "SELECT COUNT(*) as total FROM scholarships WHERE status = 'pending'";
    $count_result = mysqli_query($conn, $count_sql);
    $total_records = mysqli_fetch_assoc($count_result)['total'];
} elseif ($active_tab == 'approved') {
    // Get committee-approved scholarships with pagination
    $scholarships_sql = "SELECT s.*, u.full_name, u.email, u.phone, u.student_id 
                        FROM scholarships s 
                        JOIN users u ON s.user_id = u.id 
                        WHERE s.status = 'approved' 
                        ORDER BY s.updated_at DESC 
                        LIMIT $offset, $records_per_page";
    $scholarships_result = mysqli_query($conn, $scholarships_sql);
    
    // Get total number of committee-approved scholarships for pagination
    $count_sql = "SELECT COUNT(*) as total FROM scholarships WHERE status = 'approved'";
    $count_result = mysqli_query($conn, $count_sql);
    $total_records = mysqli_fetch_assoc($count_result)['total'];
}

$total_pages = ceil($total_records / $records_per_page);

// Get counts for tab badges
$pending_count_sql = "SELECT COUNT(*) as count FROM scholarships WHERE status = 'pending'";
$pending_count_result = mysqli_query($conn, $pending_count_sql);
$pending_count = mysqli_fetch_assoc($pending_count_result)['count'];

$approved_count_sql = "SELECT COUNT(*) as count FROM scholarships WHERE status = 'approved'";
$approved_count_result = mysqli_query($conn, $approved_count_sql);
$approved_count = mysqli_fetch_assoc($approved_count_result)['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scholarship Requests - Committee Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        /* Global Styles */
        :root {
            --primary-color: #1e40af;
            --secondary-color: #0ea5e9;
            --accent-color: #f97316;
            --light-color: #f8fafc;
            --dark-color: #0f172a;
            --success-color: #22c55e;
            --warning-color: #eab308;
            --danger-color: #ef4444;
            --text-color: #334155;
            --border-radius: 8px;
            --box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --committee-color: #059669;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-color);
            color: var(--text-color);
            line-height: 1.6;
        }

        /* Committee specific styles */
        .btn-committee {
            background-color: var(--committee-color);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .btn-committee:hover {
            background-color: #047857;
            transform: translateY(-1px);
        }

        /* Layout */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header */
        header {
            background: linear-gradient(135deg, var(--committee-color), #34d399);
            color: white;
            padding: 1rem 0;
            box-shadow: var(--box-shadow);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo h1 {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-info {
            text-align: right;
        }

        .user-name {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .user-role {
            font-size: 0.875rem;
            opacity: 0.9;
        }

        /* Navigation */
        nav {
            background-color: white;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .nav-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 2rem;
        }

        .nav-links a {
            color: var(--text-color);
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 0;
            border-bottom: 2px solid transparent;
            transition: border-color 0.3s ease;
        }

        .nav-links a:hover,
        .nav-links a.active {
            border-bottom-color: var(--committee-color);
            color: var(--committee-color);
        }

        /* Main Content */
        main {
            padding: 2rem 0;
            min-height: calc(100vh - 200px);
        }

        .page-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 2rem;
            color: var(--dark-color);
        }

        /* Tabs */
        .tabs {
            display: flex;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 2rem;
            overflow: hidden;
        }

        .tab {
            flex: 1;
            padding: 1rem;
            text-align: center;
            background: white;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-color);
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .tab.active {
            background: var(--committee-color);
            color: white;
        }

        .tab:not(.active):hover {
            background: #f1f5f9;
        }

        .badge {
            background: var(--committee-color);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .tab.active .badge {
            background: rgba(255, 255, 255, 0.2);
        }

        /* Cards */
        .card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--dark-color);
        }

        /* Table */
        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }

        th, td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background-color: #f8fafc;
            font-weight: 600;
            color: var(--dark-color);
        }

        tbody tr:hover {
            background-color: #f8fafc;
        }

        /* Status badges */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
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
            background-color: #fecaca;
            color: #991b1b;
        }

        /* Buttons */
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: #1d4ed8;
        }

        .btn-success {
            background-color: var(--success-color);
            color: white;
        }

        .btn-success:hover {
            background-color: #16a34a;
        }

        .btn-danger {
            background-color: var(--danger-color);
            color: white;
        }

        .btn-danger:hover {
            background-color: #dc2626;
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 2rem;
            width: 90%;
            max-width: 500px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .modal-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .close {
            font-size: 1.5rem;
            cursor: pointer;
            color: #6b7280;
        }

        .close:hover {
            color: var(--dark-color);
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark-color);
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: var(--border-radius);
            font-size: 0.875rem;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--committee-color);
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 2rem;
            gap: 0.5rem;
        }

        .pagination a,
        .pagination span {
            padding: 0.5rem 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: var(--border-radius);
            text-decoration: none;
            color: var(--text-color);
            transition: all 0.3s ease;
        }

        .pagination a:hover {
            background-color: #f3f4f6;
        }

        .pagination .current {
            background-color: var(--committee-color);
            color: white;
            border-color: var(--committee-color);
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Footer */
        footer {
            background-color: var(--dark-color);
            color: white;
            text-align: center;
            padding: 1rem;
            margin-top: 2rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-content {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }

            .table-container {
                font-size: 0.75rem;
            }

            th, td {
                padding: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1><?php echo SITE_NAME; ?> - Committee</h1>
                </div>
                <div class="user-menu">
                    <div class="user-info">
                        <div class="user-name"><?php echo $committee['full_name']; ?></div>
                        <div class="user-role">Committee Member</div>
                    </div>
                    <a href="../../logout.php" class="btn btn-committee">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Navigation -->
    <nav>
        <div class="container">
            <div class="nav-content">
                <ul class="nav-links">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="scholarship-requests.php" class="active">Scholarship Requests</a></li>
                    <li><a href="disbursed-scholarships.php">Disbursed Scholarships</a></li>
                    <li><a href="reports.php">Reports</a></li>
                    <li><a href="settings.php">Settings</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main>
        <div class="container">
            <h1 class="page-title">Scholarship Requests</h1>

            <?php if (isset($_SESSION['message'])): ?>
                <div class="card" style="background-color: <?php echo $_SESSION['message_type'] == 'success' ? '#d1fae5' : '#fecaca'; ?>; color: <?php echo $_SESSION['message_type'] == 'success' ? '#065f46' : '#991b1b'; ?>;">
                    <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message'], $_SESSION['message_type']);
                    ?>
                </div>
            <?php endif; ?>

            <!-- Tabs -->
            <div class="tabs">
                <a href="?tab=pending" class="tab <?php echo $active_tab == 'pending' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i>
                    Pending
                    <span class="badge"><?php echo $pending_count; ?></span>
                </a>
                <a href="?tab=approved" class="tab <?php echo $active_tab == 'approved' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i>
                    Approved
                    <span class="badge"><?php echo $approved_count; ?></span>
                </a>
            </div>

            <!-- Scholarship List -->
            <div class="card">
                <h3 class="card-title">
                    <?php echo $active_tab == 'pending' ? 'Pending Scholarship Applications' : 'Approved Scholarships'; ?>
                </h3>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Application #</th>
                                <th>Student Name</th>
                                <th>Student ID</th>
                                <th>Amount</th>
                                <th>Purpose</th>
                                <th>Status</th>
                                <th>Date Applied</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($scholarships_result) > 0): ?>
                                <?php while ($scholarship = mysqli_fetch_assoc($scholarships_result)): ?>
                                    <tr>
                                        <td><?php echo !empty($scholarship['application_number']) ? $scholarship['application_number'] : '#SCH-'.$scholarship['id']; ?></td>
                                        <td><?php echo $scholarship['full_name']; ?></td>
                                        <td><?php echo $scholarship['student_id']; ?></td>
                                        <td><?php echo formatCurrency($scholarship['scholarship_amount']); ?></td>
                                        <td><?php echo $scholarship['purpose']; ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower($scholarship['status']); ?>">
                                                <?php echo ucfirst($scholarship['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d M, Y', strtotime($scholarship['created_at'])); ?></td>
                                        <td>
                                            <a href="view-scholarship.php?id=<?php echo $scholarship['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                            <?php if ($scholarship['status'] == 'pending'): ?>
                                                <button class="btn btn-success btn-sm" onclick="openApproveModal(<?php echo $scholarship['id']; ?>, '<?php echo $scholarship['full_name']; ?>', '<?php echo formatCurrency($scholarship['scholarship_amount']); ?>')">Approve</button>
                                                <button class="btn btn-danger btn-sm" onclick="openRejectModal(<?php echo $scholarship['id']; ?>, '<?php echo $scholarship['full_name']; ?>', '<?php echo formatCurrency($scholarship['scholarship_amount']); ?>')">Reject</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <i class="fas fa-inbox"></i>
                                            <p>No <?php echo $active_tab; ?> scholarship applications found.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?tab=<?php echo $active_tab; ?>&page=<?php echo $page - 1; ?>">&laquo; Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?tab=<?php echo $active_tab; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?tab=<?php echo $active_tab; ?>&page=<?php echo $page + 1; ?>">Next &raquo;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Approve Modal -->
    <div id="approveModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Approve Scholarship</h3>
                <span class="close" onclick="closeModal('approveModal')">&times;</span>
            </div>
            <form method="post" action="scholarship-requests.php">
                <input type="hidden" name="scholarship_id" id="approve-scholarship-id">
                <p>Are you sure you want to approve the scholarship application for <strong id="approve-student-name"></strong> of <strong id="approve-scholarship-amount"></strong>?</p>
                <div class="form-group">
                    <label for="approval_notes">Approval Notes (Optional)</label>
                    <textarea name="approval_notes" id="approval_notes" class="form-control" rows="4" placeholder="Add any notes or comments about this approval"></textarea>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 1.5rem;">
                    <button type="button" class="btn" onclick="closeModal('approveModal')">Cancel</button>
                    <button type="submit" name="approve_scholarship" class="btn btn-success">Approve Scholarship</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Modal -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Reject Scholarship</h3>
                <span class="close" onclick="closeModal('rejectModal')">&times;</span>
            </div>
            <form method="post" action="scholarship-requests.php">
                <input type="hidden" name="scholarship_id" id="reject-scholarship-id">
                <p>Are you sure you want to reject the scholarship application for <strong id="reject-student-name"></strong> of <strong id="reject-scholarship-amount"></strong>?</p>
                <div class="form-group">
                    <label for="rejection_notes">Reason for Rejection (Required)</label>
                    <textarea name="rejection_notes" id="rejection_notes" class="form-control" rows="4" placeholder="Please provide a clear reason for the rejection" required></textarea>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 1.5rem;">
                    <button type="button" class="btn" onclick="closeModal('rejectModal')">Cancel</button>
                    <button type="submit" name="reject_scholarship" class="btn btn-danger">Reject Scholarship</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Modal functions
        function openApproveModal(scholarshipId, studentName, scholarshipAmount) {
            document.getElementById('approve-scholarship-id').value = scholarshipId;
            document.getElementById('approve-student-name').textContent = studentName;
            document.getElementById('approve-scholarship-amount').textContent = scholarshipAmount;
            document.getElementById('approveModal').style.display = 'block';
        }
        
        function openRejectModal(scholarshipId, studentName, scholarshipAmount) {
            document.getElementById('reject-scholarship-id').value = scholarshipId;
            document.getElementById('reject-student-name').textContent = studentName;
            document.getElementById('reject-scholarship-amount').textContent = scholarshipAmount;
            document.getElementById('rejectModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>