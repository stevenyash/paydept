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

// Get system-wide statistics
$system_stats = $pdo->prepare("
    SELECT 
        -- Users Statistics
        (SELECT COUNT(*) FROM Parents) as total_parents,
        (SELECT COUNT(*) FROM Schools) as total_schools,
        (SELECT COUNT(*) FROM SchoolPaymentMethods) as total_payments,
        (SELECT COUNT(*) FROM Testimonials) as total_testimonies,
        (SELECT COUNT(*) FROM MicroFinance) as total_mfis,
        (SELECT COUNT(*) FROM Admins) as total_admins,
        
        -- Loans Statistics
        (SELECT COUNT(*) FROM Loans) as total_loans,
        (SELECT COALESCE(SUM(amount_disbursed), 0) FROM Loans WHERE status IN ('Disbursed', 'Repayment Active', 'Cleared')) as total_disbursed,
        (SELECT COALESCE(AVG(amount_disbursed), 0) FROM Loans WHERE status IN ('Disbursed', 'Repayment Active', 'Cleared')) as avg_loan_size,
        
        -- Loan Status Breakdown
        (SELECT COUNT(*) FROM Loans WHERE status = 'Pending') as pending_loans,
        (SELECT COUNT(*) FROM Loans WHERE status = 'Approved') as approved_loans,
        (SELECT COUNT(*) FROM Loans WHERE status = 'Disbursed') as disbursed_loans,
        (SELECT COUNT(*) FROM Loans WHERE status = 'Repayment Active') as repayment_active_loans,
        (SELECT COUNT(*) FROM Loans WHERE status = 'Cleared') as cleared_loans,
        (SELECT COUNT(*) FROM Loans WHERE status = 'Rejected') as rejected_loans,
        (SELECT COUNT(*) FROM Loans WHERE status = 'Defaulted') as defaulted_loans,
        
        -- Financial Metrics
        (SELECT COALESCE(SUM(amount_paid), 0) FROM Repayments WHERE status = 'Paid') as total_repayments,
        (SELECT COALESCE(SUM(amount_due), 0) FROM Repayments WHERE status IN ('Pending', 'Overdue')) as pending_repayments,
        
        -- System Activity
        (SELECT COUNT(*) FROM Activities WHERE DATE(created_at) = CURDATE()) as today_activities,
        (SELECT COUNT(*) FROM Activities WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)) as yesterday_activities
");
$system_stats->execute();
$stats = $system_stats->fetch();

// Get recent system activities
$recent_activities = $pdo->prepare("
    SELECT al.*, 
           CASE 
               WHEN al.actor_type = 'parent' THEN p.full_name
               WHEN al.actor_type = 'school' THEN s.school_name
               WHEN al.actor_type = 'mfi' THEN m.name
               WHEN al.actor_type = 'admin' THEN a.full_name
               ELSE 'System'
           END as actor_name,
           CASE 
               WHEN al.affected_type = 'parent' THEN p2.full_name
               WHEN al.affected_type = 'school' THEN s2.school_name
               WHEN al.affected_type = 'mfi' THEN m2.name
               WHEN al.affected_type = 'loan' THEN CONCAT('Loan #', al.affected_id)
               WHEN al.affected_type = 'admin' THEN a2.full_name
               ELSE NULL
           END as affected_entity
    FROM Activities al
    LEFT JOIN Parents p ON al.actor_id = p.parent_id AND al.actor_type = 'parent'
    LEFT JOIN Schools s ON al.actor_id = s.school_id AND al.actor_type = 'school'
    LEFT JOIN MicroFinance m ON al.actor_id = m.mfi_id AND al.actor_type = 'mfi'
    LEFT JOIN Admins a ON al.actor_id = a.admin_id AND al.actor_type = 'admin'
    LEFT JOIN Parents p2 ON al.affected_id = p2.parent_id AND al.affected_type = 'parent'
    LEFT JOIN Schools s2 ON al.affected_id = s2.school_id AND al.affected_type = 'school'
    LEFT JOIN MicroFinance m2 ON al.affected_id = m2.mfi_id AND al.affected_type = 'mfi'
    LEFT JOIN Admins a2 ON al.affected_id = a2.admin_id AND al.affected_type = 'admin'
    ORDER BY al.created_at DESC
    LIMIT 10
");
$recent_activities->execute();
$activities = $recent_activities->fetchAll();

// Get activity trends by type (last 7 days)
$activity_trends = $pdo->prepare("
    SELECT 
        DATE(created_at) as activity_date,
        activity_type,
        COUNT(*) as activity_count
    FROM Activities  
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at), activity_type
    ORDER BY activity_date DESC, activity_count DESC
");
$activity_trends->execute();
$trends = $activity_trends->fetchAll();

// Get system health metrics
$system_health = $pdo->prepare("
    SELECT 
        ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as db_size_mb,
        (SELECT COUNT(*) FROM Parents) as parent_count,
        (SELECT COUNT(*) FROM Schools) as school_count,
        (SELECT COUNT(*) FROM MicroFinance) as mfi_count,
        (SELECT COUNT(*) FROM Loans) as loan_count,
        (SELECT COUNT(*) FROM Repayments) as repayment_count,
        (SELECT COUNT(*) FROM Activities) as activity_count,
        (SELECT COUNT(*) FROM Activities WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)) as hourly_activity,
        (SELECT COUNT(*) FROM Activities WHERE status = 'success') as successful_activities,
        (SELECT COUNT(*) FROM Activities WHERE status = 'failed') as failed_activities
    FROM information_schema.tables 
    WHERE table_schema = DATABASE()
");
$system_health->execute();
$health = $system_health->fetch();

// Get activity types distribution
$activity_types = $pdo->prepare("
    SELECT 
        activity_type,
        COUNT(*) as count,
        ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM Activities), 2) as percentage
    FROM Activities 
    GROUP BY activity_type 
    ORDER BY count DESC 
    LIMIT 10
