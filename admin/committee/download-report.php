<?php
include '../../includes/config.php';

// Check if user is logged in and is committee
if (!isLoggedIn()) {
    redirectTo('../../login.php');
} elseif ($_SESSION['user_type'] != 'committee') {
    setMessage("You don't have permission to access this page.", "error");
    redirectTo('../../index.php');
}

// Get format and filter parameters
$format = isset($_GET['format']) ? $_GET['format'] : 'pdf';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$status = isset($_GET['status']) ? $_GET['status'] : 'disbursed';

// Build query based on filters
$query = "SELECT l.*, u.full_name, u.email, u.phone 
          FROM loans l 
          JOIN users u ON l.user_id = u.id 
          WHERE 1=1";

if (!empty($start_date)) {
    $query .= " AND DATE(l.application_date) >= '$start_date'";
}

if (!empty($end_date)) {
    $query .= " AND DATE(l.application_date) <= '$end_date'";
}

if (!empty($status) && $status != 'all') {
    $query .= " AND l.status = '$status'";
}

$query .= " ORDER BY l.application_date DESC";

$loans_result = mysqli_query($conn, $query);

// Calculate summary statistics
$total_amount_query = "SELECT SUM(loan_amount) as total_amount, COUNT(*) as total_loans 
                      FROM loans 
                      WHERE status = 'disbursed'";
                      
if (!empty($start_date)) {
    $total_amount_query .= " AND DATE(application_date) >= '$start_date'";
}

if (!empty($end_date)) {
    $total_amount_query .= " AND DATE(application_date) <= '$end_date'";
}

$total_result = mysqli_query($conn, $total_amount_query);
$total_stats = mysqli_fetch_assoc($total_result);

// Handle different export formats
if ($format == 'pdf') {
    // Check if TCPDF is installed via Composer
    $tcpdf_paths = [
        '../../vendor/tcpdf/tcpdf.php',
        '../../vendor/tecnickcom/tcpdf/tcpdf.php',
        '../../tcpdf/tcpdf.php',
        '../../includes/tcpdf/tcpdf.php'
    ];
    
    $tcpdf_found = false;
    foreach ($tcpdf_paths as $path) {
        if (file_exists($path)) {
            require_once($path);
            $tcpdf_found = true;
            break;
        }
    }
    
    if (!$tcpdf_found) {
        // If TCPDF is not found, use alternative approach with direct download
        generateSimplePDF($loans_result, $total_stats, $start_date, $end_date, $status);
    } else {
        // Use TCPDF if found
        generateTCPDF($loans_result, $total_stats, $start_date, $end_date, $status);
    }
} elseif ($format == 'excel') {
    generateExcel($loans_result, $total_stats, $start_date, $end_date, $status);
} else {
    // Invalid format
    setMessage("Invalid export format specified.", "error");
    redirectTo('reports.php');
}

// Function to generate PDF using TCPDF
function generateTCPDF($loans_result, $total_stats, $start_date, $end_date, $status) {
    // Create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Loan Management System');
    $pdf->SetTitle('Loan Report');
    $pdf->SetSubject('Loan Report');
    
    // Set default header data
    $pdf->SetHeaderData('', 0, SITE_NAME . ' - Loan Report', 'Generated on: ' . date('Y-m-d H:i:s'));
    
    // Set header and footer fonts
    $pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
    $pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));
    
    // Set default monospaced font
    $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
    
    // Set margins
    $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
    $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
    $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
    
    // Set auto page breaks
    $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
    
    // Add a page
    $pdf->AddPage();
    
    // Set font
    $pdf->SetFont('helvetica', '', 10);
    
    // Report title
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, 'Loan Report', 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 10);
    
    // Report filters
    $pdf->Cell(0, 10, 'Period: ' . date('M d, Y', strtotime($start_date)) . ' to ' . date('M d, Y', strtotime($end_date)), 0, 1);
    $pdf->Cell(0, 10, 'Status: ' . ucfirst($status == 'all' ? 'All Statuses' : $status), 0, 1);
    
    // Summary statistics
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 10, 'Summary', 0, 1);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 10, 'Total Loans: ' . ($total_stats['total_loans'] ?? 0), 0, 1);
    $pdf->Cell(0, 10, 'Total Amount: KES ' . number_format($total_stats['total_amount'] ?? 0, 2), 0, 1);
    
    // Table header
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(15, 10, 'ID', 1, 0, 'C');
    $pdf->Cell(40, 10, 'Applicant', 1, 0, 'C');
    $pdf->Cell(40, 10, 'Contact', 1, 0, 'C');
    $pdf->Cell(30, 10, 'Amount', 1, 0, 'C');
    $pdf->Cell(30, 10, 'Date', 1, 0, 'C');
    $pdf->Cell(30, 10, 'Status', 1, 1, 'C');
    
    // Table data
    $pdf->SetFont('helvetica', '', 9);
    if (mysqli_num_rows($loans_result) > 0) {
        mysqli_data_seek($loans_result, 0); // Reset pointer to beginning
        while ($loan = mysqli_fetch_assoc($loans_result)) {
            $pdf->Cell(15, 10, '#' . $loan['id'], 1, 0);
            $pdf->Cell(40, 10, $loan['full_name'], 1, 0);
            $pdf->Cell(40, 10, $loan['email'] . "\n" . $loan['phone'], 1, 0);
            $pdf->Cell(30, 10, 'KES ' . number_format($loan['loan_amount'], 2), 1, 0);
            $pdf->Cell(30, 10, date('M d, Y', strtotime($loan['application_date'])), 1, 0);
            $pdf->Cell(30, 10, ucfirst($loan['status']), 1, 1);
        }
    } else {
        $pdf->Cell(185, 10, 'No loans found matching the criteria', 1, 1, 'C');
    }
    
    // Output the PDF
    $pdf->Output('loan_report_' . date('Y-m-d') . '.pdf', 'D');
    exit;
}

