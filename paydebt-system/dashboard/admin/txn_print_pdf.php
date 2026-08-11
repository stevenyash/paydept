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

// Check if user is logged in and is an admin
require_login();
require_role('admin');

$admin_id = $_SESSION['user_id'];

// Get admin details
$admin_stmt = $pdo->prepare("SELECT full_name, email, role FROM Admins WHERE admin_id = ?");
$admin_stmt->execute([$admin_id]);
$admin = $admin_stmt->fetch();

// Get filter parameters from GET request
$type = $_GET['type'] ?? '';
$status = $_GET['status'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Build query with filters
$where_conditions = ["1 = 1"];
$params = [];

if (!empty($type)) {
    $where_conditions[] = "txn_type = :type";
    $params[':type'] = $type;
}

if (!empty($status)) {
    $where_conditions[] = "status = :status";
    $params[':status'] = $status;
}

if (!empty($start_date)) {
    $where_conditions[] = "DATE(txn_date) >= :start_date";
    $params[':start_date'] = $start_date;
}

if (!empty($end_date)) {
    $where_conditions[] = "DATE(txn_date) <= :end_date";
    $params[':end_date'] = $end_date;
}

$where_clause = implode(' AND ', $where_conditions);

// Get all transactions (no pagination for PDF)
$query = "SELECT t.*, 
                 COALESCE(l.loan_id, 'N/A') as loan_id,
                 COALESCE(l.loan_reference, 'N/A') as loan_reference,
                 CASE 
                   WHEN t.payer_type = 'Parent' THEN p.full_name
                   WHEN t.payer_type = 'MFI' THEN m.name
                   WHEN t.payer_type = 'School' THEN s.school_name
                   WHEN t.payer_type = 'Admin' THEN a.full_name
                   ELSE 'System'
                 END as payer_name
          FROM Transactions t
          LEFT JOIN Loans l ON t.loan_id = l.loan_id
          LEFT JOIN Parents p ON t.payer_type = 'Parent' AND t.payer_id = p.parent_id
          LEFT JOIN MicroFinance m ON t.payer_type = 'MFI' AND t.payer_id = m.mfi_id
          LEFT JOIN Schools s ON t.payer_type = 'School' AND t.payer_id = s.school_id
          LEFT JOIN Admins a ON t.payer_type = 'Admin' AND t.payer_id = a.admin_id
          WHERE $where_clause 
          ORDER BY t.txn_date DESC";

$stmt = $pdo->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get summary statistics
$summary_query = "SELECT 
                    COUNT(*) as total_count,
                    COALESCE(SUM(CASE WHEN status IN ('Success', 'Completed') THEN amount ELSE 0 END), 0) AS total_amount,
                    SUM(CASE WHEN status IN ('Success', 'Completed') THEN 1 ELSE 0 END) AS success_count,
                    SUM(CASE WHEN status IN ('Success', 'Completed') THEN amount ELSE 0 END) AS success_amount,
                    SUM(CASE WHEN status = 'Failed' THEN 1 ELSE 0 END) as failed_count,
                    SUM(CASE WHEN status IN ('Pending', 'Failed') THEN 1 ELSE 0 END) AS pending_count
                  FROM Transactions 
                  WHERE $where_clause";
$summary_stmt = $pdo->prepare($summary_query);
foreach ($params as $key => $value) {
    $summary_stmt->bindValue($key, $value);
}
$summary_stmt->execute();
$summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);