");
$activity_types->execute();
$activity_distribution = $activity_types->fetchAll();

// Create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('PayDebt MicroFinance System');
$pdf->SetAuthor('PayDebt MicroFinance System');
$pdf->SetTitle('Admin System Overview - ' . $admin['full_name']);
$pdf->SetSubject('Admin Portfolio Report');
$pdf->SetKeywords('PDF, PayDebt, Admin, System, Overview, Portfolio');

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Set margins
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(TRUE, 40);

// Set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// Colors for styling - Admin theme (professional blue)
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
function addCustomHeader($pdf, $admin, $primaryColor, $darkColor) {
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
    $pdf->Cell(0, 10, 'PayDebt MicroFinance System', 0, 1); // increased height from 8 to 10
    
    // Tagline
    $pdf->SetX(50);
    $pdf->SetFont('helvetica', 'I', 10);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->Cell(0, 8, 'Administrative System Overview', 0, 1); // increased height from 6 to 8
    
    // Extra space before report generation info
    $pdf->Ln(4); // add 4 units of vertical space
    
    // Generation time
    $pdf->SetX(50);
    $pdf->SetFont('helvetica', '', 8);
    $pdf->Cell(0, 6, 'Generated: ' . date('F j, Y, g:i A'), 0, 1);
    
    // Extra space before line
    $pdf->Ln(3);
    
    
    // Space before main content / report title
    $pdf->Ln(8); // increase space before report content
}

// Add the custom header
addCustomHeader($pdf, $admin, $primaryColor, $darkColor);

// Main title
$pdf->SetFont('helvetica', 'B', 20);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'SYSTEM ADMINISTRATION OVERVIEW', 0, 1, 'C');
$pdf->Ln(5);

// Admin information section
checkPageBreak($pdf, 50);
$pdf->SetFillColor($lightColor[0], $lightColor[1], $lightColor[2]);
$pdf->SetDrawColor(200, 200, 200);
$pdf->SetLineWidth(0.3);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, 'ADMINISTRATOR INFORMATION', 1, 1, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);

$adminInfo = [
    ['Full Name:', $admin['full_name']],
    ['Email:', $admin['email']],
    ['Role:', $admin['role']],
    ['Report Date:', date('F j, Y, g:i A')],
    ['Admin ID:', 'ADMIN-' . str_pad($admin_id, 6, '0', STR_PAD_LEFT)],
    ['System Time:', date('Y-m-d H:i:s')]
];

foreach ($adminInfo as $info) {
    $pdf->Cell(40, 7, $info[0], 'L', 0);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 7, $info[1], 'R', 1);
    $pdf->SetFont('helvetica', '', 10);
}
$pdf->Cell(0, 2, '', 'LR', 1);
$pdf->Ln(10);

// Key System Metrics
checkPageBreak($pdf, 80);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'KEY SYSTEM METRICS', 0, 1);
$pdf->Ln(3);

