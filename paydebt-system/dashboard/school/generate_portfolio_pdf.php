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

// Check if user is logged in and is a School
require_login();
require_role('school');

$school_id = $_SESSION['user_id'];

// Get school details
$school_stmt = $pdo->prepare("SELECT school_name, school_code, contact_person, phone_number FROM Schools WHERE school_id = ?");
$school_stmt->execute([$school_id]);
$school = $school_stmt->fetch();

// Get school statistics
$school_stats = $pdo->prepare("
    SELECT
        -- Total students
        (SELECT COUNT(*) FROM Students WHERE school_id = ?) AS total_students,
        
        -- Parents served
        (SELECT COUNT(DISTINCT parent_id)
         FROM Loans
         WHERE school_id = ? AND status IN ('Disbursed', 'Repayment Active', 'Cleared')) AS parents_served,
        
        -- Total loans and fees received
        (SELECT COUNT(*) 
         FROM Loans
         WHERE school_id = ? AND status IN ('Disbursed', 'Repayment Active', 'Cleared') AND school_confirmation = 'Confirmed') AS total_loans,
         
        (SELECT COALESCE(SUM(amount_disbursed),0)
         FROM Loans
         WHERE school_id = ? AND status IN ('Disbursed', 'Repayment Active', 'Cleared') AND school_confirmation = 'Confirmed') AS total_fees_received,
         
        -- Average loan size
        (SELECT AVG(amount_disbursed)
         FROM Loans
         WHERE school_id = ? AND status IN ('Disbursed', 'Repayment Active', 'Cleared') AND school_confirmation = 'Confirmed') AS avg_loan_size,
        
        -- Active loans
        (SELECT COUNT(*)
         FROM Loans
         WHERE school_id = ? AND status IN ('Disbursed','Repayment Active') AND school_confirmation = 'Confirmed') AS active_loans,
        
        -- Cleared loans
        (SELECT COUNT(*)
         FROM Loans
         WHERE school_id = ? AND status = 'Cleared' AND school_confirmation = 'Confirmed') AS cleared_loans,
        
        -- MFI partners
        (SELECT COUNT(DISTINCT mfi_id)
         FROM Loans
         WHERE school_id = ? AND status IN ('Disbursed', 'Repayment Active', 'Cleared') AND school_confirmation = 'Confirmed') AS mfi_partners,
        
        -- Total repaid and repayment rate
        (SELECT COALESCE(SUM(r.amount_paid),0)
         FROM Loans l
         LEFT JOIN Repayments r ON l.loan_id = r.loan_id
         WHERE l.school_id = ? AND l.status IN ('Disbursed', 'Repayment Active', 'Cleared') AND l.school_confirmation = 'Confirmed') AS total_repaid_by_parents,
         
        (SELECT COALESCE(SUM(r.amount_paid)/NULLIF(SUM(l.amount_disbursed),0)*100,0)
         FROM Loans l
         LEFT JOIN Repayments r ON l.loan_id = r.loan_id
         WHERE l.school_id = ? AND l.status IN ('Disbursed', 'Repayment Active', 'Cleared') AND l.school_confirmation = 'Confirmed') AS overall_repayment_rate
");

$school_stats->execute([
    $school_id, // total_students
    $school_id, // parents_served
    $school_id, // total_loans
    $school_id, // total_fees_received
    $school_id, // avg_loan_size
    $school_id, // active_loans
    $school_id, // cleared_loans
    $school_id, // mfi_partners
    $school_id, // total_repaid_by_parents
    $school_id  // overall_repayment_rate
]);

$stats = $school_stats->fetch(PDO::FETCH_ASSOC);


// Get recent fee receipts
$recent_receipts = $pdo->prepare("
    SELECT 
        l.*,
        p.full_name as parent_name,
        s.student_name,
        m.name as mfi_name,
        l.amount_disbursed as amount_received,
        l.disbursed_date as receipt_date
    FROM Loans l
    JOIN Students s ON l.student_id = s.student_id
    JOIN Parents p ON l.parent_id = p.parent_id
    LEFT JOIN MicroFinance m ON l.mfi_id = m.mfi_id
    WHERE s.school_id = ? AND l.status IN ('Disbursed', 'Repayment Active', 'Cleared')
    ORDER BY l.disbursed_date DESC
    LIMIT 10
");
$recent_receipts->execute([$school_id]);
$receipts = $recent_receipts->fetchAll();

// Get pending fee confirmations
$pending_confirmations = $pdo->prepare("
    SELECT 
        l.*,
        p.full_name as parent_name,
        s.student_name,
        m.name as mfi_name,
        DATEDIFF(CURRENT_DATE, l.disbursed_date) as days_pending
    FROM Loans l
    JOIN Students s ON l.student_id = s.student_id
    JOIN Parents p ON l.parent_id = p.parent_id
    LEFT JOIN MicroFinance m ON l.mfi_id = m.mfi_id
    WHERE s.school_id = ? AND l.status = 'Disbursed' AND l.school_confirmation = 'Pending'
    ORDER BY l.disbursed_date ASC
    LIMIT 5
");
$pending_confirmations->execute([$school_id]);
$pending = $pending_confirmations->fetchAll();

// Get student statistics by grade
$grade_stats = $pdo->prepare("
    SELECT 
        class,
        COUNT(*) as student_count,
        COUNT(DISTINCT l.student_id) as students_with_loans,
        COALESCE(SUM(l.amount_disbursed), 0) as total_received
    FROM Students s
    LEFT JOIN Loans l ON s.student_id = l.student_id AND l.status IN ('Disbursed', 'Repayment Active', 'Cleared')
    WHERE s.school_id = ?
    GROUP BY class
    ORDER BY class
");
$grade_stats->execute([$school_id]);
$grades = $grade_stats->fetchAll();

// Get MFI partners performance
$mfi_stats = $pdo->prepare("
    SELECT 
        m.name as mfi_name,
        COUNT(l.loan_id) as loan_count,
        SUM(l.amount_disbursed) as total_disbursed,
        AVG(l.amount_disbursed) as avg_loan_size,
        COUNT(DISTINCT l.parent_id) as parents_served
    FROM Loans l
    JOIN MicroFinance m ON l.mfi_id = m.mfi_id
    JOIN Students s ON l.student_id = s.student_id
    WHERE s.school_id = ? AND l.status IN ('Disbursed', 'Repayment Active', 'Cleared')
    GROUP BY m.mfi_id, m.name
    ORDER BY total_disbursed DESC
    LIMIT 5
");
$mfi_stats->execute([$school_id]);
$mfi_partners = $mfi_stats->fetchAll();

// Create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('PayDebt MicroFinance System');
$pdf->SetAuthor('PayDebt MicroFinance System');
$pdf->SetTitle('School Portfolio Summary - ' . $school['school_name']);
$pdf->SetSubject('School Portfolio Report');
$pdf->SetKeywords('PDF, PayDebt, School, Portfolio, Education Financing');

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Set margins
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(TRUE, 40);

// Set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// Colors for styling
$primaryColor = array(40, 167, 69); // Green (school theme)
$secondaryColor = array(0, 102, 204); // Blue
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
function addCustomHeader($pdf, $school, $primaryColor, $darkColor) {
    // Logo path
    $logoPath = '../../assets/images/logo.png';
    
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
    $pdf->Cell(0, 6, 'School Portfolio Report', 0, 1);
    
    // Generation time
    $pdf->SetX(50);
    $pdf->SetFont('helvetica', '', 8);
    $pdf->Cell(0, 6, 'Generated: ' . date('F j, Y, g:i A'), 0, 1);
    
  
    
    $pdf->SetY(33);
}

// Add the custom header
addCustomHeader($pdf, $school, $primaryColor, $darkColor);

// Main title
$pdf->SetFont('helvetica', 'B', 20);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'SCHOOL PORTFOLIO SUMMARY', 0, 1, 'C');
$pdf->Ln(5);

// School information section
checkPageBreak($pdf, 50);
$pdf->SetFillColor($lightColor[0], $lightColor[1], $lightColor[2]);
$pdf->SetDrawColor(200, 200, 200);
$pdf->SetLineWidth(0.3);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, 'SCHOOL INFORMATION', 1, 1, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);

$schoolInfo = [
    ['School Name:', $school['school_name']],
    ['School Code:', $school['school_code']],
    ['Contact Person:', $school['contact_person']],
    ['Phone:', $school['phone_number']],
    ['Report Date:', date('F j, Y, g:i A')],
    ['School ID:', 'SCHOOL-' . str_pad($school_id, 6, '0', STR_PAD_LEFT)]
];

foreach ($schoolInfo as $info) {
    $pdf->Cell(40, 7, $info[0], 'L', 0);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 7, $info[1], 'R', 1);
    $pdf->SetFont('helvetica', '', 10);
}
$pdf->Cell(0, 2, '', 'LR', 1);
$pdf->Ln(10);

// Key Metrics for School
checkPageBreak($pdf, 60);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'SCHOOL PERFORMANCE OVERVIEW', 0, 1);
$pdf->Ln(3);

$metrics = [
    ['1', 'Total Students', number_format($stats['total_students'] ?? 0)],
    ['2', 'Parents Served', number_format($stats['parents_served'] ?? 0)],
    ['3', 'Fees Received', 'KES ' . number_format($stats['total_fees_received'] ?? 0)],
    ['4', 'Repayment Rate', number_format($stats['overall_repayment_rate'] ?? 0, 1) . '%'],
    ['5', 'Total Repaid', 'KES ' . number_format($stats['total_repaid_by_parents'] ?? 0)],
    ['6', 'MFI Partners', number_format($stats['mfi_partners'] ?? 0)]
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

// Loan Status Overview for School
checkPageBreak($pdf, 60);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'LOAN STATUS BREAKDOWN', 0, 1);
$pdf->Ln(3);

$statusData = [
    ['Active', $stats['active_loans'] ?? 0, [0, 123, 255]],      // Blue
    ['Repaying', $stats['repayment_active'] ?? 0, [255, 193, 7]], // Yellow
    ['Cleared', $stats['cleared_loans'] ?? 0, [40, 167, 69]],    // Green
];

$totalLoans = array_sum(array_column($statusData, 1));
$totalLoans = $totalLoans > 0 ? $totalLoans : 1;

foreach ($statusData as $status) {
    $percentage = ($status[1] / $totalLoans) * 100;
    
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetTextColor($status[2][0], $status[2][1], $status[2][2]);
    $pdf->Cell(40, 8, $status[0], 0, 0);
    
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->Cell(25, 8, $status[1] . ' loans', 0, 0);
    
    // Progress bar
    $pdf->SetFillColor(220, 220, 220);
    $pdf->Rect(75, $pdf->GetY() + 2, 70, 4, 'F');
    
    $barWidth = min(70, 70 * ($percentage / 100));
    $pdf->SetFillColor($status[2][0], $status[2][1], $status[2][2]);
    $pdf->Rect(75, $pdf->GetY() + 2, $barWidth, 4, 'F');
    
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->Cell(0, 8, number_format($percentage, 1) . '%', 0, 1);
}
$pdf->Ln(10);

// Recent Fee Receipts Table
if (!empty($receipts)) {
    checkPageBreak($pdf, 120);
    
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell(0, 10, 'RECENT FEE RECEIPTS', 0, 1);
    $pdf->Ln(3);
    
    // Table header
    $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 8);
    
    $headerWidths = [18, 40, 35, 35, 25, 30];
    $headers = ['Loan ID', 'Student', 'Parent', 'Amount', 'MFI', 'Date'];
    
    for ($i = 0; $i < count($headers); $i++) {
        $pdf->Cell($headerWidths[$i], 8, $headers[$i], 1, 0, 'C', true);
    }
    $pdf->Ln();
    
    // Table rows
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->SetFont('helvetica', '', 7);
    
    $fill = false;
    foreach ($receipts as $receipt) {
        if ($pdf->GetY() > 250) {
            $pdf->AddPage();
            $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('helvetica', 'B', 8);
            for ($i = 0; $i < count($headers); $i++) {
                $pdf->Cell($headerWidths[$i], 8, $headers[$i], 1, 0, 'C', true);
            }
            $pdf->Ln();
            $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
            $pdf->SetFont('helvetica', '', 7);
            $fill = false;
        }
        
        if ($fill) {
            $pdf->SetFillColor(245, 245, 245);
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }
        
        $pdf->Cell($headerWidths[0], 8, '#' . $receipt['loan_id'], 1, 0, 'C', $fill);
        $pdf->Cell($headerWidths[1], 8, substr($receipt['student_name'], 0, 15), 1, 0, 'L', $fill);
        $pdf->Cell($headerWidths[2], 8, substr($receipt['parent_name'], 0, 15), 1, 0, 'L', $fill);
        $pdf->Cell($headerWidths[3], 8, 'KES ' . number_format($receipt['amount_received']), 1, 0, 'R', $fill);
        $pdf->Cell($headerWidths[4], 8, substr($receipt['mfi_name'] ?? 'N/A', 0, 8), 1, 0, 'C', $fill);
        $pdf->Cell($headerWidths[5], 8, date('M j, Y', strtotime($receipt['receipt_date'])), 1, 1, 'C', $fill);
        
        $fill = !$fill;
    }
    $pdf->Ln(8);
}