// Create new PDF document with landscape orientation for wider tables
$pdf = new TCPDF('L', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('PayDebt MicroFinance System');
$pdf->SetAuthor('PayDebt MicroFinance System');
$pdf->SetTitle('Transaction History Report - ' . $admin['full_name']);
$pdf->SetSubject('Transaction History Report');
$pdf->SetKeywords('PDF, PayDebt, Transactions, History, Report');

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Set margins - smaller margins for landscape
$pdf->SetMargins(10, 15, 10);
$pdf->SetAutoPageBreak(TRUE, 30);

// Set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// Colors for styling
$primaryColor = array(0, 102, 204); // Blue
$secondaryColor = array(40, 167, 69); // Green
$warningColor = array(255, 193, 7); // Yellow
$dangerColor = array(220, 53, 69); // Red
$infoColor = array(23, 162, 184); // Info blue
$darkColor = array(52, 58, 64); // Dark gray
$lightColor = array(248, 249, 250); // Light gray

// Function to check if we need a new page
function checkPageBreak($pdf, $heightNeeded = 20) {
    if ($pdf->GetY() + $heightNeeded > $pdf->GetPageHeight() - 30) {
        $pdf->AddPage();
        return true;
    }
    return false;
}

// Add a page
$pdf->AddPage();

// Custom Header for landscape
function addCustomHeader($pdf, $admin, $primaryColor, $darkColor, $filters) {
    // Logo path
    $logoPath = '../../assets/images/logo.png';
    
    if (file_exists($logoPath)) {
        $pdf->Image($logoPath, 10, 10, 25, 0, 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        $pdf->SetXY(40, 12);
    } else {
        $pdf->SetXY(10, 12);
    }
    
    // Company name
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell(0, 8, 'PayDebt MicroFinance System', 0, 1);
    
    // Report title
    $pdf->SetX(40);
    $pdf->SetFont('helvetica', 'I', 9);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->Cell(0, 6, 'Transaction History Report', 0, 1);
    
    // Generation time
    $pdf->SetX(40);
    $pdf->SetFont('helvetica', '', 7);
    $pdf->Cell(0, 6, 'Generated: ' . date('F j, Y, g:i A'), 0, 1);
    
    // Applied filters
    if (!empty($filters)) {
        $pdf->SetX(40);
        $pdf->Cell(0, 6, 'Filters: ' . $filters, 0, 1);
    }
    
    $pdf->Ln(3);
}

// Build filter description
$filter_desc = [];
if (!empty($type)) $filter_desc[] = "Type: $type";
if (!empty($status)) $filter_desc[] = "Status: $status";
if (!empty($start_date)) $filter_desc[] = "From: $start_date";
if (!empty($end_date)) $filter_desc[] = "To: $end_date";
$filters_text = !empty($filter_desc) ? implode(', ', $filter_desc) : 'All Transactions';

// Add the custom header
addCustomHeader($pdf, $admin, $primaryColor, $darkColor, $filters_text);

// Main title
$pdf->SetFont('helvetica', 'B', 16);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 8, 'TRANSACTION HISTORY REPORT', 0, 1, 'C');
$pdf->Ln(3);

checkPageBreak($pdf, 40);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, 'SUMMARY', 0, 1, 'L', false);


// Format currency function for PDF
function formatCurrencyPDF($amount) {
    if ($amount == 0) return 'KES 0';
    if ($amount >= 1000000000) {
        return 'KES ' . round($amount / 1000000000, 1) . 'B';
    } elseif ($amount >= 1000000) {
        return 'KES ' . round($amount / 1000000, 1) . 'M';
    } elseif ($amount >= 1000) {
        return 'KES ' . round($amount / 1000) . 'K';
    } else {
        return 'KES ' . number_format($amount, 0);
    }
}

$pdf->SetFont('helvetica', '', 8);
$pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);


$summaryData = [
    ['Total Txns:', number_format($summary['total_count'])],
    ['Total Amount:', formatCurrencyPDF($summary['total_amount'])],
    ['Successful:', number_format($summary['success_count'])],
    ['Pending/Failed:', number_format($summary['pending_count'])],
    ['Success Rate:', $summary['total_count'] > 0 ? number_format(($summary['success_count'] / $summary['total_count']) * 100, 1) . '%' : '0%']
];

$cellWidth = 25;
$pdf->SetFont('helvetica', 'B', 8);
foreach ($summaryData as $index => $data) {
    $x = $pdf->GetX();
    $y = $pdf->GetY();
    
    if ($index > 0 && $index % 5 == 0) {
        $pdf->Ln(6);
    }
    
    // Remove borders by setting the 4th parameter to 0
    $pdf->Cell($cellWidth, 6, $data[0], 0, 0, 'L');
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell($cellWidth, 6, $data[1], 0, 0, 'L');
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
}
$pdf->Ln(10);


