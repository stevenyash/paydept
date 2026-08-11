<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is an admin
require_login();
require_role('admin');

// Get report parameters
$report_type = $_GET['report_type'] ?? 'overview';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$mfi_id = $_GET['mfi_id'] ?? '';
$school_id = $_GET['school_id'] ?? '';

// Get MFIs for filter
$mfis_query = "SELECT * FROM MicroFinance ORDER BY name";
$mfis_stmt = $pdo->prepare($mfis_query);
$mfis_stmt->execute();
$mfis = $mfis_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get schools for filter
$schools_query = "SELECT * FROM Schools ORDER BY school_name";
$schools_stmt = $pdo->prepare($schools_query);
$schools_stmt->execute();
$schools = $schools_stmt->fetchAll(PDO::FETCH_ASSOC);

// Build query conditions
$conditions = ["1 = 1"];
$params = [];

if (!empty($start_date)) {
    $conditions[] = "DATE(l.created_at) >= :start_date";
    $conditions1[] = "(DATE(t.completed_at) >= :start_date)";
    $params[':start_date'] = $start_date;
}



if (!empty($end_date)) {
    $conditions[] = "DATE(l.created_at) <= :end_date";
    $conditions1[] = "(DATE(t.completed_at) <= :end_date)";
    $params[':end_date'] = $end_date;
}

if (!empty($mfi_id)) {
    $conditions[] = "l.mfi_id = :mfi_id";
    $params[':mfi_id'] = $mfi_id;
}

if (!empty($school_id)) {
    $conditions[] = "l.school_id = :school_id";
    $params[':school_id'] = $school_id;
}

$where_clause = implode(' AND ', $conditions);
$where_clause1 = implode(' AND ', $conditions1);

// Generate report based on type
$report_data = [];
$report_title = '';

switch ($report_type) {
    case 'overview':
        $report_title = 'System Overview Report';
        
        $query = "SELECT 
                    COUNT(*) as total_loans,
                    SUM(CASE WHEN l.status = 'Under Review' THEN 1 ELSE 0 END) as pending_review,
                    SUM(CASE WHEN l.status = 'Approved (Pending Acceptance)' THEN 1 ELSE 0 END) as pending_acceptance,
                    SUM(CASE WHEN l.status = 'Disbursed' THEN 1 ELSE 0 END) as disbursed,
                    SUM(CASE WHEN l.status = 'Repayment Active' THEN 1 ELSE 0 END) as repayment_active,
                    SUM(CASE WHEN l.status = 'Cleared' THEN 1 ELSE 0 END) as cleared,
                    SUM(CASE WHEN l.status = 'Declined' THEN 1 ELSE 0 END) as declined,
                    COALESCE(SUM(l.amount_requested), 0) as total_requested,
                    COALESCE(SUM(l.amount_approved), 0) as total_approved,
                    COALESCE(SUM(CASE WHEN l.status IN ('Disbursed', 'Repayment Active', 'Cleared') THEN l.amount_approved ELSE 0 END), 0) as total_disbursed
                  FROM Loans l 
                  WHERE $where_clause";
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $report_data = $stmt->fetch(PDO::FETCH_ASSOC);
        break;
        
    case 'financial':
        $report_title = 'Financial Report';
        
        $query = "SELECT 
                    t.txn_type,
                    COUNT(*) as transaction_count,
                    COALESCE(SUM(t.amount), 0) as total_amount,
                    SUM(CASE WHEN t.status = 'Success' THEN 1 ELSE 0 END) as success_count,
                    SUM(CASE WHEN t.status = 'Success' THEN t.amount ELSE 0 END) as success_amount,
                    SUM(CASE WHEN t.status = 'Failed' THEN 1 ELSE 0 END) as failed_count,
                    SUM(CASE WHEN t.status = 'Pending' THEN 1 ELSE 0 END) as pending_count
                  FROM Transactions t
                  WHERE $where_clause1
                  GROUP BY t.txn_type
                  ORDER BY total_amount DESC";
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
        
    case 'schools':
        $report_title = 'Schools Performance Report';
        
        $query = "SELECT 
                    s.school_name,
                    COUNT(l.loan_id) as total_loans,
                    COALESCE(SUM(l.amount_approved), 0) as total_amount,
                    SUM(CASE WHEN l.status = 'Disbursed' THEN 1 ELSE 0 END) as disbursed_count,
                    SUM(CASE WHEN l.status = 'Repayment Active' THEN 1 ELSE 0 END) as active_count,
                    SUM(CASE WHEN l.status = 'Cleared' THEN 1 ELSE 0 END) as cleared_count,
                    SUM(CASE WHEN l.status = 'Declined' THEN 1 ELSE 0 END) as declined_count
                  FROM Schools s
                  LEFT JOIN Loans l ON s.school_id = l.school_id AND $where_clause
                  GROUP BY s.school_id, s.school_name
                  ORDER BY total_amount DESC";
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
        
    case 'mfis':
        $report_title = 'MFIs Performance Report';
        
        $query = "SELECT 
                    m.name as mfi_name,
                    COUNT(l.loan_id) as total_loans,
                    COALESCE(SUM(l.amount_approved), 0) as total_amount,
                    SUM(CASE WHEN l.status = 'Disbursed' THEN 1 ELSE 0 END) as disbursed_count,
                    SUM(CASE WHEN l.status = 'Repayment Active' THEN 1 ELSE 0 END) as active_count,
                    SUM(CASE WHEN l.status = 'Cleared' THEN 1 ELSE 0 END) as cleared_count,
                    SUM(CASE WHEN l.status = 'Declined' THEN 1 ELSE 0 END) as declined_count
                  FROM MicroFinance m
                  LEFT JOIN Loans l ON m.mfi_id = l.mfi_id AND $where_clause
                  GROUP BY m.mfi_id, m.name
                  ORDER BY total_amount DESC";
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
}

