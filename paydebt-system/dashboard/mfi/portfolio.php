<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is an MFI
require_login();
require_role('mfi');


$mfi_id = $_SESSION['user_id'] ?? null;

// Get MFI details
$mfi_stmt = $pdo->prepare("SELECT name, contact_person FROM MicroFinance WHERE mfi_id = ?");
$mfi_stmt->execute([$mfi_id]);
$mfi = $mfi_stmt->fetch();


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'confirm_payment') {
    header('Content-Type: text/html');

    $repayment_id = intval($_POST['repayment_id']);
    $loan_id = intval($_POST['loan_id']);
    $mfi_id = $_SESSION['mfi_id'] ?? null; // assuming MFI is logged in

    try {
        // Start transaction
        $pdo->beginTransaction();

        // Update repayment
        $update = $pdo->prepare("
            UPDATE Repayments 
            SET status = 'Paid', 
                amount_paid = amount_due, 
                paid_date = NOW() 
            WHERE repayment_id = ? AND status != 'Paid'
        ");
        $update->execute([$repayment_id]);

        if ($update->rowCount() > 0) {
            // Check if all repayments are now paid
            $check_remaining = $pdo->prepare("
                SELECT COUNT(*) as remaining 
                FROM Repayments 
                WHERE loan_id = ? AND status != 'Paid'
            ");
            $check_remaining->execute([$loan_id]);
            $remaining = $check_remaining->fetch();

            // If no remaining payments, mark loan as cleared
            if ($remaining['remaining'] == 0) {
                $update_loan = $pdo->prepare("
                    UPDATE Loans 
                    SET status = 'Cleared' 
                    WHERE loan_id = ?
                ");
                $update_loan->execute([$loan_id]);

                // Log loan cleared
                logActivity(
                    $pdo,
                    "loan_cleared",
                    "Loan #$loan_id has been fully cleared",
                    'mfi',
                    $mfi_id,
                    'Loan',
                    $loan_id,
                    "success"
                );
            }

            $pdo->commit();

            // Log the repayment confirmation
            logActivity(
                $pdo,
                "payment_confirmation",
                "Confirmed payment for repayment ID: $repayment_id (Loan #$loan_id)",
                'mfi',
                $mfi_id,
                'Repayment',
                $repayment_id,
                "success"
            );

            // Return success message FIRST, then the loan details
            echo "<div class='alert alert-success'>Payment confirmed successfully!</div>";
            exit;
        } else {
            throw new Exception("Repayment not found or already paid");
        }
    } catch (Exception $e) {
        $pdo->rollBack();

        // Log failure
        logActivity(
            $pdo,
            "payment_confirmation_failed",
            "Failed to confirm repayment ID: $repayment_id (Loan #$loan_id). Error: " . $e->getMessage(),
            'mfi',
            $mfi_id,
            'Repayment',
            $repayment_id,
            "failed"
        );

        echo "<div class='alert alert-danger'>Error confirming payment: " . $e->getMessage() . "</div>";
        exit;
    }
}


// Get portfolio statistics
$portfolio_stats = $pdo->prepare("
    SELECT l.*,
        COUNT(l.loan_id) as toNotal_loans,
        SUM(l.amount_disbursed) as total_portfolio_value,
        SUM(l.amount_disbursed) as total_disbursed,
        AVG(l.amount_disbursed) as average_loan_size,
        COUNT(CASE WHEN l.status = 'Disbursed' THEN 1 END) as active_loans,
        COUNT(CASE WHEN l.status = 'Repayment Active' THEN 1 END) as repayment_active,
        COUNT(CASE WHEN l.status = 'Cleared' THEN 1 END) as cleared_loans,
        COUNT(CASE WHEN l.status = 'Defaulted' THEN 1 END) as defaulted_loans,
        COUNT(CASE WHEN l.status = 'Pending' THEN 1 END) as pending_loans,
        SUM(CASE WHEN l.status IN ('Disbursed','Repayment Active') THEN l.amount_disbursed ELSE 0 END) as active_portfolio_value,
        COALESCE(SUM(r.total_paid),0) as total_repaid,
        COALESCE(SUM(r.total_paid) / NULLIF(SUM(l.amount_disbursed),0) * 100,0) as repayment_rate
    FROM Loans l
    LEFT JOIN (
        SELECT loan_id, SUM(amount_paid) as total_paid
        FROM Repayments
        GROUP BY loan_id
    ) r ON l.loan_id = r.loan_id
    WHERE l.mfi_id = ?
");
$portfolio_stats->execute([$mfi_id]);
$stats = $portfolio_stats->fetch();


// Get monthly disbursement data for chart
$monthly_data = $pdo->prepare("
    SELECT 
        DATE_FORMAT(l.disbursed_date, '%Y-%m') as month,
        COUNT(l.loan_id) as loan_count,
        SUM(l.amount_disbursed) as amount_disbursed,
        COALESCE(SUM(r.total_paid),0) as amount_repaid
    FROM Loans l
    LEFT JOIN (
        SELECT loan_id, SUM(amount_paid) as total_paid
        FROM Repayments
        GROUP BY loan_id
    ) r ON l.loan_id = r.loan_id
    WHERE l.mfi_id = ? AND l.disbursed_date IS NOT NULL
    GROUP BY DATE_FORMAT(l.disbursed_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");
$monthly_data->execute([$mfi_id]);
$monthly_stats = $monthly_data->fetchAll();



// Get loan status distribution
$status_distribution = $pdo->prepare("
    SELECT 
        status,
        COUNT(*) as loan_count,
        SUM(amount_disbursed) as total_amount,
        AVG(amount_disbursed) as avg_amount
    FROM Loans 
    WHERE mfi_id = ? AND status IS NOT NULL
    GROUP BY status
    ORDER BY loan_count DESC
");
$status_distribution->execute([$mfi_id]);
$status_stats = $status_distribution->fetchAll();

// Get recent loans
$recent_loans = $pdo->prepare("
    SELECT 
        l.*,
        p.full_name as parent_name,
        s.student_name,
        sc.school_name,
        DATEDIFF(CURRENT_DATE, l.disbursed_date) as days_since_disbursement
    FROM Loans l
    LEFT JOIN Parents p ON l.parent_id = p.parent_id
    LEFT JOIN Students s ON l.student_id = s.student_id
    LEFT JOIN Schools sc ON l.school_id = sc.school_id
    WHERE l.mfi_id = ?
    ORDER BY l.created_at DESC
    LIMIT 10
");
$recent_loans->execute([$mfi_id]);
$loans = $recent_loans->fetchAll();

// Get top performing schools
$top_schools = $pdo->prepare("
    SELECT 
        sc.school_name,
        COUNT(l.loan_id) as loan_count,
        SUM(l.amount_disbursed) as total_disbursed,
        AVG(l.amount_disbursed) as avg_loan_size,
        COALESCE(SUM(r.total_paid),0) as total_repaid,
        COALESCE(SUM(r.total_paid) / NULLIF(SUM(l.amount_disbursed),0) * 100,0) as repayment_rate
    FROM Loans l
    JOIN Schools sc ON l.school_id = sc.school_id
    LEFT JOIN (
        SELECT loan_id, SUM(amount_paid) as total_paid
        FROM Repayments
        GROUP BY loan_id
    ) r ON l.loan_id = r.loan_id
    WHERE l.mfi_id = ?
    GROUP BY sc.school_id, sc.school_name
    ORDER BY total_disbursed DESC
    LIMIT 5
");
$top_schools->execute([$mfi_id]);
$schools = $top_schools->fetchAll();



// Calculate portfolio health metrics
$portfolio_health = [
    'at_risk' => $stats['defaulted_loans'] + ($stats['active_loans'] * 0.1), // Example calculation
    'healthy' => $stats['cleared_loans'] + ($stats['repayment_active'] * 0.8),
    'average_repayment_days' => 45, // This would come from actual data in a real system
    'recovery_rate' => 85.5 // Example percentage
];

if (isset($_GET['ajax']) && $_GET['ajax'] === 'loan_details' && isset($_GET['id'])) {
    $loan_id = intval($_GET['id']);

    // Loan details
    $stmt = $pdo->prepare("
        SELECT l.*, 
               p.full_name as parent_name, 
               s.student_name, 
               sc.school_name 
        FROM Loans l
        LEFT JOIN Parents p ON l.parent_id = p.parent_id
        LEFT JOIN Students s ON l.student_id = s.student_id
        LEFT JOIN Schools sc ON l.school_id = sc.school_id
        WHERE l.loan_id = ? AND l.mfi_id = ?
    ");
    $stmt->execute([$loan_id, $mfi_id]);
    $loan = $stmt->fetch();

    if ($loan) {
?>
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-file-invoice-dollar me-2"></i>
                    Reference No: <?php echo $loan['loan_reference']; ?>
                </h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless align-middle mb-0" data-loan-id="<?php echo $loan['loan_id']; ?>">
                    <tr>
                        <th width="35%"><i class="fas fa-user me-2 text-secondary"></i>Parent</th>
                        <td><?php echo htmlspecialchars($loan['parent_name']); ?></td>
                    </tr>
                    <tr>
                        <th><i class="fas fa-child me-2 text-secondary"></i>Student</th>
                        <td><?php echo htmlspecialchars($loan['student_name']); ?></td>
                    </tr>
                    <tr>
                        <th><i class="fas fa-school me-2 text-secondary"></i>School</th>
                        <td><?php echo htmlspecialchars($loan['school_name']); ?></td>
                    </tr>
                    <tr>
                        <th><i class="fas fa-money-bill-wave me-2 text-secondary"></i>Amount Disbursed</th>
                        <td><span class="fw-bold text-success">KES <?php echo number_format($loan['amount_disbursed']); ?></span></td>
                    </tr>
                    <tr>
                        <th><i class="fas fa-info-circle me-2 text-secondary"></i>Status</th>
                        <td>
                            <span class='badge fw-bold'><?php echo get_loan_status_badge($loan['status']); ?></span>

                        </td>
                    </tr>
                    <tr>
                        <th><i class="fas fa-calendar-alt me-2 text-secondary"></i>Disbursed Date</th>
                        <td><?php echo $loan['disbursed_date'] ? date('M j, Y', strtotime($loan['disbursed_date'])) : '<span class="text-muted">Not Disbursed</span>'; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Repayment Schedule -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-light">
                <h6 class="mb-0">
                    <i class="fas fa-receipt me-2 text-secondary"></i>
                    Repayment Schedule
                </h6>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm table-striped table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Amount Due</th>
                            <th>Amount Paid</th>
                            <th>Due Date</th>
                            <th>Paid Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $repayments = $pdo->prepare("
    SELECT * FROM Repayments 
    WHERE loan_id = ? 
    ORDER BY installment_no ASC
");
                        $repayments->execute([$loan_id]);
                        $rows = $repayments->fetchAll();

                        if ($rows) {
                            $canPay = true; // flag to track sequential payment
                            foreach ($rows as $r) {


                                echo "<tr>
            <td>{$r['installment_no']}</td>
            <td>KES " . number_format($r['amount_due'], 2) . "</td>
            <td class='fw-bold text-success'>KES " . number_format($r['amount_paid'], 2) . "</td>
            <td>" . date('M j, Y', strtotime($r['due_date'])) . "</td>
            <td>" . ($r['paid_date'] ? date('M j, Y', strtotime($r['paid_date'])) : '<span class=\"text-muted\">Not Paid</span>') . "</td>
            <td>" . get_loan_status_badge($r['status']) . "</td>
            <td>";

                                if ($r['status'] !== 'Paid') {
                                    if ($canPay) {
                                        echo "<button class='btn btn-sm btn-success confirm-payment' 
                        data-id='{$r['repayment_id']}'>
                        <i class='fas fa-check'></i> Confirm Payment
                      </button>";
                                        $canPay = false; // next installments locked until this is paid
                                    } else {
                                        echo "<button class='btn btn-sm btn-secondary' disabled>
                        <i class='fas fa-lock'></i> Locked
                      </button>";
                                    }
                                }

                                echo "</td></tr>";

                                if ($r['status'] !== 'Paid') {
                                    $canPay = false; // block next installments
                                }
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center text-muted py-3'>No repayment records found.</td></tr>";
                        }
                        ?>

                    </tbody>
                </table>
            </div>
        </div>
<?php
    } else {
        echo "<div class='alert alert-danger text-center'>
                <i class='fas fa-exclamation-circle me-2'></i> Loan not found.
              </div>";
    }
    exit;
}


$page_title = "Loan Portfolio - PayDebt";
include '../../includes/header.php';

?>

<div class="container-fluid col-md-9 py-4 mt-5">
    <div class="row mt-3">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0">Loan Portfolio Overview</h6>
                            <p class="text-sm mb-0">MFI: <?php echo htmlspecialchars($mfi['name']); ?></p>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-primary btn-sm" onclick="exportPortfolioData()">
                                <i class="fas fa-download me-1"></i> Export Report
                            </button>
                            <button class="btn btn-primary btn-sm" onclick="window.print()">
                                <i class="fas fa-print me-1"></i> Print
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body p-3">
                    <!-- Key Metrics Cards -->
                    <div class="row">
                        <div class="col-xl-3 col-sm-6 mb-4">
                            <div class="card">
                                <div class="card-body p-3">
                                    <div class="row">
                                        <div class="col-8">
                                            <div class="numbers">
                                                <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Portfolio Value</p>
                                                <h5 class="font-weight-bolder mb-0">
                                                    KES <?php echo number_format($stats['total_portfolio_value'] ?? 0); ?>
                                                </h5>
                                                <p class="mb-0">
                                                    <span class="text-success text-sm font-weight-bolder">
                                                        Active: KES <?php echo number_format($stats['active_portfolio_value'] ?? 0); ?>
                                                    </span>
                                                </p>
                                            </div>
                                        </div>
                                        <div class="col-4 text-end">
                                            <div class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                                <i class="fas fa-wallet text-lg opacity-10"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-sm-6 mb-4">
                            <div class="card">
                                <div class="card-body p-3">
                                    <div class="row">
                                        <div class="col-8">
                                            <div class="numbers">
                                                <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Loans</p>
                                                <h5 class="font-weight-bolder mb-0"><?php echo number_format($stats['total_loans'] ?? 0); ?></h5>
                                                <p class="mb-0">
                                                    <span class="text-success text-sm font-weight-bolder">Active: <?php echo number_format($stats['active_loans'] ?? 0); ?></span>
                                                </p>
                                            </div>
                                        </div>
                                        <div class="col-4 text-end">
                                            <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                                <i class="fas fa-file-invoice-dollar text-lg opacity-10"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-sm-6 mb-4">
                            <div class="card">
                                <div class="card-body p-3">
                                    <div class="row">
                                        <div class="col-8">
                                            <div class="numbers">
                                                <p class="text-sm mb-0 text-capitalize font-weight-bold">Repayment Rate</p>
                                                <h5 class="font-weight-bolder mb-0"><?php echo number_format($stats['repayment_rate'] ?? 0, 1); ?>%</h5>
                                                <p class="mb-0">
                                                    <span class="text-success text-sm font-weight-bolder">
                                                        Collected: KES <?php echo number_format($stats['total_repaid'] ?? 0); ?>
                                                    </span>
                                                </p>
                                            </div>
                                        </div>
                                        <div class="col-4 text-end">
                                            <div class="icon icon-shape bg-gradient-info shadow text-center border-radius-md">
                                                <i class="fas fa-chart-line text-lg opacity-10"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-sm-6 mb-4">
                            <div class="card">
                                <div class="card-body p-3">
                                    <div class="row">
                                        <div class="col-8">
                                            <div class="numbers">
                                                <p class="text-sm mb-0 text-capitalize font-weight-bold">Avg Loan Size</p>
                                                <h5 class="font-weight-bolder mb-0">KES <?php echo number_format($stats['average_loan_size'] ?? 0); ?></h5>
                                                <p class="mb-0">
                                                    <span class="text-success text-sm font-weight-bolder">
                                                        Disbursed: KES <?php echo number_format($stats['total_disbursed'] ?? 0); ?>
                                                    </span>
                                                </p>
                                            </div>
                                        </div>
                                        <div class="col-4 text-end">
                                            <div class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                                <i class="fas fa-balance-scale text-lg opacity-10"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts and Detailed Metrics -->
                    <div class="row mt-4">
                        <!-- Loan Status Distribution -->
                        <div class="col-lg-6 mb-4">
                            <div class="card h-100">
                                <div class="card-header pb-0">
                                    <h6>Loan Status Distribution</h6>
                                </div>
                                <div class="card-body p-3">
                                    <div class="chart-container">
                                        <canvas id="statusChart" height="300"></canvas>
                                    </div>
                                    <div class="mt-3">
                                        <?php foreach ($status_stats as $status): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="badge">
                                                    <?php echo  get_loan_status_badge($status['status']); ?>
                                                </span>
                                                <span class="text-sm font-weight-bold">
                                                    <?php echo number_format($status['loan_count']); ?> loans
                                                    (KES <?php echo number_format($status['total_amount']); ?>)
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Monthly Performance -->
                        <div class="col-lg-6 mb-4">
                            <div class="card h-100">
                                <div class="card-header pb-0">
                                    <h6>Monthly Performance</h6>
                                </div>
                                <div class="card-body p-3">
                                    <div class="chart-container">
                                        <canvas id="monthlyChart" height="300"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Loans Table -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card mb-4">
                                <div class="card-header pb-0">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h6>Recent Loans</h6>
                                        <a href="applications.php" class="btn btn-sm btn-outline-primary">View All Loans</a>
                                    </div>
                                </div>
                                <div class="card-body px-0 pt-0 pb-2">
                                    <div class="table-responsive p-0">
                                        <table class="table align-items-center mb-0">
                                            <thead>
                                                <tr><th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">No.</th>
                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Reference NO</th>
                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Parent/Student</th>
                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Amount</th>
                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Status</th>
                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Disbursement Date</th>
                                                    <th class="text-secondary opacity-7"></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($loans)): ?>
                                                    <tr>
                                                        <td colspan="6" class="text-center py-4">
                                                            <div class="text-muted">No loans found in your portfolio.</div>
                                                        </td>
                                                    </tr>
                                                <?php else: ?>
                                                    <?php $count =1; foreach ($loans as $loan): ?>
                                                        <tr><td><?php echo $count++; ?></td>
                                                            <td>
                                                                <div class="d-flex px-2 py-1">
                                                                    <div class="d-flex flex-column justify-content-center">
                                                                        <h6 class="mb-0 text-sm"><?php echo $loan['loan_reference']; ?></h6>
                                                                        <p class="text-xs text-secondary mb-0"><?php echo htmlspecialchars($loan['school_name']); ?></p>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($loan['parent_name']); ?></p>
                                                                <p class="text-xs text-secondary mb-0"><?php echo htmlspecialchars($loan['student_name']); ?></p>
                                                            </td>
                                                            <td>
                                                                <p class="text-xs font-weight-bold mb-0">KES <?php echo number_format($loan['amount_disbursed']); ?></p>
                                                                <p class="text-xs text-secondary mb-0">Disbursed: KES <?php echo number_format($loan['amount_disbursed']); ?></p>
                                                            </td>
                                                            <td><?php echo get_loan_status_badge($loan['status']); ?></td>
                                                            <td>
                                                                <span class="text-secondary text-xs font-weight-bold">
                                                                    <?php echo $loan['disbursed_date'] ? date('M j, Y', strtotime($loan['disbursed_date'])) : 'Not Disbursed'; ?>
                                                                </span>
                                                            </td>
                                                            <td class="align-middle">
                                                                <a href="#"
                                                                    class="btn btn-link text-dark px-3 mb-0 view-loan"
                                                                    data-loan-id="<?php echo $loan['loan_id']; ?>">
                                                                    <i class="fas fa-eye text-info me-2"></i>View
                                                                </a>

                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Top Performing Schools -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header pb-0">
                                    <h6>Top Performing Schools</h6>
                                </div>
                                <div class="card-body px-0 pt-0 pb-2">
                                    <div class="table-responsive p-0">
                                        <table class="table align-items-center mb-0">
                                            <thead>
                                                <tr><th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">No.</th>
                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">School</th>
                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Loans</th>
                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Total Disbursed</th>
                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Avg Loan Size</th>
                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Repayment Rate</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($schools)): ?>
                                                    <tr>
                                                        <td colspan="5" class="text-center py-4">
                                                            <div class="text-muted">No school data available.</div>
                                                        </td>
                                                    </tr>
                                                <?php else: ?>
                                                    <?php $count =1; foreach ($schools as $school): ?>
                                                        <tr><td><?php echo $count++; ?></td>
                                                            <td>
                                                                <div class="d-flex px-2 py-1">
                                                                    <div class="d-flex flex-column justify-content-center">
                                                                        <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($school['school_name']); ?></h6>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <p class="text-xs font-weight-bold mb-0"><?php echo number_format($school['loan_count']); ?></p>
                                                            </td>
                                                            <td>
                                                                <p class="text-xs font-weight-bold mb-0">KES <?php echo number_format($school['total_disbursed']); ?></p>
                                                            </td>
                                                            <td>
                                                                <p class="text-xs font-weight-bold mb-0">KES <?php echo number_format($school['avg_loan_size']); ?></p>
                                                            </td>
                                                            <td>
                                                                <div class="d-flex align-items-center">
                                                                    <span class="me-2 text-xs font-weight-bold"><?php echo number_format($school['repayment_rate'], 1); ?>%</span>
                                                                    <div>
                                                                        <div class="progress" style="width: 100px; height: 6px;">
                                                                            <div class="progress-bar 
                                                                            <?php echo $school['repayment_rate'] >= 80 ? 'bg-success' : ($school['repayment_rate'] >= 60 ? 'bg-warning' : 'bg-danger'); ?>"
                                                                                role="progressbar"
                                                                                style="width: <?php echo min($school['repayment_rate'], 100); ?>%">
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Loan Details Modal -->
<div class="modal fade" id="loanDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Loan Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="loanDetailsContent">
                    <p class="text-center text-muted">Loading loan details...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Function to load loan details into modal
    function loadLoanDetails(loanId) {
        // Show modal
        let modal = new bootstrap.Modal(document.getElementById('loanDetailsModal'));
        document.getElementById("loanDetailsContent").innerHTML =
            "<p class='text-center text-muted'>Loading loan details...</p>";
        modal.show();

        // Fetch loan details
        fetch("portfolio.php?ajax=loan_details&id=" + loanId)
            .then(response => response.text())
            .then(data => {
                document.getElementById("loanDetailsContent").innerHTML = data;
                // Re-attach event listeners to the newly loaded confirm payment buttons
                attachPaymentHandlers();
            })
            .catch(err => {
                document.getElementById("loanDetailsContent").innerHTML =
                    "<p class='text-danger text-center'>Failed to load loan details.</p>";
            });
    }

    // Function to attach event handlers to confirm payment buttons
    // Function to attach event handlers to confirm payment buttons
    function attachPaymentHandlers() {
        // Remove any existing event listeners first
        document.querySelectorAll('.confirm-payment').forEach(btn => {
            btn.replaceWith(btn.cloneNode(true));
        });

        // Attach new event listeners
        document.querySelectorAll('.confirm-payment').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                let repaymentId = this.getAttribute('data-id');
                let loanId = document.querySelector('#loanDetailsContent table')?.getAttribute('data-loan-id');

                if (!loanId) {
                    alert('Error: Could not identify loan.');
                    return;
                }

                if (confirm("Are you sure you want to confirm this payment?")) {
                    // Show loading state
                    const originalText = this.innerHTML; // Store original button text
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    this.disabled = true;

                    // Create form data
                    const formData = new FormData();
                    formData.append('ajax', 'confirm_payment');
                    formData.append('repayment_id', repaymentId);
                    formData.append('loan_id', loanId);

                    // Send AJAX request
                    fetch('portfolio.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.text())
                        .then(data => {
                            // Check if the response contains success message
                            if (data.includes('alert alert-success')) {
                                // Show success notification
                                showNotification('Payment confirmed successfully!', 'success');

                                // Reload the loan details to reflect changes
                                loadLoanDetails(loanId);

                            } else if (data.includes('alert alert-danger')) {
                                // Extract the error message
                                const tempDiv = document.createElement('div');
                                tempDiv.innerHTML = data;
                                const errorAlert = tempDiv.querySelector('.alert-danger');
                                const errorMsg = errorAlert ? errorAlert.textContent : 'Payment confirmation failed';
                                showNotification(errorMsg, 'danger');

                                // Reset button state on error
                                this.innerHTML = originalText;
                                this.disabled = false;

                            } else {
                                // Fallback: If no clear message, but something returned, assume success
                                showNotification('Payment recorded successfully!', 'success');
                                loadLoanDetails(loanId);
                            }
                        })

                        .catch(error => {
                            console.error('Error:', error);
                            showNotification('Error confirming payment: ' + error, 'danger');
                            // Reset button state
                            this.innerHTML = originalText;
                            this.disabled = false;
                        });
                }
            });
        });
    }

    // Function to show notifications
    function showNotification(message, type = 'info') {
        // Remove any existing notifications
        const existingAlert = document.querySelector('.custom-alert');
        if (existingAlert) {
            existingAlert.remove();
        }

        // Create new notification
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} custom-alert position-fixed`;
        alert.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        alert.innerHTML = `
        <div class="d-flex justify-content-between align-items-center">
            <span>${message}</span>
            <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
        </div>
    `;

        document.body.appendChild(alert);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (alert.parentElement) {
                alert.remove();
            }
        }, 5000);
    }

    // Initialize when document is ready
    document.addEventListener("DOMContentLoaded", function() {
        // Attach click handlers to view loan buttons
        document.querySelectorAll(".view-loan").forEach(function(btn) {
            btn.addEventListener("click", function(e) {
                e.preventDefault();
                let loanId = this.getAttribute("data-loan-id");
                loadLoanDetails(loanId);
            });
        });

        // Initialize charts
        initializeCharts();
    });

    // Initialize charts function
    function initializeCharts() {
        // Status distribution chart
        const statusCtx = document.getElementById('statusChart');
        if (statusCtx) {
            new Chart(statusCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: [
                        <?php foreach ($status_stats as $status): ?> '<?php echo $status['status']; ?>',
                        <?php endforeach; ?>
                    ],
                    datasets: [{
                        data: [
                            <?php foreach ($status_stats as $status): ?>
                                <?php echo $status['loan_count']; ?>,
                            <?php endforeach; ?>
                        ],
                        backgroundColor: [
                            '#28a745', '#17a2b8', '#007bff', '#ffc107', '#dc3545', '#6c757d'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }

        // Monthly performance chart
        const monthlyCtx = document.getElementById('monthlyChart');
        if (monthlyCtx) {
            new Chart(monthlyCtx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [
                        <?php foreach (array_reverse($monthly_stats) as $month): ?> '<?php echo date('M Y', strtotime($month['month'] . '-01')); ?>',
                        <?php endforeach; ?>
                    ],
                    datasets: [{
                            label: 'Amount Disbursed',
                            data: [
                                <?php foreach (array_reverse($monthly_stats) as $month): ?>
                                    <?php echo $month['amount_disbursed']; ?>,
                                <?php endforeach; ?>
                            ],
                            backgroundColor: '#007bff',
                            borderColor: '#007bff',
                            borderWidth: 1
                        },
                        {
                            label: 'Amount Repaid',
                            data: [
                                <?php foreach (array_reverse($monthly_stats) as $month): ?>
                                    <?php echo $month['amount_repaid']; ?>,
                                <?php endforeach; ?>
                            ],
                            backgroundColor: '#28a745',
                            borderColor: '#28a745',
                            borderWidth: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'KES ' + value.toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        }
    }

    // Export function
    function exportPortfolioData() {
        const data = {
            mfiName: '<?php echo $mfi['name']; ?>',
            exportDate: new Date().toLocaleDateString(),
            portfolioValue: <?php echo $stats['total_portfolio_value'] ?? 0; ?>,
            totalLoans: <?php echo $stats['total_loans'] ?? 0; ?>,
            repaymentRate: <?php echo $stats['repayment_rate'] ?? 0; ?>
        };

        const dataStr = "data:text/json;charset=utf-8," + encodeURIComponent(JSON.stringify(data, null, 2));
        const downloadAnchorNode = document.createElement('a');
        downloadAnchorNode.setAttribute("href", dataStr);
        downloadAnchorNode.setAttribute("download", "portfolio_report_" + new Date().toISOString().split('T')[0] + ".json");
        document.body.appendChild(downloadAnchorNode);
        downloadAnchorNode.click();
        downloadAnchorNode.remove();

        showNotification('Portfolio report exported successfully!', 'success');
    }
</script>
<?php include '../../includes/footer.php'; ?>