<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

   ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

// Check if user is logged in and is an MFI
require_login();
require_role('mfi');

// Date validation function
function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}


$mfi_id = $_SESSION['user_id'];

$query = "
    SELECT SUM(amount_approved) AS total_approved
    FROM Loans
    WHERE mfi_id = :mfi_id
      AND amount_approved IS NOT NULL
";

$stmt = $pdo->prepare($query);
$stmt->bindParam(':mfi_id', $mfi_id, PDO::PARAM_INT);
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

$total_approved = $result['total_approved'] ?? 0;


// Get MFI details
$mfi_query = "SELECT * FROM MicroFinance WHERE mfi_id = :mfi_id";
$mfi_stmt = $pdo->prepare($mfi_query);
$mfi_stmt->bindParam(':mfi_id', $mfi_id);
$mfi_stmt->execute();
$mfi = $mfi_stmt->fetch(PDO::FETCH_ASSOC);

// Default date range (last 30 days)
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Validate dates
if (!validateDate($start_date) || !validateDate($end_date)) {
    $start_date = date('Y-m-d', strtotime('-30 days'));
    $end_date = date('Y-m-d');
}

// Ensure end date is not before start date
if (strtotime($end_date) < strtotime($start_date)) {
    $end_date = $start_date;
}

// Get loan portfolio summary - FIXED: Use disbursed_date for disbursed amounts
$portfolio_query = "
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
$portfolio_stmt = $pdo->prepare($portfolio_query);
$portfolio_stmt->bindParam(':mfi_id', $mfi_id);
$portfolio_stmt->bindParam(':start_date', $start_date);
$portfolio_stmt->bindParam(':end_date', $end_date);
$portfolio_stmt->execute();
$portfolio = $portfolio_stmt->fetch(PDO::FETCH_ASSOC);

// Get actual disbursed amount (based on disbursement date)
$disbursed_query = "
    SELECT 
        SUM(amount_approved) as total_disbursed_amount,
        COUNT(*) as total_disbursed_loans
    FROM Loans 
    WHERE mfi_id = :mfi_id
    AND status IN ('Disbursed', 'Repayment Active', 'Cleared')
    AND disbursed_date BETWEEN :start_date AND DATE_ADD(:end_date, INTERVAL 1 DAY)
";
$disbursed_stmt = $pdo->prepare($disbursed_query);
$disbursed_stmt->bindParam(':mfi_id', $mfi_id);
$disbursed_stmt->bindParam(':start_date', $start_date);
$disbursed_stmt->bindParam(':end_date', $end_date);
$disbursed_stmt->execute();
$disbursed_data = $disbursed_stmt->fetch(PDO::FETCH_ASSOC);

// Get repayment performance
$repayment_query = "
    SELECT 
        COUNT(*) as total_installments,
        SUM(r.amount_due) as total_due,
        SUM(r.amount_paid) as total_paid,
        AVG(r.amount_due) as avg_installment,
        SUM(CASE WHEN r.status = 'Paid' THEN 1 ELSE 0 END) as paid_installments,
        SUM(CASE WHEN r.status = 'Overdue' THEN 1 ELSE 0 END) as overdue_installments,
        SUM(CASE WHEN r.status = 'Pending' AND r.due_date < CURDATE() THEN 1 ELSE 0 END) as pending_overdue
    FROM Repayments r
    JOIN Loans l ON r.loan_id = l.loan_id
    WHERE l.mfi_id = :mfi_id
    AND r.due_date BETWEEN :start_date AND :end_date
";

$repayment_stmt = $pdo->prepare($repayment_query);
$repayment_stmt->bindParam(':mfi_id', $mfi_id);
$repayment_stmt->bindParam(':start_date', $start_date);
$repayment_stmt->bindParam(':end_date', $end_date);
$repayment_stmt->execute();
$repayment = $repayment_stmt->fetch(PDO::FETCH_ASSOC);

// Calculate repayment rate
$repayment_rate = 0;
if ($repayment['total_due'] > 0) {
    $repayment_rate = ($repayment['total_paid'] / $repayment['total_due']) * 100;
}