$page_title = "Reports - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <h2>System Reports</h2>
        <div>
            <a href="generate_portfolio_pdf.php" class="btn btn-light btn-sm" target="_blank">
        <i class="fas fa-file-pdf me-1"></i> Download PDF
    </a>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Report Parameters</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="report_type" class="form-label">Report Type</label>
                    <select class="form-select" id="report_type" name="report_type">
                        <option value="overview" <?php echo $report_type == 'overview' ? 'selected' : ''; ?>>System Overview</option>
                        <option value="financial" <?php echo $report_type == 'financial' ? 'selected' : ''; ?>>Financial Report</option>
                        <option value="schools" <?php echo $report_type == 'schools' ? 'selected' : ''; ?>>Schools Performance</option>
                        <option value="mfis" <?php echo $report_type == 'mfis' ? 'selected' : ''; ?>>MFIs Performance</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-2">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-2">
                    <label for="mfi_id" class="form-label">MFI Filter</label>
                    <select class="form-select" id="mfi_id" name="mfi_id">
                        <option value="">All MFIs</option>
                        <?php foreach ($mfis as $mfi): ?>
                        <option value="<?php echo $mfi['mfi_id']; ?>" <?php echo $mfi_id == $mfi['mfi_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($mfi['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="school_id" class="form-label">School Filter</label>
                    <select class="form-select" id="school_id" name="school_id">
                        <option value="">All Schools</option>
                        <?php foreach ($schools as $school): ?>
                        <option value="<?php echo $school['school_id']; ?>" <?php echo $school_id == $school['school_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($school['school_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1 align-self-end">
                    <button type="submit" class="btn btn-primary">Generate</button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><?php echo $report_title; ?></h5>
            <p class="text-muted mb-0">Period: <?php echo date('M j, Y', strtotime($start_date)); ?> to <?php echo date('M j, Y', strtotime($end_date)); ?></p>
        </div>
        <div class="card-body">
            <?php if ($report_type == 'overview'): ?>
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card dashboard-stat bg-primary">
                        <div class="card-body">
                            <div class="stat-number"><?php echo $report_data['total_loans']; ?></div>
                            <div class="stat-label">Total Loans</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card dashboard-stat bg-info">
                        <div class="card-body">
                            <div class="stat-number"><?php
                                        $totall = $report_data['total_approved'];
                                        if ($totall >= 1000000000) { // Billion
                                            echo round($totall / 1000000000, 1) . 'B';
                                        } elseif ($totall >= 1000000) { // Million
                                            echo round($totall / 1000000, 1) . 'M';
                                        } elseif ($totall >= 100000) { // Thousand (100K+)
                                            echo round($totall / 1000) . 'K';
                                        } elseif ($totall >= 10000) {
                                            echo round($totall / 1000) . 'K';
                                        } else {
                                            echo format_currency($totall);
                                        }
                                        ?></div>
                            <div class="stat-label">Total Approved</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card dashboard-stat bg-success">
                        <div class="card-body">
                            <div class="stat-number"><?php
                                        $total = $report_data['total_disbursed'];
                                        if ($total >= 1000000000) { // Billion
                                            echo round($total / 1000000000, 1) . 'B';
                                        } elseif ($total >= 1000000) { // Million
                                            echo round($total / 1000000, 1) . 'M';
                                        } elseif ($total >= 100000) { // Thousand (100K+)
                                            echo round($total / 1000) . 'K';
                                        } elseif ($total >= 10000) {
                                            echo round($total / 1000) . 'K';
                                        } else {
                                            echo format_currency($total);
                                        }
                                        ?></div>
                            <div class="stat-label">Total Disbursed</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card dashboard-stat bg-warning">
                        <div class="card-body">
                            <div class="stat-number"><?php echo $report_data['repayment_active']; ?></div>
                            <div class="stat-label">Active Loans</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Metric</th>
                            <th>Count</th>
                            <th>Amount (KES)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Total Loan Applications</td>
                            <td><?php echo $report_data['total_loans']; ?></td>
                            <td><?php echo format_currency($report_data['total_requested']); ?></td>
                        </tr>
                        <tr>
                            <td>Pending Review</td>
                            <td><?php echo $report_data['pending_review']; ?></td>
                            <td>-</td>
                        </tr>
                        <tr>
                            <td>Pending Acceptance</td>
                            <td><?php echo $report_data['pending_acceptance']; ?></td>
                            <td>-</td>
                        </tr>
                        <tr>
                            <td>Disbursed Loans</td>
                            <td><?php echo $report_data['disbursed']; ?></td>
                            <td><?php echo format_currency($report_data['total_disbursed']); ?></td>
                        </tr>
                        <tr>
                            <td>Active Repayments</td>
                            <td><?php echo $report_data['repayment_active']; ?></td>
                            <td>-</td>
                        </tr>
                        <tr>
                            <td>Cleared Loans</td>
                            <td><?php echo $report_data['cleared']; ?></td>
                            <td>-</td>
                        </tr>
                        <tr>
                            <td>Declined Loans</td>
                            <td><?php echo $report_data['declined']; ?></td>
                            <td>-</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <?php elseif ($report_type == 'financial'): ?>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Transaction Type</th>
                            <th>Total Count</th>
                            <th>Total Amount</th>
                            <th>Successful</th>
                            <th>Failed</th>
                            <th>Pending</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <td><?php echo $row['txn_type']; ?></td>
                            <td><?php echo $row['transaction_count']; ?></td>
                            <td><?php echo format_currency($row['total_amount']); ?></td>
                            <td><?php echo $row['success_count'] . ' (' . format_currency($row['success_amount']) . ')'; ?></td>
                            <td><?php echo $row['failed_count']; ?></td>
                            <td><?php echo $row['pending_count']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php elseif ($report_type == 'schools'): ?>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>School Name</th>
                            <th>Total Loans</th>
                            <th>Total Amount</th>
                            <th>Disbursed</th>
                            <th>Active</th>
                            <th>Cleared</th>
                            <th>Declined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['school_name']); ?></td>
                            <td><?php echo $row['total_loans']; ?></td>
                            <td><?php echo format_currency($row['total_amount']); ?></td>
                            <td><?php echo $row['disbursed_count']; ?></td>
                            <td><?php echo $row['active_count']; ?></td>
                            <td><?php echo $row['cleared_count']; ?></td>
                            <td><?php echo $row['declined_count']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php elseif ($report_type == 'mfis'): ?>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>MFI Name</th>
                            <th>Total Loans</th>
                            <th>Total Amount</th>
                            <th>Disbursed</th>
                            <th>Active</th>
                            <th>Cleared</th>
                            <th>Declined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['mfi_name']); ?></td>
                            <td><?php echo $row['total_loans']; ?></td>
                            <td><?php echo format_currency($row['total_amount']); ?></td>
                            <td><?php echo $row['disbursed_count']; ?></td>
                            <td><?php echo $row['active_count']; ?></td>
                            <td><?php echo $row['cleared_count']; ?></td>
                            <td><?php echo $row['declined_count']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>