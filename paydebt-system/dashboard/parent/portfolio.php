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

// Get upcoming repayments
$upcoming_repayments = $pdo->prepare("
    SELECT 
        r.*,
        l.loan_id,
        s.student_name,
        sc.school_name
    FROM Repayments r
    JOIN Loans l ON r.loan_id = l.loan_id
    LEFT JOIN Students s ON l.student_id = s.student_id
    LEFT JOIN Schools sc ON l.school_id = sc.school_id
    WHERE l.parent_id = ? AND r.status = 'Pending' AND r.due_date >= CURDATE()
    ORDER BY r.due_date ASC
    LIMIT 5
");
$upcoming_repayments->execute([$parent_id]);
$repayments = $upcoming_repayments->fetchAll();

// Get children/students
$children_stmt = $pdo->prepare("
    SELECT s.*, sc.school_name 
    FROM Students s 
    LEFT JOIN Schools sc ON s.school_id = sc.school_id 
    WHERE s.parent_id = ?
");
$children_stmt->execute([$parent_id]);
$children = $children_stmt->fetchAll();

$page_title = "My Portfolio - PayDebt";
include '../../includes/header.php';
?>

<div class="container-fluid col-md-10 py-4 mt-5">
    <div class="row mt-3">
        <div class="col-12">
            <!-- Welcome Card -->
            <div class="card mb-4">
                <div class="card-header pb-0 bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0">Welcome, <?php echo htmlspecialchars($parent['full_name']); ?>!</h6>
                            <p class="text-sm mb-0">Your Education Financing Dashboard</p>
                        </div>
<div class="d-flex gap-2">
    <a href="apply.php" class="btn btn-light btn-sm">
        <i class="fas fa-plus me-1"></i> Apply for Loan
    </a>
    <a href="generate_portfolio_pdf.php" class="btn btn-light btn-sm" target="_blank">
        <i class="fas fa-file-pdf me-1"></i> Download PDF
    </a>
</div>
                    </div>
                </div>
            </div>

            <!-- Key Metrics Cards -->
            <div class="row">
                <div class="col-xl-3 col-sm-6 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 font-weight-bold">Total Loans</p>
                                        <h5 class="font-weight-bolder mb-0"><?php echo number_format($stats['total_loans'] ?? 0); ?></h5>
                                        <p class="mb-0">
                                            <span class="text-success text-sm font-weight-bolder">
                                                Active: <?php echo number_format($stats['active_loans'] ?? 0); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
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
                                        <p class="text-sm mb-0 font-weight-bold">Total Borrowed</p>
                                        <h5 class="font-weight-bolder mb-0">KES <?php echo number_format($stats['total_borrowed'] ?? 0); ?></h5>
                                        <p class="mb-0">
                                            <span class="text-success text-sm font-weight-bolder">
                                                Received: KES <?php echo number_format($stats['total_received'] ?? 0); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fas fa-hand-holding-usd text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 font-weight-bold">Repayment Rate</p>
                                        <h5 class="font-weight-bolder mb-0"><?php echo number_format($stats['repayment_rate'] ?? 0, 1); ?>%</h5>
                                        <p class="mb-0">
                                            <span class="text-success text-sm font-weight-bolder">
                                                Paid: KES <?php echo number_format($stats['total_repaid'] ?? 0); ?>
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
                                        <p class="text-sm mb-0 font-weight-bold">My Children</p>
                                        <h5 class="font-weight-bolder mb-0"><?php echo count($children); ?></h5>
                                        <p class="mb-0">
                                            <span class="text-success text-sm font-weight-bolder">
                                                In School
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                        <i class="fas fa-user-graduate text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Two Column Layout -->
            <div class="row mt-4">
                <!-- Recent Loans -->
                <div class="col-lg-8 mb-4">
                    <div class="card h-100">
                        <div class="card-header pb-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6>Recent Loan Applications</h6>
                                <a href="Loans.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <div class="table-responsive p-0">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Loan Details</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Student/School</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Amount</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Status</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Progress</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($loans)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4">
                                                    <div class="text-muted">No loan applications found.</div>
                                                    <a href="apply_loan.php" class="btn btn-primary btn-sm mt-2">Apply for Your First Loan</a>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php $count=1; foreach ($loans as $loan): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex px-2 py-1">
                                                        <div class="d-flex flex-column justify-content-center">
                                                            <h6 class="mb-0 text-sm"><?php echo $count++;?>. <?php echo $loan['loan_reference']; ?></h6>
                                                            <p class="text-xs text-secondary mb-0">
                                                                <?php echo date('M j, Y', strtotime($loan['created_at'])); ?>
                                                            </p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($loan['student_name']); ?></p>
                                                    <p class="text-xs text-secondary mb-0"><?php echo htmlspecialchars($loan['school_name']); ?></p>
                                                </td>
                                                <td>
                                                    <p class="text-xs font-weight-bold mb-0">KES <?php echo number_format($loan['amount_requested']); ?></p>
                                                    <?php if ($loan['amount_disbursed'] > 0): ?>
                                                    <p class="text-xs text-success mb-0">Disbursed: KES <?php echo number_format($loan['amount_disbursed']); ?></p>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php echo get_loan_status_badge($loan['status']); ?>
                                                </td>
                                                <td>
                                                    <?php if ($loan['status'] === 'Repayment Active' && $loan['total_installments'] > 0): ?>
                                                    <div class="d-flex align-items-center">
                                                        <div class="progress-wrapper w-100 mx-2">
                                                            <div class="progress-info">
                                                                <span class="text-xs font-weight-bold">
                                                                    <?php echo $loan['paid_installments']; ?>/<?php echo $loan['total_installments']; ?>
                                                                </span>
                                                            </div>
                                                            <div class="progress" style="height: 6px;">
                                                                <div class="progress-bar bg-success" 
                                                                     role="progressbar" 
                                                                     style="width: <?php echo ($loan['paid_installments'] / $loan['total_installments']) * 100; ?>%">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <?php else: ?>
                                                        <span class="text-xs text-muted">N/A</span>
                                                    <?php endif; ?>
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

                <!-- Upcoming Repayments & Children -->
                <div class="col-lg-4 mb-4">
                    <!-- Upcoming Repayments -->
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6>Upcoming Repayments</h6>
                        </div>
                        <div class="card-body p-3">
                            <?php if (empty($repayments)): ?>
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                    <p class="mb-0">No upcoming repayments</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($repayments as $repayment): ?>
                                <div class="d-flex justify-content-between align-items-center mb-3 p-2 border rounded">
                                    <div>
                                        <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($repayment['student_name']); ?></h6>
                                        <p class="text-xs text-secondary mb-0">Due: <?php echo date('M j', strtotime($repayment['due_date'])); ?></p>
                                    </div>
                                    <div class="text-end">
                                        <span class="text-sm font-weight-bold text-success">KES <?php echo number_format($repayment['amount_due']); ?></span>
                                        <a href="repay.php?loan_id=<?php echo $repayment['loan_id']; ?>" class="d-block text-xs">Pay Now</a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <div class="text-center mt-2">
                                    <a href="repay.php" class="btn btn-sm btn-outline-primary">View All Repayments</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- My Children -->
                    <div class="card">
                        <div class="card-header pb-0">
                            <h6>My Children</h6>
                        </div>
                        <div class="card-body p-3">
                            <?php if (empty($children)): ?>
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-user-graduate fa-2x text-warning mb-2"></i>
                                    <p class="mb-0">No Student registered</p>
                                    <a class="btn btn-primary" href="index.php?openModal=addStudentModal">
   <i class="fas fa-plus-circle me-1"></i> Add Student
</a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($children as $child): ?>
                                <div class="d-flex align-items-center mb-3 p-2 border rounded">
                                   <div class="icon icon-shape bg-gradient-warning text-center  me-3">
  <img src="../../assets/images/avatar.png" 
       alt="Avatar" 
       class="rounded-circle mb-3" 
       style="height: 40px; width: 40px; object-fit: cover;">
</div>

                                    <div class="flex-grow-1">
                                        <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($child['student_name']); ?></h6>
                                        <p class="text-xs text-secondary mb-0"><?php echo htmlspecialchars($child['school_name']); ?></p>
                                        <p class="text-xs text-secondary mb-0">Class: <?php echo htmlspecialchars($child['class']); ?></p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <div class="text-center mt-2">
                                    <a href="students.php" class="btn btn-sm btn-outline-primary">Manage Student</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Loan Status Overview -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h6>Loan Status Overview</h6>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3">
                                        <div class="text-primary display-6 fw-bold"><?php echo number_format($stats['pending_loans'] ?? 0); ?></div>
                                        <small class="text-muted">Pending</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3">
                                        <div class="text-info display-6 fw-bold"><?php echo number_format($stats['active_loans'] ?? 0); ?></div>
                                        <small class="text-muted">Active</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3">
                                        <div class="text-warning display-6 fw-bold"><?php echo number_format($stats['repayment_active'] ?? 0); ?></div>
                                        <small class="text-muted">Repaying</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3">
                                        <div class="text-success display-6 fw-bold"><?php echo number_format($stats['cleared_loans'] ?? 0); ?></div>
                                        <small class="text-muted">Cleared</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3">
                                        <div class="text-danger display-6 fw-bold"><?php echo number_format($stats['rejected_loans'] ?? 0); ?></div>
                                        <small class="text-muted">Rejected</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3">
                                        <div class="text-secondary display-6 fw-bold"><?php echo number_format($stats['total_loans'] ?? 0); ?></div>
                                        <small class="text-muted">Total</small>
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


<?php include '../../includes/footer.php'; ?>

<style>
.progress-wrapper {
    max-width: 120px;
}
@media print {
    .btn, .d-print-none {
        display: none !important;
    }
    
    .card {
        border: 1px solid #000 !important;
        box-shadow: none !important;
    }
    
    .text-primary { color: #000 !important; }
    .text-success { color: #000 !important; }
    .text-warning { color: #000 !important; }
    
    .container-fluid {
        max-width: 100% !important;
        padding: 0 !important;
    }
}
.icon-shape {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>