// Grade Level Statistics
if (!empty($grades)) {
    checkPageBreak($pdf, 100);
    
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell(0, 10, 'STUDENT STATISTICS BY GRADE', 0, 1);
    $pdf->Ln(3);
    
    // Table header
    $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 8);
    
    // Adjusted column widths to prevent overlap
    $headerWidths = [25, 25, 25, 35, 25, 30]; // Reduced widths
    $headers = ['Class', 'Students', 'Loans', 'Amount', 'Rate', 'Progress'];
    
    for ($i = 0; $i < count($headers); $i++) {
        $pdf->Cell($headerWidths[$i], 8, $headers[$i], 1, 0, 'C', true);
    }
    $pdf->Ln();
    
    // Table rows
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->SetFont('helvetica', '', 8); // Slightly larger font for better readability
    
    $fill = false;
    $count = 1;
    
    foreach ($grades as $grade) {
        // Check for page break before adding row
        if ($pdf->GetY() > 250) {
            $pdf->AddPage();
            // Re-add table header on new page
            $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('helvetica', 'B', 8);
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
        
        $participation_rate = $grade['student_count'] > 0 ? 
            ($grade['students_with_loans'] / $grade['student_count']) * 100 : 0;
        
        // Store current Y position for progress bar
        $currentY = $pdf->GetY();
        
        // Draw all cells first
        $pdf->Cell($headerWidths[0], 8, $grade['class'], 1, 0, 'C', $fill);
        $pdf->Cell($headerWidths[1], 8, number_format($grade['student_count']), 1, 0, 'C', $fill);
        $pdf->Cell($headerWidths[2], 8, number_format($grade['students_with_loans']), 1, 0, 'C', $fill);
        $pdf->Cell($headerWidths[3], 8, 'KES ' . number_format($grade['total_received']), 1, 0, 'R', $fill);
        $pdf->Cell($headerWidths[4], 8, number_format($participation_rate, 1) . '%', 1, 0, 'C', $fill);
        
        // Draw progress bar in the last cell
        $progressBarWidth = $headerWidths[5] - 4; // Leave some padding
        
        // Progress bar background
        $pdf->SetFillColor(220, 220, 220);
        $pdf->Rect($pdf->GetX() + 2, $currentY + 2, $progressBarWidth, 4, 'F');
        
        // Progress bar fill
        $fillWidth = $progressBarWidth * ($participation_rate / 100);
        $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
        $pdf->Rect($pdf->GetX() + 2, $currentY + 2, $fillWidth, 4, 'F');
        
        // Empty cell for progress bar
        $pdf->Cell($headerWidths[5], 8, '', 1, 1, 'C', $fill);
        
        $fill = !$fill;
        $count++;
    }
    $pdf->Ln(8);
}
// MFI Partners Section
if (!empty($mfi_partners)) {
    checkPageBreak($pdf, 80);
    
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell(0, 10, 'MFI PARTNERS PERFORMANCE', 0, 1);
    $pdf->Ln(3);
    
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    
    foreach ($mfi_partners as $mfi) {
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 8, $mfi['mfi_name'], 0, 1);
        
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(40, 6, 'Loans:', 0, 0);
        $pdf->Cell(0, 6, number_format($mfi['loan_count']), 0, 1);
        
        $pdf->Cell(40, 6, 'Amount Disbursed:', 0, 0);
        $pdf->Cell(0, 6, 'KES ' . number_format($mfi['total_disbursed']), 0, 1);
        
        $pdf->Cell(40, 6, 'Parents Served:', 0, 0);
        $pdf->Cell(0, 6, number_format($mfi['parents_served']), 0, 1);
        
        $pdf->Ln(3);
    }
}

