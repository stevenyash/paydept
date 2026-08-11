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

$page_title = "School Portfolio - PayDebt";
include '../../includes/header.php';
?>

<div class="container-fluid col-md-10 py-4 mt-5">
    <div class="row mt-3">
        <div class="col-12">
            <!-- Welcome Card -->
            <div class="card mb-4">
                <div class="card-header pb-0 bg-success text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0"><?php echo htmlspecialchars($school['school_name']); ?></h6>
                            <p class="text-sm mb-2">School Code: <?php echo htmlspecialchars($school['school_code']); ?> </p>
                            <p class="text-sm mb-2">Contact Person: <?php echo htmlspecialchars($school['contact_person']); ?></p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="school_students.php" class="btn btn-light btn-sm">
                                <i class="fas fa-user-graduate me-1"></i> Manage Students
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
                                        <p class="text-sm mb-0 font-weight-bold">Total Students</p>
                                        <h5 class="font-weight-bolder mb-0"><?php echo number_format($stats['total_students'] ?? 0); ?></h5>
                                        <p class="mb-0">
                                            <span class="text-success text-sm font-weight-bolder">
                                                Parents: <?php echo number_format($stats['parents_served'] ?? 0); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                        <i class="fas fa-user-graduate text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 font-weight-bold">Fees Received</p>
                                        <h5 class="font-weight-bolder mb-0">KES <?php echo number_format($stats['total_fees_received'] ?? 0); ?></h5>
                                        <p class="mb-0">
                                            <span class="text-success text-sm font-weight-bolder">
                                                Loans: <?php echo number_format($stats['total_loans'] ?? 0); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fas fa-money-check-alt text-lg opacity-10"></i>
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
                                        <h5 class="font-weight-bolder mb-0"><?php echo number_format($stats['overall_repayment_rate'] ?? 0, 1); ?>%</h5>
                                        <p class="mb-0">
                                            <span class="text-success text-sm font-weight-bolder">
                                                Repaid: KES <?php echo number_format($stats['total_repaid_by_parents'] ?? 0); ?>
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
                                        <p class="text-sm mb-0 font-weight-bold">MFI Partners</p>
                                        <h5 class="font-weight-bolder mb-0"><?php echo number_format($stats['mfi_partners'] ?? 0); ?></h5>
                                        <p class="mb-0">
                                            <span class="text-success text-sm font-weight-bolder">
                                                Active Loans: <?php echo number_format($stats['active_loans'] ?? 0); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                        <i class="fas fa-handshake text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Two Column Layout -->
            <div class="row mt-4">
                <!-- Recent Fee Receipts -->
                <div class="col-lg-8 mb-4">
                    <div class="card h-100">
                        <div class="card-header pb-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6>Recent Fee Receipts</h6>
                                <a href="payments.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <div class="table-responsive p-0">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr><th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">No.</th> 
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Reference No</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Student/Parent</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Amount</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">MFI Partner</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Date</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($receipts)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-4">
                                                    <div class="text-muted">No fee receipts found.</div>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php $count=1; foreach ($receipts as $receipt): ?>
                                            <tr><td><p class="text-xs font-weight-bold mb-0"><?php echo $count++; ?></p></td>
                                                <td>
                                                    <div class="d-flex px-2 py-1">
                                                        <div class="d-flex flex-column justify-content-center">
                                                            <h6 class="mb-0 text-sm"><?php echo $receipt['loan_reference']; ?></h6>
                                                            <p class="text-xs text-secondary mb-0">Receipt</p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($receipt['student_name']); ?></p>
                                                    <p class="text-xs text-secondary mb-0"><?php echo htmlspecialchars($receipt['parent_name']); ?></p>
                                                </td>
                                                <td>
                                                    <p class="text-xs font-weight-bold mb-0 text-success">KES <?php echo number_format($receipt['amount_received']); ?></p>
                                                </td>
                                                <td>
                                                    <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($receipt['mfi_name']); ?></p>
                                                </td>
                                                <td>
                                                    <p class="text-xs font-weight-bold mb-0"><?php echo date('M j, Y', strtotime($receipt['receipt_date'])); ?></p>
                                                </td>
                                                <td>
                                                    <?php echo get_loan_status_badge($receipt['status']); ?>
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

                <!-- Pending Confirmations & Grade Stats -->
                <div class="col-lg-4 mb-4">
                    <!-- Pending Confirmations -->
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6>Pending Confirmations</h6>
                        </div>
                        <div class="card-body p-3">
                            <?php if (empty($pending)): ?>
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                    <p class="mb-0">No pending confirmations</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($pending as $confirmation): ?>
                                <div class="d-flex justify-content-between align-items-center mb-3 p-2 border rounded">
                                    <div>
                                        <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($confirmation['student_name']); ?></h6>
                                        <p class="text-xs text-secondary mb-0"><?php echo htmlspecialchars($confirmation['parent_name']); ?></p>
                                        <p class="text-xs text-warning mb-0">Pending for <?php echo $confirmation['days_pending']; ?> days</p>
                                    </div>
                                    <div class="text-end">
                                        <span class="text-sm font-weight-bold text-success">KES <?php echo number_format($confirmation['amount_disbursed']); ?></span>
                                        <a href="confirm_receipt.php?loan_id=<?php echo $confirmation['loan_id']; ?>" class="d-block text-xs">Confirm</a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <div class="text-center mt-2">
                                    <a href="confirmations.php" class="btn btn-sm btn-outline-warning">View All Pending</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- MFI Partners -->
                    <div class="card">
                        <div class="card-header pb-0">
                            <h6>MFI Partners</h6>
                        </div>
                        <div class="card-body p-3">
                            <?php if (empty($mfi_partners)): ?>
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-handshake fa-2x text-warning mb-2"></i>
                                    <p class="mb-0">No MFI partners yet</p>
                                </div>
                            <?php else: ?>
                                <?php $count=1;foreach ($mfi_partners as $mfi): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0 text-sm"><?php echo $count++;?>.&nbsp;<?php echo htmlspecialchars($mfi['mfi_name']); ?></h6>
                                        <p class="text-xs text-secondary mb-0"><?php echo number_format($mfi['loan_count']); ?> loans</p>
                                    </div>
                                    <div class="text-end">
                                        <span class="text-sm font-weight-bold text-success">KES <?php echo number_format($mfi['total_disbursed']); ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <div class="text-center mt-2">
                                    <a href="mfi_partners.php" class="btn btn-sm btn-outline-primary">View All Partners</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grade Level Statistics -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h6>Student Statistics by Grade Level</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm table-striped">
                                    <thead>
                                        <tr>
                                            <th>No.</th>
                                            <th>Class</th>
                                            <th>Total Students</th>
                                            <th>Students with Loans</th>
                                            <th>Fees Received</th>
                                            <th>Participation Rate</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($grades)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-3 text-muted">No student data available</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php $count=1; foreach ($grades as $grade): ?>
                                            <tr><td class="fw-bold"><?php echo $count++;?></td>
                                                <td class="fw-bold"> <?php echo htmlspecialchars($grade['class']); ?></td>
                                                <td><?php echo number_format($grade['student_count']); ?></td>
                                                <td><?php echo number_format($grade['students_with_loans']); ?></td>
                                                <td class="text-success fw-bold">KES <?php echo number_format($grade['total_received']); ?></td>
                                                <td>
                                                    <?php 
                                                    $participation_rate = $grade['student_count'] > 0 ? 
                                                        ($grade['students_with_loans'] / $grade['student_count']) * 100 : 0;
                                                    ?>
                                                    <div class="d-flex align-items-center">
                                                        <span class="me-2"><?php echo number_format($participation_rate, 1); ?>%</span>
                                                        <div class="progress" style="width: 100px; height: 6px;">
                                                            <div class="progress-bar bg-info" 
                                                                 role="progressbar" 
                                                                 style="width: <?php echo $participation_rate; ?>%">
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

<?php include '../../includes/footer.php'; ?>

<style>
.progress-wrapper {
    max-width: 120px;
}
.icon-shape {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>