$metrics = [
    ['>', 'Total Users', number_format($stats['total_parents'] + $stats['total_schools'] + $stats['total_mfis'])],
    ['>', 'Total Loans', number_format($stats['total_loans'])],
    ['>', 'Portfolio Value', 'KES ' . number_format($stats['total_disbursed'])],
    ['>', 'Today Activities', number_format($stats['today_activities'])],
    ['>', 'Total Repayments', 'KES ' . number_format($stats['total_repayments'])],
    ['>', 'System Health', number_format($health['db_size_mb'], 2) . ' MB']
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

// Quick Statistics Section
checkPageBreak($pdf, 60);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'QUICK STATISTICS', 0, 1);
$pdf->Ln(3);

$quickStats = [
    ['Parents:', number_format($stats['total_parents'])],
    ['Schools:', number_format($stats['total_schools'])],
    ['MFIs:', number_format($stats['total_mfis'])],
    ['Admins:', number_format($stats['total_admins'])],
    ['Payment Methods:', number_format($stats['total_payments'])],
    ['Testimonials:', number_format($stats['total_testimonies'])]
];

$pdf->SetFont('helvetica', '', 10);
foreach ($quickStats as $stat) {
    $pdf->Cell(50, 8, $stat[0], 0, 0);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetTextColor($secondaryColor[0], $secondaryColor[1], $secondaryColor[2]);
    $pdf->Cell(0, 8, $stat[1], 0, 1);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
}
$pdf->Ln(8);

// Loan Status Overview
checkPageBreak($pdf, 80);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'LOAN PORTFOLIO OVERVIEW', 0, 1);
$pdf->Ln(3);

$loanStatuses = [
    ['Pending', $stats['pending_loans'], [255, 193, 7]],
    ['Approved', $stats['approved_loans'], [23, 162, 184]],
    ['Disbursed', $stats['disbursed_loans'], [0, 123, 255]],
    ['Repaying', $stats['repayment_active_loans'], [108, 117, 125]],
    ['Cleared', $stats['cleared_loans'], [40, 167, 69]],
    ['Defaulted', $stats['defaulted_loans'], [220, 53, 69]]
];

$totalLoans = array_sum(array_column($loanStatuses, 1));
$totalLoans = $totalLoans > 0 ? $totalLoans : 1;

$pdf->SetFont('helvetica', 'B', 9);
foreach ($loanStatuses as $status) {
    $percentage = ($status[1] / $totalLoans) * 100;
    
    $pdf->SetTextColor($status[2][0], $status[2][1], $status[2][2]);
    $pdf->Cell(35, 8, $status[0], 0, 0);
    
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->Cell(25, 8, number_format($status[1]), 0, 0);
    
    // Progress bar
    $pdf->SetFillColor(220, 220, 220);
    $pdf->Rect(70, $pdf->GetY() + 2, 80, 4, 'F');
    
    $barWidth = min(80, 80 * ($percentage / 100));
    $pdf->SetFillColor($status[2][0], $status[2][1], $status[2][2]);
    $pdf->Rect(70, $pdf->GetY() + 2, $barWidth, 4, 'F');
    
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->Cell(0, 8, number_format($percentage, 1) . '%', 0, 1);
    $pdf->SetFont('helvetica', 'B', 9);
}
$pdf->Ln(8);

// Recent System Activities Table
if (!empty($activities)) {
    checkPageBreak($pdf, 120);
    
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell(0, 10, 'RECENT SYSTEM ACTIVITIES', 0, 1);
    $pdf->Ln(3);
    
    // Table header
    $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 7);
    
    $headerWidths = [12, 45, 30, 30, 25, 20];
    $headers = ['No.', 'Activity', 'Actor', 'Affected', 'Date', 'Status'];
    
    for ($i = 0; $i < count($headers); $i++) {
        $pdf->Cell($headerWidths[$i], 8, $headers[$i], 1, 0, 'C', true);
    }
    $pdf->Ln();
    
    // Table rows
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->SetFont('helvetica', '', 6);
    
    $fill = false;
    $count = 1;
    foreach ($activities as $activity) {
        if ($pdf->GetY() > 250) {
            $pdf->AddPage();
            $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('helvetica', 'B', 7);
            for ($i = 0; $i < count($headers); $i++) {
                $pdf->Cell($headerWidths[$i], 8, $headers[$i], 1, 0, 'C', true);
            }
            $pdf->Ln();
            $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
            $pdf->SetFont('helvetica', '', 6);
            $fill = false;
        }
        
        if ($fill) {
            $pdf->SetFillColor(245, 245, 245);
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }
        
        $pdf->Cell($headerWidths[0], 8, $count++, 1, 0, 'C', $fill);
        $pdf->Cell($headerWidths[1], 8, substr($activity['activity_type'], 0, 25), 1, 0, 'L', $fill);
        $pdf->Cell($headerWidths[2], 8, substr($activity['actor_name'] ?? 'System', 0, 15), 1, 0, 'L', $fill);
        $pdf->Cell($headerWidths[3], 8, substr($activity['affected_entity'] ?? 'N/A', 0, 15), 1, 0, 'L', $fill);
        $pdf->Cell($headerWidths[4], 8, date('M j', strtotime($activity['created_at'])), 1, 0, 'C', $fill);
        
        // Status with color coding
        $statusColor = $activity['status'] == 'success' ? [40, 167, 69] : 
                      ($activity['status'] == 'failed' ? [220, 53, 69] : [255, 193, 7]);
        $pdf->SetTextColor($statusColor[0], $statusColor[1], $statusColor[2]);
        $pdf->Cell($headerWidths[5], 8, substr($activity['status'] ?? 'pending', 0, 6), 1, 1, 'C', $fill);
        $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
        
        $fill = !$fill;
    }
    $pdf->Ln(8);
}

