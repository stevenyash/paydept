<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

$timezone = 'Africa/Nairobi';
date_default_timezone_set($timezone);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../tcpdf/tcpdf.php';

// Check if user is logged in and is a Parent
require_login();
require_role('parent');



$parent_id = $_SESSION['user_id'];

// Get parent details
$parent_stmt = $pdo->prepare("SELECT full_name, phone_number, email, national_id FROM Parents WHERE parent_id = ?");
$parent_stmt->execute([$parent_id]);
$parent = $parent_stmt->fetch();

// Get parent's loan statistics
$loan_stats = $pdo->prepare("
    SELECT 
        COUNT(*) AS total_loans,
        COALESCE(SUM(amount_requested),0) AS total_borrowed,
        COALESCE(SUM(amount_disbursed),0) AS total_received,
        COALESCE(AVG(amount_requested),0) AS avg_loan_size,
        SUM(status = 'Disbursed') AS active_loans,
        SUM(status = 'Repayment Active') AS repayment_active,
        SUM(status = 'Cleared') AS cleared_loans,
        SUM(status = 'Pending') AS pending_loans,
        SUM(status = 'Rejected') AS rejected_loans,
        COALESCE((SELECT SUM(amount_paid) 
                  FROM Repayments r 
                  WHERE r.loan_id = l.loan_id),0) AS total_repaid,
        COALESCE((SELECT SUM(amount_paid) 
                  FROM Repayments r 
                  WHERE r.loan_id = l.loan_id)/NULLIF(SUM(amount_disbursed),0)*100,0) AS repayment_rate
    FROM Loans l
    WHERE l.parent_id = ?
");
$loan_stats->execute([$parent_id]);
$stats = $loan_stats->fetch(PDO::FETCH_ASSOC);

// Get recent loans
$recent_loans = $pdo->prepare("
    SELECT 
        l.*,
        s.student_name,
        sc.school_name,
        m.name as mfi_name,
        DATEDIFF(CURRENT_DATE, l.disbursed_date) as days_since_disbursement,
        (SELECT COUNT(*) FROM Repayments r WHERE r.loan_id = l.loan_id AND r.status = 'Paid') as paid_installments,
        (SELECT COUNT(*) FROM Repayments r WHERE r.loan_id = l.loan_id) as total_installments
    FROM Loans l
    LEFT JOIN Students s ON l.student_id = s.student_id
    LEFT JOIN Schools sc ON l.school_id = sc.school_id
    LEFT JOIN MicroFinance m ON l.mfi_id = m.mfi_id
    WHERE l.parent_id = ?
    ORDER BY l.created_at DESC
    LIMIT 10
");
$recent_loans->execute([$parent_id]);
$loans = $recent_loans->fetchAll();

// Create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('PayDebt MicroFinance System');
$pdf->SetAuthor('PayDebt MicroFinance System');
$pdf->SetTitle('Loan Portfolio Summary - ' . $parent['full_name']);
$pdf->SetSubject('Loan Portfolio Report');
$pdf->SetKeywords('PDF, PayDebt MicroFinance System, Loan, Portfolio, Education Financing');

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Set margins - increased bottom margin to prevent overlap
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(TRUE, 40); // Increased bottom margin

// Set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// Colors for styling
$primaryColor = array(0, 102, 204); // Blue
$secondaryColor = array(40, 167, 69); // Green
$accentColor = array(255, 193, 7); // Yellow
$darkColor = array(52, 58, 64); // Dark gray
$lightColor = array(248, 249, 250); // Light gray

// Function to check if we need a new page
function checkPageBreak($pdf, $heightNeeded = 20) {
    if ($pdf->GetY() + $heightNeeded > $pdf->GetPageHeight() - 40) {
        $pdf->AddPage();
        return true;
    }
    return false;
}

// Add a page
$pdf->AddPage();

// Custom Header with Logo
function addCustomHeader($pdf, $parent, $primaryColor, $darkColor) {
    // Logo path - adjust this to your actual logo path
    $logoPath = '../../assets/images/logo.png';
    
    // Check if logo exists, otherwise use text
    if (file_exists($logoPath)) {
        $pdf->Image($logoPath, 15, 10, 30, 0, 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        $pdf->SetXY(50, 12);
    } else {
        $pdf->SetXY(15, 12);
    }
    
    // Company name
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell(0, 8, 'PayDebt MicroFinance System', 0, 1);
    
    // Tagline
    $pdf->SetX(50);
    $pdf->SetFont('helvetica', 'I', 10);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->Cell(0, 6, 'Education Financing System', 0, 1);
    
   
    
    $pdf->SetY(30); // Set consistent Y position after header
}

// Add the custom header
addCustomHeader($pdf, $parent, $primaryColor, $darkColor);

// Main title
$pdf->SetFont('helvetica', 'B', 20);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'LOAN PORTFOLIO SUMMARY', 0, 1, 'C');
$pdf->Ln(5);

// Client information section
checkPageBreak($pdf, 50);
$pdf->SetFillColor($lightColor[0], $lightColor[1], $lightColor[2]);
$pdf->SetDrawColor(200, 200, 200);
$pdf->SetLineWidth(0.3);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, 'CLIENT INFORMATION', 1, 1, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);

$clientInfo = [
    ['Full Name:', $parent['full_name']],
    ['Email:', $parent['email']],
    ['Phone:', $parent['phone_number']],
    ['National ID:', $parent['national_id']],
    ['Report Date:', date('F j, Y, g:i A')],
    ['Client ID:', 'PARENT-' . str_pad($parent_id, 6, '0', STR_PAD_LEFT)]
];

foreach ($clientInfo as $info) {
    $pdf->Cell(40, 7, $info[0], 'L', 0);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 7, $info[1], 'R', 1);
    $pdf->SetFont('helvetica', '', 10);
}
$pdf->Cell(0, 2, '', 'LR', 1);
$pdf->Ln(10);