// Get loan status distribution
$status_query = "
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
$status_stmt = $pdo->prepare($status_query);
$status_stmt->bindParam(':mfi_id', $mfi_id);
$status_stmt->bindParam(':start_date', $start_date);
$status_stmt->bindParam(':end_date', $end_date);
$status_stmt->execute();
$status_distribution = $status_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly disbursement trends (based on actual disbursement date)
$trend_query = "
    SELECT 
        DATE_FORMAT(disbursed_date, '%Y-%m') as month,
        COUNT(*) as loan_count,
        SUM(amount_approved) as total_amount
    FROM Loans 
    WHERE mfi_id = :mfi_id
    AND disbursed_date IS NOT NULL
    AND disbursed_date BETWEEN DATE_SUB(:end_date, INTERVAL 6 MONTH) AND DATE_ADD(:end_date, INTERVAL 1 DAY)
    GROUP BY DATE_FORMAT(disbursed_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
";
$trend_stmt = $pdo->prepare($trend_query);
$trend_stmt->bindParam(':mfi_id', $mfi_id);
$trend_stmt->bindParam(':end_date', $end_date);
$trend_stmt->execute();
$disbursement_trends = $trend_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top schools by loan volume
$schools_query = "
    SELECT 
        s.school_name,
        COUNT(*) as loan_count,
        SUM(l.amount_approved) as total_amount,
        SUM(CASE WHEN l.status IN ('Disbursed', 'Repayment Active', 'Cleared') THEN l.amount_approved ELSE 0 END) as disbursed_amount
    FROM Loans l
    JOIN Schools s ON l.school_id = s.school_id
    WHERE l.mfi_id = :mfi_id
    AND l.created_at BETWEEN :start_date AND DATE_ADD(:end_date, INTERVAL 1 DAY)
    GROUP BY s.school_id
    ORDER BY disbursed_amount DESC
    LIMIT 5
";
$schools_stmt = $pdo->prepare($schools_query);
$schools_stmt->bindParam(':mfi_id', $mfi_id);
$schools_stmt->bindParam(':start_date', $start_date);
$schools_stmt->bindParam(':end_date', $end_date);
$schools_stmt->execute();
$top_schools = $schools_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get overdue loans
$overdue_query = "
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
    LIMIT 10
";
$overdue_stmt = $pdo->prepare($overdue_query);
$overdue_stmt->bindParam(':mfi_id', $mfi_id);
$overdue_stmt->execute();
$overdue_loans = $overdue_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "MFI Reports - " . htmlspecialchars($mfi['name']);
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <h2>MFI Reports Dashboard</h2>
        <a href="index.php" class="btn btn-outline-primary fw-bold">Back to Dashboard</a>
    </div>
    <hr class="divider">
    
    <!-- Date Filter Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Filter Reports</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-4">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">Apply Filter</button>
                    <a href="reports.php" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
            <div class="mt-3">
                <small class="text-muted">
                    <i class="fas fa-info-circle"></i> 
                    Showing data for period: <?php echo date('M j, Y', strtotime($start_date)); ?> to <?php echo date('M j, Y', strtotime($end_date)); ?>
                    <?php if ($disbursed_data['total_disbursed_loans'] > 0): ?>
                    | Disbursed in period: <?php echo $disbursed_data['total_disbursed_loans']; ?> loans (<?php echo format_currency($disbursed_data['total_disbursed_amount']); ?>)
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
    
    <!-- Portfolio Summary -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h5 class="card-title">Total Loans</h5>
                    <h2 class="card-text"><?php echo $portfolio['total_loans'] ?? 0; ?></h2>
                    <p class="card-text"><?php echo format_currency($portfolio['total_amount'] ?? 0); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title">Active Portfolio</h5>
                    <h2 class="card-text"><?php echo format_currency($portfolio['active_portfolio'] ?? 0); ?></h2>
                    <p class="card-text"><?php echo $portfolio['completed_loans'] ?? 0; ?> Completed</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">Disbursed Amount</h5>
                    <h2 class="card-text"><?php echo "KES " . number_format($total_approved, 2); ?></h2>
                    <p class="card-text"><?php echo format_currency($portfolio['pending_acceptance'] ?? 0); ?> Pending</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card <?php echo $repayment_rate >= 90 ? 'bg-success' : ($repayment_rate >= 70 ? 'bg-warning' : 'bg-danger'); ?> text-white">
                <div class="card-body">
                    <h5 class="card-title">Repayment Rate</h5>
                    <h2 class="card-text"><?php echo number_format($repayment_rate, 1); ?>%</h2>
                    <p class="card-text"><?php echo $repayment['paid_installments'] ?? 0; ?> of <?php echo $repayment['total_installments'] ?? 0; ?> Paid</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Repayment Performance -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Repayment Performance</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <span>Total Due:</span>
                                <strong><?php echo format_currency($repayment['total_due'] ?? 0); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <span>Total Paid:</span>
                                <strong class="text-success"><?php echo format_currency($repayment['total_paid'] ?? 0); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <span>Outstanding:</span>
                                <strong class="text-danger"><?php echo format_currency(($repayment['total_due'] ?? 0) - ($repayment['total_paid'] ?? 0)); ?></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <span>Paid Installments:</span>
                                <strong class="text-success"><?php echo $repayment['paid_installments'] ?? 0; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <span>Overdue Installments:</span>
                                <strong class="text-danger"><?php echo $repayment['overdue_installments'] ?? 0; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <span>Pending (Overdue):</span>
                                <strong class="text-warning"><?php echo $repayment['pending_overdue'] ?? 0; ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Loan Status Distribution</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr><th>No.</th>
                                    <th>Status</th>
                                    <th>Count</th>
                                    <th>Amount</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $count =1;
                                $total_loans = $portfolio['total_loans'] ?? 1; // Avoid division by zero
                                foreach ($status_distribution as $status): 
                                    $percentage = $total_loans > 0 ? ($status['count'] / $total_loans) * 100 : 0;
                                ?>
                                <tr><td><?php echo $count++; ?></td>
                                    <td><?php echo htmlspecialchars($status['status']); ?></td>
                                    <td><?php echo $status['count']; ?></td>
                                    <td><?php echo format_currency($status['amount']); ?></td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar" role="progressbar" style="width: <?php echo $percentage; ?>%;" 
                                                 aria-valuenow="<?php echo $percentage; ?>" aria-valuemin="0" aria-valuemax="100">
                                                <?php echo number_format($percentage, 1); ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Trends and Top Schools -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Monthly Disbursement Trends (Last 6 Months)</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($disbursement_trends)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr><th>No.</th>
                                    <th>Month</th>
                                    <th>Loans</th>
                                    <th>Amount</th>
                                    <th>Avg. Loan Size</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $count =1; foreach ($disbursement_trends as $trend): 
                                    $avg_size = $trend['loan_count'] > 0 ? $trend['total_amount'] / $trend['loan_count'] : 0;
                                ?>
                                <tr><td><?php echo $count++; ?></td>
                                    <td><?php echo date('F Y', strtotime($trend['month'] . '-01')); ?></td>
                                    <td><?php echo $trend['loan_count']; ?></td>
                                    <td><?php echo format_currency($trend['total_amount']); ?></td>
                                    <td><?php echo format_currency($avg_size); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-center text-muted py-3">No disbursement data available for the selected period.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Top Schools by Disbursed Amount</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($top_schools)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr><th>No.</th>
                                    <th>School</th>
                                    <th>Loans</th>
                                    <th>Total Amount</th>
                                    <th>Disbursed</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php  $count =1;foreach ($top_schools as $school): ?>
                                <tr><td><?php echo $count++; ?></td>
                                    <td><?php echo htmlspecialchars($school['school_name']); ?></td>
                                    <td><?php echo $school['loan_count']; ?></td>
                                    <td><?php echo format_currency($school['total_amount']); ?></td>
                                    <td><?php echo format_currency($school['disbursed_amount']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-center text-muted py-3">No school data available for the selected period.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Overdue Loans -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Top 10 Overdue Loans</h5>
        </div>
        <div class="card-body">
            <?php if (!empty($overdue_loans)): ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead>
                        <tr>
                            <th>Loan ID</th>
                            <th>Reference No.</th>
                            <th>Parent</th>
                            <th>Student</th>
                            <th>School</th>
                            <th>Amount Due</th>
                            <th>Due Date</th>
                            <th>Days Overdue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $count =1; foreach ($overdue_loans as $loan): ?>
                        <tr>
                            <td><?php echo $count++; ?></td>
                            <td><?php echo htmlspecialchars($loan['parent_name']); ?></td>
                            <td><?php echo htmlspecialchars($loan['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($loan['school_name']); ?></td>
                            <td><?php echo format_currency($loan['amount_due']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($loan['due_date'])); ?></td>
                            <td><span class="badge bg-danger"><?php echo $loan['days_overdue']; ?> days</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-center text-muted py-3">No overdue loans found.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Export Options -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Export Reports</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="d-grid gap-2">
                        <a href="export_reports.php?type=portfolio&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                           class="btn btn-outline-primary">
                            <i class="fas fa-download me-2"></i>Export Portfolio Summary
                        </a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-grid gap-2">
                        <a href="export_reports.php?type=repayments&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                           class="btn btn-outline-success">
                            <i class="fas fa-download me-2"></i>Export Repayment Report
                        </a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-grid gap-2">
                        <a href="export_reports.php?type=loans&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                           class="btn btn-outline-info">
                            <i class="fas fa-download me-2"></i>Export Loan Details
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>