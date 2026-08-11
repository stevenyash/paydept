<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Include TCPDF library
require_once('../../tcpdf/tcpdf.php');

// Check if user is logged in and is an MFI
require_login();
require_role('mfi');

$mfi_id = $_SESSION['user_id'];

// Date validation function
function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

// Get export type and date range
$export_type = $_GET['type'] ?? 'portfolio';
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Validate dates
if (!validateDate($start_date) || !validateDate($end_date)) {
    $start_date = date('Y-m-d', strtotime('-30 days'));
    $end_date = date('Y-m-d');
}

// Ensure end date is not before start date
if (strtotime($end_date) < strtotime($start_date)) {
    $end_date = $start_date;
}

// Get MFI details with contact information
$mfi_query = "SELECT mfi_id, name, email, phone, address, contact_person, created_at FROM MicroFinance WHERE mfi_id = :mfi_id";
$mfi_stmt = $pdo->prepare($mfi_query);
$mfi_stmt->bindParam(':mfi_id', $mfi_id);
$mfi_stmt->execute();
$mfi = $mfi_stmt->fetch(PDO::FETCH_ASSOC);

$companyName = preg_replace('/[^A-Za-z0-9]/', '_', $mfi['name']);

// Set filename based on export type and date range
$filename = $companyName . '_' . $export_type . '_report_' . $start_date . '_to_' . $end_date . '.pdf';

class MYPDF extends TCPDF {
    public $mfi_name = '';
    public $mfi_details = [];
    public $report_title = '';
    public $period = '';
    
    public function setReportDetails($mfi_name, $report_title, $period, $mfi_details = null) {
        $this->mfi_name = $mfi_name;
        $this->report_title = $report_title;
        $this->period = $period;
        $this->mfi_details = $mfi_details;
    }
    
