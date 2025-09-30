<?php
include '../../includes/config.php';

// Check if user is logged in and is committee
if (!isLoggedIn()) {
    redirectTo('../../login.php');
} elseif ($_SESSION['user_type'] != 'committee') {
    setMessage("You don't have permission to access this page.", "error");
    redirectTo('../../index.php');
}

// Get export parameters
$format = isset($_GET['format']) ? $_GET['format'] : 'pdf';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query with filters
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

// Execute query
$loans_result = mysqli_query($conn, $query);

// Get summary statistics
$stats_query = "SELECT 
                COUNT(*) as total_loans,
                SUM(loan_amount) as total_amount,
                AVG(loan_amount) as average_amount
                FROM loans 
                WHERE 1=1";

if (!empty($start_date)) {
    $stats_query .= " AND DATE(application_date) >= '$start_date'";
}

if (!empty($end_date)) {
    $stats_query .= " AND DATE(application_date) <= '$end_date'";
}

if (!empty($status) && $status != 'all') {
    $stats_query .= " AND status = '$status'";
}

$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Format the report title
$report_title = "Loan Report";
if ($status != 'all') {
    $report_title .= " - " . ucfirst($status) . " Loans";
}
$report_title .= " (" . date('M d, Y', strtotime($start_date)) . " to " . date('M d, Y', strtotime($end_date)) . ")";

// Export as PDF
if ($format == 'pdf') {
    // Include TCPDF library
    require_once('../../vendor/tcpdf/tcpdf.php');

    // Create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

    // Set document information
    $pdf->SetCreator(SITE_NAME);
    $pdf->SetAuthor('Committee');
    $pdf->SetTitle($report_title);
    $pdf->SetSubject('Loan Report');
    $pdf->SetKeywords('Loan, Report, Committee');

    // Set default header data
    $pdf->SetHeaderData('', 0, SITE_NAME . ' - Committee', $report_title);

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

    // Set image scale factor
    $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

    // Add a page
    $pdf->AddPage();

    // Summary statistics
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'Summary Statistics', 0, 1);
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Cell(0, 8, 'Total Loans: ' . number_format($stats['total_loans']), 0, 1);
    $pdf->Cell(0, 8, 'Total Amount: KES ' . number_format($stats['total_amount'], 2), 0, 1);
    $pdf->Cell(0, 8, 'Average Loan Amount: KES ' . number_format($stats['average_amount'], 2), 0, 1);
    $pdf->Ln(10);

    // Table header
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(15, 10, 'ID', 1, 0, 'C', 1);
    $pdf->Cell(40, 10, 'Applicant', 1, 0, 'C', 1);
    $pdf->Cell(40, 10, 'Contact', 1, 0, 'C', 1);
    $pdf->Cell(30, 10, 'Amount', 1, 0, 'C', 1);
    $pdf->Cell(30, 10, 'Date', 1, 0, 'C', 1);
    $pdf->Cell(30, 10, 'Status', 1, 1, 'C', 1);

    // Table data
    $pdf->SetFont('helvetica', '', 10);
    if (mysqli_num_rows($loans_result) > 0) {
        mysqli_data_seek($loans_result, 0); // Reset pointer to beginning
        while ($loan = mysqli_fetch_assoc($loans_result)) {
            $pdf->Cell(15, 10, '#' . $loan['id'], 1, 0, 'C');
            $pdf->Cell(40, 10, $loan['full_name'], 1, 0, 'L');
            $pdf->Cell(40, 10, $loan['email'], 1, 0, 'L');
            $pdf->Cell(30, 10, 'KES ' . number_format($loan['loan_amount'], 2), 1, 0, 'R');
            $pdf->Cell(30, 10, date('M d, Y', strtotime($loan['application_date'])), 1, 0, 'C');
            $pdf->Cell(30, 10, ucfirst($loan['status']), 1, 1, 'C');
        }
    } else {
        $pdf->Cell(185, 10, 'No loans found matching the criteria', 1, 1, 'C');
    }

    // Output the PDF
    $pdf->Output('loan_report_' . date('Y-m-d') . '.pdf', 'D');
    exit;
}