// Transaction List Table - Optimized for landscape
if (!empty($transactions)) {
    checkPageBreak($pdf, 50);
    
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell(0, 8, 'TRANSACTION DETAILS', 0, 1);
    $pdf->Ln(2);
    
    // Optimized column widths for landscape (total ~270mm)
    $headerWidths = [10, 18, 25, 40, 25, 20, 20, 20, 25, 25]; // Total: 228mm
    $headers = ['#', 'Txn ID', 'Type', 'Payer', 'Amount', 'Method', 'Status', 'Date', 'Loan Ref', 'Payer Type'];
    
    // Table header
    $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 6);
    
    for ($i = 0; $i < count($headers); $i++) {
        $pdf->Cell($headerWidths[$i], 6, $headers[$i], 1, 0, 'C', true);
    }
    $pdf->Ln();
    
    // Table rows
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->SetFont('helvetica', '', 5.5); // Smaller font for more content
    
    $fill = false;
    $count = 1;
    
    foreach ($transactions as $txn) {
        if ($pdf->GetY() > 180) { // Lower threshold for landscape
            $pdf->AddPage();
            // Reprint header on new page
            $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('helvetica', 'B', 6);
            for ($i = 0; $i < count($headers); $i++) {
                $pdf->Cell($headerWidths[$i], 6, $headers[$i], 1, 0, 'C', true);
            }
            $pdf->Ln();
            $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
            $pdf->SetFont('helvetica', '', 5.5);
            $fill = false;
        }
        
        if ($fill) {
            $pdf->SetFillColor(245, 245, 245);
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }
        
        // Determine status color
        $statusColor = $darkColor;
        if (stripos($txn['status'], 'success') !== false || stripos($txn['status'], 'complet') !== false) {
            $statusColor = $secondaryColor;
        } elseif (stripos($txn['status'], 'fail') !== false) {
            $statusColor = $dangerColor;
        } elseif (stripos($txn['status'], 'pend') !== false) {
            $statusColor = $warningColor;
        }
        
        // Determine type color and abbreviation
        $typeColor = $darkColor;
        $typeAbbr = $txn['txn_type'];
        
        // Abbreviate long type names
        if (strlen($typeAbbr) > 8) {
            $typeAbbr = substr($typeAbbr, 0, 8);
        }
        
        switch (strtolower($txn['txn_type'])) {
            case 'access fee': 
                $typeColor = $primaryColor;
                $typeAbbr = 'Access';
                break;
            case 'disbursement': 
                $typeColor = $secondaryColor;
                $typeAbbr = 'Disburse';
                break;
            case 'repayment': 
                $typeColor = $infoColor;
                $typeAbbr = 'Repay';
                break;
            case 'reversal': 
                $typeColor = $dangerColor;
                $typeAbbr = 'Reverse';
                break;
            case 'adjustment': 
                $typeColor = $warningColor;
                $typeAbbr = 'Adjust';
                break;
            case 'confirmation':
                $typeColor = array(102, 16, 242); // Purple
                $typeAbbr = 'Confirm';
                break;
        }
        
        // Row data
        $pdf->Cell($headerWidths[0], 6, $count++, 1, 0, 'C', $fill);
        $pdf->Cell($headerWidths[1], 6, substr($txn['transaction_id'] ?? 'N/A', 0, 6), 1, 0, 'C', $fill);
        
        // Transaction Type with color
        $pdf->SetTextColor($typeColor[0], $typeColor[1], $typeColor[2]);
        $pdf->Cell($headerWidths[2], 6, $typeAbbr, 1, 0, 'C', $fill);
        $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
        
        // Payer name (truncated if too long)
        $payerName = $txn['payer_name'] ?: 'System';
        if (strlen($payerName) > 15) {
            $payerName = substr($payerName, 0, 15) . '...';
        }
        $pdf->Cell($headerWidths[3], 6, $payerName, 1, 0, 'L', $fill);
        
        // Amount
        $pdf->Cell($headerWidths[4], 6, formatCurrencyPDF($txn['amount']), 1, 0, 'R', $fill);
        
        // Payment method (abbreviated)
        $method = $txn['payment_method'] ?: 'N/A';
        if (strlen($method) > 6) {
            $method = substr($method, 0, 6);
        }
        $pdf->Cell($headerWidths[5], 6, $method, 1, 0, 'C', $fill);
        
        // Status with color
        $statusAbbr = $txn['status'];
        if (strlen($statusAbbr) > 6) {
            $statusAbbr = substr($statusAbbr, 0, 6);
        }
        $pdf->SetTextColor($statusColor[0], $statusColor[1], $statusColor[2]);
        $pdf->Cell($headerWidths[6], 6, $statusAbbr, 1, 0, 'C', $fill);
        $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
        
        // Date (abbreviated)
        $pdf->Cell($headerWidths[7], 6, date('M j, y', strtotime($txn['txn_date'])), 1, 0, 'C', $fill);
        
        // Loan reference
        $loanRef = $txn['loan_reference'] ?? 'N/A';
        if (strlen($loanRef) > 8) {
            $loanRef = substr($loanRef, 0, 8);
        }
        $pdf->Cell($headerWidths[8], 6, $loanRef, 1, 0, 'C', $fill);
        
        // Payer type
        $payerType = $txn['payer_type'] ?? 'System';
        if (strlen($payerType) > 8) {
            $payerType = substr($payerType, 0, 8);
        }
        $pdf->Cell($headerWidths[9], 6, $payerType, 1, 1, 'C', $fill);
        
        $fill = !$fill;
    }
    $pdf->Ln(5);
} else {
    checkPageBreak($pdf, 30);
    $pdf->SetFont('helvetica', 'I', 10);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(0, 8, 'No transactions found matching the selected filters.', 0, 1, 'C');
    $pdf->Ln(5);
}