// Function to generate a simple PDF without TCPDF
function generateSimplePDF($loans_result, $total_stats, $start_date, $end_date, $status) {
    // Set headers for PDF download
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="loan_report_' . date('Y-m-d') . '.html"');
    
    // Start output buffering
    ob_start();
    
    // HTML content
    echo '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Loan Report</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1, h2 { color: #1e40af; }
            table { border-collapse: collapse; width: 100%; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
            .summary { margin: 20px 0; }
            .filters { margin-bottom: 20px; color: #666; }
        </style>
    </head>
    <body>
        <h1>' . SITE_NAME . ' - Loan Report</h1>
        <div class="filters">
            <p>Period: ' . date('M d, Y', strtotime($start_date)) . ' to ' . date('M d, Y', strtotime($end_date)) . '</p>
            <p>Status: ' . ucfirst($status == 'all' ? 'All Statuses' : $status) . '</p>
            <p>Generated on: ' . date('Y-m-d H:i:s') . '</p>
        </div>
        
        <div class="summary">
            <h2>Summary</h2>
            <p>Total Loans: ' . ($total_stats['total_loans'] ?? 0) . '</p>
            <p>Total Amount: KES ' . number_format($total_stats['total_amount'] ?? 0, 2) . '</p>
        </div>
        
        <h2>Detailed Loan Report</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Applicant</th>
                    <th>Contact</th>
                    <th>Amount</th>
                    <th>Purpose</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>';
    
    if (mysqli_num_rows($loans_result) > 0) {
        mysqli_data_seek($loans_result, 0); // Reset pointer to beginning
        while ($loan = mysqli_fetch_assoc($loans_result)) {
            echo '<tr>
                <td>#' . $loan['id'] . '</td>
                <td>' . $loan['full_name'] . '</td>
                <td>' . $loan['email'] . '<br>' . $loan['phone'] . '</td>
                <td>KES ' . number_format($loan['loan_amount'], 2) . '</td>
                <td>' . $loan['purpose'] . '</td>
                <td>' . date('M d, Y', strtotime($loan['application_date'])) . '</td>
                <td>' . ucfirst($loan['status']) . '</td>
            </tr>';
        }
    } else {
        echo '<tr><td colspan="7" style="text-align: center;">No loans found matching the criteria</td></tr>';
    }
    
    echo '</tbody>
        </table>
    </body>
    </html>';
    
    // End output buffering and send content
    ob_end_flush();
    exit;
}

// Function to generate Excel file
function generateExcel($loans_result, $total_stats, $start_date, $end_date, $status) {
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="loan_report_' . date('Y-m-d') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Start output buffering
    ob_start();
    
    // Excel content (HTML table that Excel can open)
    echo '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Loan Report</title>
    </head>
    <body>
        <h1>' . SITE_NAME . ' - Loan Report</h1>
        <p>Period: ' . date('M d, Y', strtotime($start_date)) . ' to ' . date('M d, Y', strtotime($end_date)) . '</p>
        <p>Status: ' . ucfirst($status == 'all' ? 'All Statuses' : $status) . '</p>
        <p>Generated on: ' . date('Y-m-d H:i:s') . '</p>
        
        <h2>Summary</h2>
        <table border="1">
            <tr>
                <th>Total Loans</th>
                <td>' . ($total_stats['total_loans'] ?? 0) . '</td>
            </tr>
            <tr>
                <th>Total Amount</th>
                <td>KES ' . number_format($total_stats['total_amount'] ?? 0, 2) . '</td>
            </tr>
        </table>
        
        <h2>Detailed Loan Report</h2>
        <table border="1">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Applicant</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Amount</th>
                    <th>Purpose</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>';
    
    if (mysqli_num_rows($loans_result) > 0) {
        mysqli_data_seek($loans_result, 0); // Reset pointer to beginning
        while ($loan = mysqli_fetch_assoc($loans_result)) {
            echo '<tr>
                <td>#' . $loan['id'] . '</td>
                <td>' . $loan['full_name'] . '</td>
                <td>' . $loan['email'] . '</td>
                <td>' . $loan['phone'] . '</td>
                <td>KES ' . number_format($loan['loan_amount'], 2) . '</td>
                <td>' . $loan['purpose'] . '</td>
                <td>' . date('M d, Y', strtotime($loan['application_date'])) . '</td>
                <td>' . ucfirst($loan['status']) . '</td>
            </tr>';
        }
    } else {
        echo '<tr><td colspan="8" style="text-align: center;">No loans found matching the criteria</td></tr>';
    }
    
    echo '</tbody>
        </table>
    </body>
    </html>';
    
    // End output buffering and send content
    ob_end_flush();
    exit;
}
?>