// Export as Excel
elseif ($format == 'excel') {
    // Include PhpSpreadsheet library
    require_once('../../vendor/phpspreadsheet/autoload.php');

    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

    // Create new Spreadsheet object
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Set document properties
    $spreadsheet->getProperties()
        ->setCreator(SITE_NAME)
        ->setLastModifiedBy('Committee')
        ->setTitle($report_title)
        ->setSubject('Loan Report')
        ->setDescription('Loan report generated by the committee')
        ->setKeywords('loan report committee')
        ->setCategory('Reports');

    // Set report title
    $sheet->setCellValue('A1', SITE_NAME . ' - Committee');
    $sheet->setCellValue('A2', $report_title);
    $sheet->mergeCells('A1:F1');
    $sheet->mergeCells('A2:F2');
    $sheet->getStyle('A1:A2')->getFont()->setBold(true);
    $sheet->getStyle('A1')->getFont()->setSize(16);
    $sheet->getStyle('A2')->getFont()->setSize(14);

    // Set summary statistics
    $sheet->setCellValue('A4', 'Summary Statistics');
    $sheet->getStyle('A4')->getFont()->setBold(true);
    $sheet->setCellValue('A5', 'Total Loans:');
    $sheet->setCellValue('B5', $stats['total_loans']);
    $sheet->setCellValue('A6', 'Total Amount:');
    $sheet->setCellValue('B6', 'KES ' . number_format($stats['total_amount'], 2));
    $sheet->setCellValue('A7', 'Average Loan Amount:');
    $sheet->setCellValue('B7', 'KES ' . number_format($stats['average_amount'], 2));

    // Set table header
    $sheet->setCellValue('A9', 'ID');
    $sheet->setCellValue('B9', 'Applicant');
    $sheet->setCellValue('C9', 'Email');
    $sheet->setCellValue('D9', 'Phone');
    $sheet->setCellValue('E9', 'Amount');
    $sheet->setCellValue('F9', 'Purpose');
    $sheet->setCellValue('G9', 'Date');
    $sheet->setCellValue('H9', 'Status');
    $sheet->getStyle('A9:H9')->getFont()->setBold(true);

    // Set table data
    $row = 10;
    if (mysqli_num_rows($loans_result) > 0) {
        mysqli_data_seek($loans_result, 0); // Reset pointer to beginning
        while ($loan = mysqli_fetch_assoc($loans_result)) {
            $sheet->setCellValue('A' . $row, '#' . $loan['id']);
            $sheet->setCellValue('B' . $row, $loan['full_name']);
            $sheet->setCellValue('C' . $row, $loan['email']);
            $sheet->setCellValue('D' . $row, $loan['phone']);
            $sheet->setCellValue('E' . $row, 'KES ' . number_format($loan['loan_amount'], 2));
            $sheet->setCellValue('F' . $row, $loan['purpose']);
            $sheet->setCellValue('G' . $row, date('M d, Y', strtotime($loan['application_date'])));
            $sheet->setCellValue('H' . $row, ucfirst($loan['status']));
            $row++;
        }
    } else {
        $sheet->setCellValue('A10', 'No loans found matching the criteria');
        $sheet->mergeCells('A10:H10');
    }

    // Auto size columns
    foreach (range('A', 'H') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // Create writer and output file
    $writer = new Xlsx($spreadsheet);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="loan_report_' . date('Y-m-d') . '.xlsx"');
    header('Cache-Control: max-age=0');
    $writer->save('php://output');
    exit;
}

// If format is not supported, redirect back to reports page
else {
    setMessage("Unsupported export format.", "error");
    redirectTo('reports.php');
}
?>