// Summary section
checkPageBreak($pdf, 50);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'SCHOOL PORTFOLIO HIGHLIGHTS', 0, 1);
$pdf->Ln(3);

$highlights = [
    ['>', 'Total Students', number_format($stats['total_students'] ?? 0), $primaryColor],
    ['>', 'Total Fees Received', 'KES ' . number_format($stats['total_fees_received'] ?? 0), $secondaryColor],
    ['>', 'Overall Repayment Rate', number_format($stats['overall_repayment_rate'] ?? 0, 1) . '%', $accentColor],
    ['>', 'Active MFI Partners', number_format($stats['mfi_partners'] ?? 0), $primaryColor]
];

$pdf->SetFont('helvetica', '', 10);
foreach ($highlights as $highlight) {
    $pdf->Cell(8, 10, $highlight[0], 0, 0);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->Cell(65, 10, $highlight[1], 0, 0);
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
    "This school portfolio report was automatically generated by PayDebt Education Financing System on " . date('F j, Y, g:i A') . ".\n" .
    "For any questions or discrepancies, please contact: support@paydebttechsystems.co.ke\n" .
    "Confidentiality Notice: This document contains privileged school information intended solely for authorized personnel.", 
    0, 'C');

// Close and output PDF document
$pdf->Output('School_Portfolio_' . $school['school_name'] . '_' . date('Y-m-d') . '.pdf', 'I');
?>