    // Page header
    public function Header() {
        // Get current page width and margins
        $pageWidth = $this->getPageWidth();
        $leftMargin = $this->getOriginalMargins()['left'];
        $rightMargin = $this->getOriginalMargins()['right'];
        $contentWidth = $pageWidth - $leftMargin - $rightMargin;
        
        // Set background color for header
        $this->SetFillColor(245, 245, 245);
        $this->Rect(0, 0, $pageWidth, 60, 'F');
        
        // Logo
        $image_file = '../../assets/images/logo.png';
        $logoWidth = 25;
        if (file_exists($image_file)) {
            $this->Image($image_file, $leftMargin, 8, $logoWidth, '', 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        }
        
        // Company info section - to the right of the logo
        $textStartX = $leftMargin + $logoWidth + 5;
        
        // Main title
        $this->SetFont('helvetica', 'B', 16);
        $this->SetTextColor(0, 51, 102);
        $this->SetXY($textStartX, 8);
        $this->Cell($contentWidth - $logoWidth - 5, 8, 'PAYDEBT MICROFINANCE', 0, 1, 'L');
        
        // Tagline
        $this->SetFont('helvetica', 'I', 9);
        $this->SetTextColor(100, 100, 100);
        $this->SetX($textStartX);
        $this->Cell($contentWidth - $logoWidth - 5, 5, 'Making Education Accessible Through Flexible Financing', 0, 1, 'L');
        
        // MFI Details
        $this->SetFont('helvetica', '', 8);
        $this->SetTextColor(60, 60, 60);
        $this->SetX($textStartX);
        
      
        
        // Information section - Report period and generation date
        $this->SetY(40);
        $this->SetFillColor(255, 255, 255);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('helvetica', '', 9);
        
        $this->SetX($leftMargin);
        $this->Cell($contentWidth/2, 5, $this->period, 0, 0, 'L');
        $this->Cell($contentWidth/2, 5, 'Generated: ' . date('Y-m-d H:i:s'), 0, 1, 'R');
        
        // Line separator before content
        $this->SetLineWidth(0.3);
        $this->SetDrawColor(150, 150, 150);
        $currentY = $this->GetY() + 2;
        $this->Line($leftMargin, $currentY, $pageWidth - $rightMargin, $currentY);

        // Reset Y position for content just below the line
        $this->SetY($currentY + 3);
    }

    public function Footer() {
        $pageWidth   = $this->getPageWidth();
        $leftMargin  = $this->getOriginalMargins()['left'];
        $rightMargin = $this->getOriginalMargins()['right'];
        $contentWidth = $pageWidth - $leftMargin - $rightMargin;

        // Position at 15 mm from bottom
        $this->SetY(-15);

        // Set font and color
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(100, 100, 100);

        // Footer line
        $this->SetLineWidth(0.3);
        $this->SetDrawColor(200, 200, 200);
        $this->Line($leftMargin, $this->GetY(), $pageWidth - $rightMargin, $this->GetY());

        // Footer content
        $this->Ln(2);
        $this->Cell($contentWidth/2, 5, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, 0, 'L');
        $this->Cell($contentWidth/2, 5, 'Confidential - For Internal Use Only', 0, 0, 'R');
    }
}

// Function to calculate optimal column widths based on content
function calculateColumnWidths($headers, $data, $maxWidth) {
    $colCount = count($headers);
    $colWidths = array_fill(0, $colCount, 0);
    
    // Calculate minimum width needed for each column based on header and data
    foreach ($headers as $colIndex => $header) {
        $maxContentLength = strlen($header);
        
        foreach ($data as $row) {
            if (isset($row[$colIndex])) {
                $contentLength = strlen($row[$colIndex]);
                if ($contentLength > $maxContentLength) {
                    $maxContentLength = $contentLength;
                }
            }
        }
        
        // Set width based on content length (with some padding)
        $colWidths[$colIndex] = min($maxWidth * 0.3, $maxContentLength * 1.8);
    }
    
    // Adjust widths to fit page
    $totalWidth = array_sum($colWidths);
    if ($totalWidth > $maxWidth) {
        $ratio = $maxWidth / $totalWidth;
        foreach ($colWidths as &$width) {
            $width *= $ratio;
        }
    }
    
    return $colWidths;
}

// Function to create a professional data table with dynamic column widths
function createProfessionalTable($pdf, $headers, $data, $isLandscape = false) {
    // Get page width (considering margins)
    $leftMargin = $pdf->getOriginalMargins()['left'];
    $rightMargin = $pdf->getOriginalMargins()['right'];
    $pageWidth = $pdf->getPageWidth() - $leftMargin - $rightMargin;
    
    // Calculate optimal column widths
    $colWidths = calculateColumnWidths($headers, $data, $pageWidth);
    
    // Distribute remaining space proportionally if total width is less than page width
    $totalWidth = array_sum($colWidths);
    if ($totalWidth < $pageWidth) {
        $ratio = $pageWidth / $totalWidth;
        foreach ($colWidths as &$width) {
            $width = $width * $ratio;
        }
    }

    // Table header with improved styling
    $pdf->SetFillColor(59, 89, 152);
    $pdf->SetTextColor(255);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetLineWidth(0.2);
    $pdf->SetDrawColor(255, 255, 255);

    foreach ($headers as $i => $header) {
        $pdf->Cell($colWidths[$i], 8, $header, 1, 0, 'C', 1);
    }
    $pdf->Ln();

    // Table data with zebra striping
    $pdf->SetTextColor(0);
    $pdf->SetFont('helvetica', '', 8);

    $fill = false;
    $rowCount = 0;
    
    foreach ($data as $row) {
        // Check for page break
        if ($pdf->GetY() > ($pdf->GetPageHeight() - 30)) {
            $pdf->AddPage();
            
            // Redraw header
            $pdf->SetFillColor(59, 89, 152);
            $pdf->SetTextColor(255);
            $pdf->SetFont('helvetica', 'B', 9);
            foreach ($headers as $i => $header) {
                $pdf->Cell($colWidths[$i], 8, $header, 1, 0, 'C', 1);
            }
            $pdf->Ln();
            $pdf->SetTextColor(0);
            $pdf->SetFont('helvetica', '', 8);
            
            // Reset row counter for zebra striping
            $rowCount = 0;
            $fill = false;
        }

        // Zebra striping - alternate row colors
        if ($rowCount % 2 == 0) {
            $pdf->SetFillColor(245, 245, 245);
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }
        
        foreach ($row as $i => $cell) {
            // Highlight overdue values in red
            if (($headers[$i] == 'Days Overdue' || $headers[$i] == 'Days Overtue') && is_numeric($cell) && $cell > 0) {
                $pdf->SetTextColor(220, 0, 0);
            } else {
                $pdf->SetTextColor(0);
            }
            
            $pdf->Cell($colWidths[$i], 6, $cell, 1, 0, 'L', true);
        }
        $pdf->Ln();
        $rowCount++;
    }

    // Closing line
    $pdf->SetDrawColor(150, 150, 150);
    $pdf->Cell(array_sum($colWidths), 0, '', 'T');
}

// Determine orientation based on report type
$isLandscape = in_array($export_type, ['repayments', 'loans', 'overdue']);

// Create PDF instance with appropriate orientation
$pdf = new MYPDF($isLandscape ? 'L' : 'P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Paydebt Finance System');
$pdf->SetTitle('MFI Report - ' . ucfirst($export_type));
$pdf->SetSubject('Report Export');
$pdf->SetKeywords('PDF, MFI, Report, Paydebt Finance');

// Set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// Set margins - reduced top margin to minimize wasted space
$pdf->SetMargins(15, 55, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(15);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, 25);

// Set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// Set some language-dependent strings
$pdf->setLanguageArray(array(
    'a_meta_language' => 'en',
    'a_meta_dir' => 'ltr',
    'a_meta_charset' => 'UTF-8',
));

// Set font
$pdf->SetFont('helvetica', '', 10);

// Add a page
$pdf->AddPage();

// Export Portfolio Summary
if ($export_type === 'portfolio') {
    $query = "
        SELECT 
            COUNT(*) as total_loans,
            SUM(amount_approved) as total_amount,
            AVG(amount_approved) as avg_loan_size,
            SUM(CASE WHEN status IN ('Disbursed', 'Repayment Active', 'Cleared') THEN amount_approved ELSE 0 END) as total_disbursed,
            SUM(CASE WHEN status IN ('Disbursed', 'Repayment Active') THEN amount_approved ELSE 0 END) as active_portfolio,
            SUM(CASE WHEN status = 'Cleared' THEN amount_approved ELSE 0 END) as completed_loans,
            SUM(CASE WHEN status = 'Declined' THEN 1 ELSE 0 END) as declined_loans,
            SUM(CASE WHEN status = 'Approved (Pending Acceptance)' THEN amount_approved ELSE 0 END) as pending_acceptance
        FROM Loans 
        WHERE mfi_id = :mfi_id
        AND created_at BETWEEN :start_date AND DATE_ADD(:end_date, INTERVAL 1 DAY)
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':mfi_id', $mfi_id);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->execute();
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $pdf->setReportDetails(
        $mfi['name'],
        'Portfolio Summary Report', 
        'Period: ' . $start_date . ' to ' . $end_date,
        $mfi 
    );
    
// --- Portfolio header & MFI details (replace previous block) ---
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, 'Portfolio Overview', 0, 1, 'L');
$pdf->Ln(2);