// Key Metrics
checkPageBreak($pdf, 40);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'FINANCIAL OVERVIEW', 0, 1);
$pdf->Ln(3);

$metrics = [
    ['1', 'Total Loans', number_format($stats['total_loans'] ?? 0)],
    ['2', 'Total Borrowed', 'KES ' . number_format($stats['total_borrowed'] ?? 0)],
    ['3', 'Total Received', 'KES ' . number_format($stats['total_received'] ?? 0)],
    ['4', 'Repayment Rate', number_format($stats['repayment_rate'] ?? 0, 1) . '%'],
    ['5', 'Total Repaid', 'KES ' . number_format($stats['total_repaid'] ?? 0)],
    ['6', 'Active Loans', number_format($stats['active_loans'] ?? 0)]
];

$pdf->SetFont('helvetica', '', 10);
$pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);

foreach ($metrics as $metric) {
    $pdf->Cell(8, 8, $metric[0], 0, 0);
    $pdf->Cell(60, 8, $metric[1], 0, 0);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell(0, 8, $metric[2], 0, 1);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
}
$pdf->Ln(8);

// Loan Status Overview - FIXED PERCENTAGE CALCULATION
checkPageBreak($pdf, 60);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'LOAN STATUS BREAKDOWN', 0, 1);
$pdf->Ln(3);

$statusData = [
    ['Pending', $stats['pending_loans'] ?? 0, [255, 193, 7]],    // Yellow
    ['Active', $stats['active_loans'] ?? 0, [0, 123, 255]],      // Blue
    ['Repaying', $stats['repayment_active'] ?? 0, [40, 167, 69]], // Green
    ['Cleared', $stats['cleared_loans'] ?? 0, [108, 117, 125]],  // Gray
    ['Rejected', $stats['rejected_loans'] ?? 0, [220, 53, 69]]   // Red
];

// FIX: Calculate total loans correctly for percentage
$totalLoans = array_sum(array_column($statusData, 1));
$totalLoans = $totalLoans > 0 ? $totalLoans : 1; // Avoid division by zero

foreach ($statusData as $status) {
    $percentage = ($status[1] / $totalLoans) * 100;
    
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetTextColor($status[2][0], $status[2][1], $status[2][2]);
    $pdf->Cell(40, 8, $status[0], 0, 0);
    
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->Cell(25, 8, $status[1] . ' loans', 0, 0);
    
    // Progress bar background
    $pdf->SetFillColor(220, 220, 220);
    $pdf->Rect(75, $pdf->GetY() + 2, 70, 4, 'F');
    
    // Progress bar fill - limit to 100% maximum
    $barWidth = min(70, 70 * ($percentage / 100));
    $pdf->SetFillColor($status[2][0], $status[2][1], $status[2][2]);
    $pdf->Rect(75, $pdf->GetY() + 2, $barWidth, 4, 'F');
    
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->Cell(0, 8, number_format($percentage, 1) . '%', 0, 1);
}
$pdf->Ln(10);