// Quick statistics by type
if (!empty($transactions)) {
    checkPageBreak($pdf, 40);
    
    // Group transactions by type for quick stats
    $typeStats = [];
    foreach ($transactions as $txn) {
        $type = $txn['txn_type'];
        if (!isset($typeStats[$type])) {
            $typeStats[$type] = ['count' => 0, 'total' => 0];
        }
        $typeStats[$type]['count']++;
        $typeStats[$type]['total'] += $txn['amount'];
    }
    
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell(0, 6, 'QUICK STATS BY TRANSACTION TYPE', 0, 1);
    $pdf->Ln(2);
    
    $pdf->SetFont('helvetica', '', 7);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    
    $cellWidth = 45;
    $typesShown = 0;
    
    foreach ($typeStats as $type => $stats) {
        if ($typesShown > 0 && $typesShown % 4 == 0) {
            $pdf->Ln(5);
        }
        
        $pdf->SetFont('helvetica', 'B', 7);
        $pdf->Cell(30, 4, substr($type, 0, 15) . ':', 0, 0);
        $pdf->SetFont('helvetica', '', 7);
        $pdf->Cell(15, 4, $stats['count'] . ' txns', 0, 0);
        $pdf->Cell(0, 4, formatCurrencyPDF($stats['total']), 0, 1);
        
        $typesShown++;
    }
    $pdf->Ln(5);
}

// Footer
checkPageBreak($pdf, 30);
$pdf->SetLineWidth(0.3);
$pdf->SetDrawColor(200, 200, 200);
$pdf->Line(10, $pdf->GetY(), 287, $pdf->GetY()); // Landscape width
$pdf->Ln(3);

$pdf->SetFont('helvetica', 'I', 6);
$pdf->SetTextColor(100, 100, 100);
$pdf->MultiCell(0, 3, 
    "Transaction History Report • Generated on " . date('F j, Y, g:i A') . " • " . 
    "Filters: " . $filters_text . " • " .
    "Total Records: " . number_format(count($transactions)) . " • " .
    "Page " . $pdf->getAliasNumPage() . " of " . $pdf->getAliasNbPages(), 
    0, 'C');

// Close and output PDF document
$filename = 'Transaction_Report_' . date('Y-m-d_H-i') . '.pdf';
$pdf->Output($filename, 'I');
?>