// Ensure $mfi exists and map to $mfi_details safely
$mfi_details = (isset($mfi) && is_array($mfi)) ? $mfi : [
    'name' => ($companyName ?? ''),
    'email' => '',
    'phone' => '',
    'address' => '',
    'contact_person' => ''
];

// Escape values for safe HTML output
$name = htmlspecialchars($mfi_details['name'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE);
$email = htmlspecialchars($mfi_details['email'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE);
$phone = htmlspecialchars($mfi_details['phone'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE);
$address = htmlspecialchars($mfi_details['address'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE);
$contact_person = htmlspecialchars($mfi_details['contact_person'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE);

// Build HTML table of details (compact, readable)
$html  = '<table cellpadding="2" cellspacing="0" border="0" style="font-size:10px;width:100%;">';
$html .= "<tr><td style=\"font-weight:bold;width:90px;\">MFI Name: </td><td>{$name}</td></tr>";
if (!empty($contact_person)) {
    $html .= "<tr><td style=\"font-weight:bold;\">Contact Person:</td><td>{$contact_person}</td></tr>";
}
if ($email || $phone) {
    $html .= "<tr><td style=\"font-weight:bold;\">Email Account:</td><td>{$email}</td></tr>";
}

if ($phone){
     $html .= "<tr><td style=\"font-weight:bold;\">Phone Number:</td><td>+254$phone</td></tr>";
}

if (!empty($address)) {
    $html .= "<tr><td style=\"font-weight:bold;vertical-align:top;\">Address:</td><td>" . nl2br($address) . "</td></tr>";
}



$html .= '</table>';

// Wrap in a subtle boxed panel
$boxHtml = '<div style="padding:8px;border-bottom:1px solid #dcdcdc;border-radius:4px;">' . $html . '</div>';

// Output the boxed MFI details
$pdf->SetFont('helvetica', '', 9);
$pdf->writeHTMLCell(0, 0, '', '', $boxHtml, 0, 1, false, true, 'L', true);
$pdf->Ln(6);

    
    $pdf->SetFillColor(245, 245, 245);
    $pdf->SetTextColor(0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetLineWidth(0.3);
    
    // Create summary data
    $summaryData = array(
        array('Total Loans', $data['total_loans'] ?? 0),
        array('Total Amount', 'KES ' . number_format($data['total_amount'] ?? 0, 2)),
        array('Average Loan Size', 'KES ' . number_format($data['avg_loan_size'] ?? 0, 2)),
        array('Total Disbursed', 'KES ' . number_format($data['total_disbursed'] ?? 0, 2)),
        array('Active Portfolio', 'KES ' . number_format($data['active_portfolio'] ?? 0, 2)),
        array('Completed Loans', 'KES ' . number_format($data['completed_loans'] ?? 0, 2)),
        array('Declined Loans', $data['declined_loans'] ?? 0),
        array('Pending Acceptance', 'KES ' . number_format($data['pending_acceptance'] ?? 0, 2))
    );
    
    // Create summary table
    foreach ($summaryData as $row) {
        $pdf->SetFillColor(240, 240, 240);
        $pdf->Cell(90, 8, $row[0], 1, 0, 'L', true);
        $pdf->SetFillColor(255, 255, 255);
        $pdf->Cell(90, 8, $row[1], 1, 1, 'L', true);
    }
}

// Export Repayment Report
elseif ($export_type === 'repayments') {
    $query = "
        SELECT 
            l.loan_id,
            p.full_name as parent_name,
            s.school_name,
            st.student_name,
            r.installment_no,
            r.amount_due,
            r.amount_paid,
            r.due_date,
            r.paid_date,
            r.status,
            DATEDIFF(CURDATE(), r.due_date) as days_overdue
        FROM Repayments r
        JOIN Loans l ON r.loan_id = l.loan_id
        JOIN Parents p ON l.parent_id = p.parent_id
        JOIN Schools s ON l.school_id = s.school_id
        JOIN Students st ON l.student_id = st.student_id
        WHERE l.mfi_id = :mfi_id
        AND r.due_date BETWEEN :start_date AND :end_date
        ORDER BY r.due_date DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':mfi_id', $mfi_id);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->execute();
    $repayments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $pdf->setReportDetails(
        $mfi['name'],
        'Repayment Report', 
        'Period: ' . $start_date . ' to ' . $end_date,
        $mfi 
    );
    
    // Prepare table data
    $tableData = array();
    foreach ($repayments as $row) {
        $paidDate = !empty($row['paid_date']) ? $row['paid_date'] : 'Not Paid';
        $daysOverdue = $row['days_overdue'] > 0 ? $row['days_overdue'] : 0;
        
        $tableData[] = array(
            $row['loan_id'],
            substr($row['loan_reference'], 0, 20),
            substr($row['parent_name'], 0, 20),
            substr($row['school_name'], 0, 20),
            substr($row['student_name'], 0, 20),
            $row['installment_no'],
            'KES ' . number_format($row['amount_due'], 2),
            'KES ' . number_format($row['amount_paid'], 2),
            $row['due_date'],
            $paidDate,
            $row['status'],
            $daysOverdue
        );
    }
    
    // Table headers
    $headers = array(
        'Loan ID',
        'Reference No',
        'Parent Name',
        'School',
        'Student',
        'Installment No.',
        'Amt Due',
        'Amt Paid',
        'Due Date',
        'Date Paid',
        'Status',
        'Days Overdue'
    );
    
    // Create professional table
    createProfessionalTable($pdf, $headers, $tableData, true);
}

// Export Loan Details
elseif ($export_type === 'loans') {
    $query = "
        SELECT 
            l.loan_id,
            l.loan_reference,
            l.status,
            p.full_name as parent_name,
            p.phone_number,
            p.email,
            s.school_name,
            st.student_name,
            st.class,
            st.admission_number,
            l.amount_requested,
            l.amount_approved,
            l.interest_rate,
            l.repayment_period,
            l.created_at,
            l.disbursed_date,
            l.approval_date
        FROM Loans l
        JOIN Parents p ON l.parent_id = p.parent_id
        JOIN Schools s ON l.school_id = s.school_id
        JOIN Students st ON l.student_id = st.student_id
        WHERE l.mfi_id = :mfi_id
        AND l.created_at BETWEEN :start_date AND DATE_ADD(:end_date, INTERVAL 1 DAY)
        ORDER BY l.created_at DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':mfi_id', $mfi_id);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->execute();
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Set report details for header
    $pdf->setReportDetails(
        $mfi['name'],
        'Loans Report',
        'Period: ' . $start_date . ' to ' . $end_date,
        $mfi
    );
    
    // Prepare table data
    $tableData = array();
    foreach ($loans as $row) {
        $tableData[] = array(
            $row['loan_id'],
            substr($row['loan_reference'], 0, 20),
            $row['status'],
            substr($row['parent_name'], 0, 20),
            $row['phone_number'],
            substr($row['student_name'], 0, 20),
            'KES ' . number_format($row['amount_requested'], 2),
            'KES ' . number_format($row['amount_approved'], 2),
            $row['interest_rate'] . '%',
            $row['repayment_period'] . ' months',
            $row['created_at'],
            $row['disbursed_date'] ?? 'Not Disbursed',
        );
    }

    // Table headers
    $headers = array(
        'ID',
        'Ref. No',
        'Status',
        'Parent',
        'Phone',
        'Student',
        'Amount R.',
        'Amount A.',
        'I. Rate',
        'R. Period',
        'A. Date',
        'Dis. Date'
    );
    
    // Create professional table
    createProfessionalTable($pdf, $headers, $tableData, true);
}

// Export Status Distribution
elseif ($export_type === 'status') {
    $query = "
        SELECT 
            status,
            COUNT(*) as count,
            SUM(amount_approved) as amount
        FROM Loans 
        WHERE mfi_id = :mfi_id
        AND created_at BETWEEN :start_date AND DATE_ADD(:end_date, INTERVAL 1 DAY)
        GROUP BY status
        ORDER BY count DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':mfi_id', $mfi_id);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->execute();
    $statusData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate total for percentage
    $total_count = 0;
    $total_amount = 0;
    foreach ($statusData as $row) {
        $total_count += $row['count'];
        $total_amount += $row['amount'];
    }
    
    // Set report details for header
    $pdf->setReportDetails(
        $mfi['name'],
        'Status Summary Report',
        'Period: ' . $start_date . ' to ' . $end_date,
        $mfi
    );
    
    // Prepare table data
    $tableData = array();
    foreach ($statusData as $row) {
        $percentage = $total_count > 0 ? ($row['count'] / $total_count) * 100 : 0;
        
        $tableData[] = array(
            $row['status'],
            $row['count'],
            'KES ' . number_format($row['amount'], 2),
            number_format($percentage, 2) . '%'
        );
    }
    
    // Add total row
    $tableData[] = array(
        'TOTAL',
        $total_count,
        'KES ' . number_format($total_amount, 2),
        '100%'
    );
    
    // Table headers
    $headers = array('Status', 'Count', 'Amount', 'Percentage');
    
    // Create professional table
    createProfessionalTable($pdf, $headers, $tableData);
}

// Export Overdue Loans
elseif ($export_type === 'overdue') {
    $query = "
        SELECT 
            l.loan_id,
            p.full_name as parent_name,
            s.school_name,
            st.student_name,
            l.amount_approved,
            r.installment_no,
            r.amount_due,
            r.due_date,
            DATEDIFF(CURDATE(), r.due_date) as days_overdue
        FROM Repayments r
        JOIN Loans l ON r.loan_id = l.loan_id
        JOIN Parents p ON l.parent_id = p.parent_id
        JOIN Schools s ON l.school_id = s.school_id
        JOIN Students st ON l.student_id = st.student_id
        WHERE l.mfi_id = :mfi_id
        AND r.status = 'Overdue'
        ORDER BY days_overdue DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':mfi_id', $mfi_id);
    $stmt->execute();
    $overdueLoans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Set report details for header
    $pdf->setReportDetails(
        $mfi['name'],
        'Overdue Report',
        'Period: ' . $start_date . ' to ' . $end_date,
        $mfi
    );
    
    // Prepare table data
    $tableData = array();
    foreach ($overdueLoans as $row) {
        $tableData[] = array(
            $row['loan_id'],
            substr($row['loan_reference'], 0, 20),
            substr($row['parent_name'], 0, 20),
            substr($row['school_name'], 0, 20),
            substr($row['student_name'], 0, 20),
            'KES ' . number_format($row['amount_approved'], 2),
            $row['installment_no'],
            'KES ' . number_format($row['amount_due'], 2),
            $row['due_date'],
            $row['days_overdue']
        );
    }
    
    // Table headers
    $headers = array(
        'Loan ID',
        'Reference No',
        'Parent Name',
        'School',
        'Student',
        'Loan Amount',
        'Installment',
        'Amount Due',
        'Due Date',
        'Days Overdue'
    );
    
    // Create professional table
    createProfessionalTable($pdf, $headers, $tableData, true);
}

// If invalid export type, redirect back to reports page
else {
    header('Location: reports.php');
    exit();
}

// Close and output PDF document
$pdf->Output($filename, 'D');
exit();