// Activity Types Distribution
if (!empty($activity_distribution)) {
    checkPageBreak($pdf, 80);
    
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell(0, 10, 'ACTIVITY TYPES DISTRIBUTION', 0, 1);
    $pdf->Ln(3);
    
    $pdf->SetFont('helvetica', '', 9);
    
    foreach ($activity_distribution as $activity) {
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(60, 8, substr($activity['activity_type'], 0, 25), 0, 0);
        
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(20, 8, number_format($activity['count']), 0, 0);
        $pdf->Cell(20, 8, number_format($activity['percentage'], 1) . '%', 0, 0);
        
        // Simple bar representation
        $barWidth = 40 * ($activity['percentage'] / 100);
        $pdf->SetFillColor(220, 220, 220);
        $pdf->Rect(120, $pdf->GetY() + 2, 40, 4, 'F');
        $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
        $pdf->Rect(120, $pdf->GetY() + 2, $barWidth, 4, 'F');
        
        $pdf->Ln();
    }
    $pdf->Ln(8);
}

// System Information
checkPageBreak($pdf, 60);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'SYSTEM INFORMATION', 0, 1);
$pdf->Ln(3);

$systemInfo = [
    ['Database Size:', number_format($health['db_size_mb'], 2) . ' MB'],
    ['Total Activities:', number_format($health['activity_count'])],
    ['Success Rate:', ($health['activity_count'] > 0 ? number_format(($health['successful_activities'] / $health['activity_count']) * 100, 1) : 0) . '%'],
    ['Hourly Activity:', number_format($health['hourly_activity'])],
    ['PHP Version:', phpversion()],
    ['Report Generated:', date('F j, Y, g:i A')]
];

$pdf->SetFont('helvetica', '', 10);
foreach ($systemInfo as $info) {
    $pdf->Cell(50, 8, $info[0], 0, 0);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetTextColor($secondaryColor[0], $secondaryColor[1], $secondaryColor[2]);
    $pdf->Cell(0, 8, $info[1], 0, 1);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
}
$pdf->Ln(8);