// Recent Loans Table
if (!empty($loans)) {
    checkPageBreak($pdf, 100); // Reserve more space for table
    
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell(0, 10, 'RECENT LOAN APPLICATIONS', 0, 1);
    $pdf->Ln(3);
    
    // Table header
    $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 9);
    
    $headerWidths = [20, 45, 35, 35, 30, 25];
    $headers = ['Loan ID', 'Student', 'Amount', 'Status', 'Progress', 'Days'];
    
    for ($i = 0; $i < count($headers); $i++) {
        $pdf->Cell($headerWidths[$i], 8, $headers[$i], 1, 0, 'C', true);
    }
    $pdf->Ln();
    
    // Table rows
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->SetFont('helvetica', '', 8);
    
    $fill = false;
    foreach ($loans as $loan) {
        // Check if we need a new page before adding row
        if ($pdf->GetY() > 250) {
            $pdf->AddPage();
            // Re-add table header on new page
            $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('helvetica', 'B', 9);
            for ($i = 0; $i < count($headers); $i++) {
                $pdf->Cell($headerWidths[$i], 8, $headers[$i], 1, 0, 'C', true);
            }
            $pdf->Ln();
            $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
            $pdf->SetFont('helvetica', '', 8);
            $fill = false;
        }
        
        // Alternate row background
        if ($fill) {
            $pdf->SetFillColor(245, 245, 245);
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }
        
        $progress = ($loan['total_installments'] > 0) ? 
            $loan['paid_installments'] . '/' . $loan['total_installments'] : 'N/A';
        
        $days = $loan['days_since_disbursement'] ?? 'N/A';
        
        // Status color coding
        $statusColor = $darkColor;
        switch ($loan['status']) {
            case 'Cleared': $statusColor = [40, 167, 69]; break;
            case 'Disbursed': $statusColor = [0, 123, 255]; break;
            case 'Repayment Active': $statusColor = [255, 193, 7]; break;
            case 'Rejected': $statusColor = [220, 53, 69]; break;
        }
        
        $pdf->Cell($headerWidths[0], 8, '#' . $loan['loan_id'], 1, 0, 'C', $fill);
        $pdf->Cell($headerWidths[1], 8, substr($loan['student_name'], 0, 18), 1, 0, 'L', $fill);
        $pdf->Cell($headerWidths[2], 8, 'KES ' . number_format($loan['amount_requested']), 1, 0, 'R', $fill);
        
        $pdf->SetTextColor($statusColor[0], $statusColor[1], $statusColor[2]);
        $pdf->Cell($headerWidths[3], 8, $loan['status'], 1, 0, 'C', $fill);
        $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
        
        $pdf->Cell($headerWidths[4], 8, $progress, 1, 0, 'C', $fill);
        $pdf->Cell($headerWidths[5], 8, $days !== 'N/A' ? $days . ' days' : 'N/A', 1, 1, 'C', $fill);
        
        $fill = !$fill;
    }
    $pdf->Ln(10);
}

// Summary section
checkPageBreak($pdf, 50);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'PORTFOLIO HIGHLIGHTS', 0, 1);
$pdf->Ln(3);

$highlights = [
    ['>', 'Total Loan Applications', number_format($stats['total_loans'] ?? 0), $primaryColor],
    ['>', 'Total Amount Managed', 'KES ' . number_format($stats['total_borrowed'] ?? 0), $secondaryColor],
    ['>', 'Successful Repayments', 'KES ' . number_format($stats['total_repaid'] ?? 0), $secondaryColor],
    ['>', 'Overall Performance', number_format($stats['repayment_rate'] ?? 0, 1) . '%', $accentColor]
];

$pdf->SetFont('helvetica', '', 10);
foreach ($highlights as $highlight) {
    $pdf->Cell(8, 10, $highlight[0], 0, 0);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->Cell(60, 10, $highlight[1], 0, 0);
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->SetTextColor($highlight[3][0], $highlight[3][1], $highlight[3][2]);
    $pdf->Cell(0, 10, $highlight[2], 0, 1);
    $pdf->SetFont('helvetica', '', 10);
}
$pdf->Ln(8);

// Footer with contact information
checkPageBreak($pdf, 40);
$pdf->SetLineWidth(0.5);
$pdf->SetDrawColor(200, 200, 200);
$pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
$pdf->Ln(5);

$pdf->SetFont('helvetica', 'I', 8);
$pdf->SetTextColor(100, 100, 100);
$pdf->MultiCell(0, 4, 
    "This report was automatically generated by PayDebt Education Financing System on " . date('F j, Y, g:i A') . ".\n" .
    "For any questions or discrepancies, please contact: support@paydebttechsystems.co.ke\n" .
    "Confidentiality Notice: This document contains privileged and confidential information intended solely for the recipient.", 
    0, 'C');



// Close and output PDF document
$pdf->Output('Portfolio_Summary_' . $parent['full_name'] . '_' . date('Y-m-d') . '.pdf', 'I');
?>