// Activity Trends
if (!empty($trends)) {
    checkPageBreak($pdf, 100);
    
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->Cell(0, 10, 'ACTIVITY TRENDS (LAST 7 DAYS)', 0, 1);
    $pdf->Ln(3);
    
    // First, organize trends by date and calculate daily totals for comparison
    $trendsByDate = [];
    $dailyTotals = [];
    
    foreach ($trends as $trend) {
        $date = $trend['activity_date'];
        if (!isset($dailyTotals[$date])) {
            $dailyTotals[$date] = 0;
        }
        $dailyTotals[$date] += $trend['activity_count'];
        $trendsByDate[$date][] = $trend;
    }
    
    // Calculate previous day totals for trend comparison
    $dates = array_keys($dailyTotals);
    sort($dates);
    $previousDayTotals = [];
    
    for ($i = 1; $i < count($dates); $i++) {
        $previousDayTotals[$dates[$i]] = $dailyTotals[$dates[$i-1]];
    }
    
    // Table header
    $pdf->SetFillColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 8);
    
    // Adjusted column widths to prevent overlap
    $headerWidths = [12, 25, 55, 20, 30];
    $headers = ['No.', 'Date', 'Activity Type', 'Count', 'Trend'];
    
    for ($i = 0; $i < count($headers); $i++) {
        $pdf->Cell($headerWidths[$i], 8, $headers[$i], 1, 0, 'C', true);
    }
    $pdf->Ln();
    
    // Table rows
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->SetFont('helvetica', '', 7);
    
    $fill = false;
    $count = 1;
    
    // Flatten the trends array for display
    $displayTrends = [];
    foreach ($trendsByDate as $date => $dateTrends) {
        // Sort by count descending for each date
        usort($dateTrends, function($a, $b) {
            return $b['activity_count'] - $a['activity_count'];
        });
        
        foreach ($dateTrends as $trend) {
            $displayTrends[] = [
                'date' => $date,
                'activity_type' => $trend['activity_type'],
                'activity_count' => $trend['activity_count'],
                'daily_total' => $dailyTotals[$date],
                'previous_total' => isset($previousDayTotals[$date]) ? $previousDayTotals[$date] : 0
            ];
        }
    }
    
    foreach ($displayTrends as $trend) {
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
        
        $pdf->Cell($headerWidths[0], 8, $count++, 1, 0, 'C', $fill);
        $pdf->Cell($headerWidths[1], 8, date('M j', strtotime($trend['date'])), 1, 0, 'C', $fill);
        $pdf->Cell($headerWidths[2], 8, substr($trend['activity_type'], 0, 30), 1, 0, 'L', $fill);
        $pdf->Cell($headerWidths[3], 8, number_format($trend['activity_count']), 1, 0, 'C', $fill);
        
        // Calculate and display trend
        $trendIndicator = '';
        $trendColor = [0, 0, 0]; // Default black
        
        if ($trend['previous_total'] > 0) {
            $percentageChange = (($trend['daily_total'] - $trend['previous_total']) / $trend['previous_total']) * 100;
            
            if ($percentageChange > 10) {
                $trendIndicator = '↗'; // Upward trend
                $trendColor = [40, 167, 69]; // Green
            } elseif ($percentageChange < -10) {
                $trendIndicator = '↘'; // Downward trend  
                $trendColor = [220, 53, 69]; // Red
            } else {
                $trendIndicator = '→'; // Stable
                $trendColor = [255, 193, 7]; // Yellow
            }
            
            $trendIndicator .= ' ' . number_format(abs($percentageChange), 1) . '%';
        } else {
            $trendIndicator = '→ New'; // No previous data
            $trendColor = [0, 123, 255]; // Blue
        }
        
        $pdf->SetTextColor($trendColor[0], $trendColor[1], $trendColor[2]);
        $pdf->Cell($headerWidths[4], 8, $trendIndicator, 1, 1, 'C', $fill);
        $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
        
        $fill = !$fill;
    }
    $pdf->Ln(8);
}

// Summary section
checkPageBreak($pdf, 50);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->SetTextColor($primaryColor[0], $primaryColor[1], $primaryColor[2]);
$pdf->Cell(0, 10, 'SYSTEM SUMMARY', 0, 1);
$pdf->Ln(3);

$summary = [
    ['>', 'Total Institutions', number_format($stats['total_schools'] + $stats['total_mfis']), $primaryColor],
    ['>', 'Total Users', number_format($stats['total_parents'] + $stats['total_schools'] + $stats['total_mfis']), $secondaryColor],
    ['>', 'Financial Portfolio', 'KES ' . number_format($stats['total_disbursed']), $accentColor],
    ['>', 'System Performance', ($health['activity_count'] > 0 ? number_format(($health['successful_activities'] / $health['activity_count']) * 100, 1) : 0) . '%', $primaryColor]
];

$pdf->SetFont('helvetica', '', 10);
foreach ($summary as $item) {
    $pdf->Cell(8, 10, $item[0], 0, 0);
    $pdf->SetTextColor($darkColor[0], $darkColor[1], $darkColor[2]);
    $pdf->Cell(60, 10, $item[1], 0, 0);
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->SetTextColor($item[3][0], $item[3][1], $item[3][2]);
    $pdf->Cell(0, 10, $item[2], 0, 1);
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
    "This administrative system overview was automatically generated by PayDebt Education Financing System on " . date('F j, Y, g:i A') . ".\n" .
    "For any questions or system issues, please contact: support@paydebttechsystems.co.ke\n" .
    "Confidentiality Notice: This document contains sensitive system information intended solely for authorized administrators.", 
    0, 'C');

// Close and output PDF document
$pdf->Output('Admin_System_Overview_' . $admin['full_name'] . '_' . date('Y-m-d') . '.pdf', 'I');
?>