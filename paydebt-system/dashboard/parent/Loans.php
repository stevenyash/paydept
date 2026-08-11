<?php
error_reporting(E_ALL);       
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1); 

session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is a parent
require_login();
require_role('parent');

$parent_id = $_SESSION['user_id'];

// Get parent's loan applications 
$query = "SELECT 
            l.*,
            s.student_name,
            sc.school_name,
            m.name as mfi_name,
            (
                SELECT COALESCE(SUM(r.amount_paid), 0) 
                FROM Repayments r 
                WHERE r.loan_id = l.loan_id AND r.status = 'Paid'
            ) AS total_paid
          FROM Loans l
          LEFT JOIN Students s ON l.student_id = s.student_id
          LEFT JOIN Schools sc ON l.school_id = sc.school_id
          LEFT JOIN MicroFinance m ON l.mfi_id = m.mfi_id
          WHERE l.parent_id = :parent_id
          ORDER BY l.created_at DESC";


$stmt = $pdo->prepare($query);
$stmt->bindParam(':parent_id', $parent_id);
$stmt->execute();
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get parent's students for loan application
$students_query = "SELECT * FROM Students WHERE parent_id = :parent_id ORDER BY student_name";
$students_stmt = $pdo->prepare($students_query);
$students_stmt->bindParam(':parent_id', $parent_id);
$students_stmt->execute();
$students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get schools
$schools_query = "SELECT * FROM Schools ORDER BY school_name";
$schools_stmt = $pdo->prepare($schools_query);
$schools_stmt->execute();
$schools = $schools_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "My Loan Applications - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <h2>My Loan Applications</h2>
        <a type="button" class="btn btn-primary" href="apply.php">
            <i class="fas fa-plus me-2"></i>Apply for New Loan
        </a>
    </div>
    
    <?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="row mb-4">
        <!-- Loan Statistics -->
        <div class="col-md-3 mb-3">
            <div class="card dashboard-stat bg-primary">
                <div class="card-body text-center">
                    <div class="stat-number"><?php echo count($loans); ?></div>
                    <div class="stat-label">Total Applications</div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card dashboard-stat bg-info">
                <div class="card-body text-center">
                    <?php
                    $approved_loans = array_filter($loans, function($loan) {
                        return in_array($loan['status'], ['Approved (Pending Disbursement)', 'Disbursed', 'Repayment Active', 'Cleared']);
                    });
                    ?>
                    <div class="stat-number"><?php echo count($approved_loans); ?></div>
                    <div class="stat-label">Approved Loans</div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card dashboard-stat bg-warning">
                <div class="card-body text-center">
                    <?php
                    $pending_loans = array_filter($loans, function($loan) {
                        return in_array($loan['status'], ['Draft', 'Under Review']);
                    });
                    ?>
                    <div class="stat-number"><?php echo count($pending_loans); ?></div>
                    <div class="stat-label">Pending Review</div>
                </div>
            </div>
        </div>
        
       <div class="col-md-3 mb-3">
    <div class="card dashboard-stat bg-success">
        <div class="card-body text-center">
            <?php
            $total_balance = 0;
            foreach ($loans as $loan) {
                // Only include loans that have been disbursed and are active
                if (in_array($loan['status'], ['Disbursed', 'Repayment Active']) && !empty($loan['amount_disbursed'])) {
                    $disbursed = (float)$loan['amount_disbursed'];
                    $paid = (float)$loan['total_paid'];
                    $total_balance += max($disbursed - $paid, 0);
                }
            }
            ?>
            <div class="stat-number"><?php echo format_currency($total_balance); ?></div>
            <div class="stat-label">Current Balance</div>
        </div>
    </div>
</div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">My Loan Applications</h5>
        </div>
        <div class="card-body">
            <?php if (count($loans) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr><th>No.</th>
                            <th>Loan ID</th>
                            <th>Student</th>
                            <th>School</th>
                            <th>Amount Requested</th>
                            <th>Status</th>
                            <th>Applied Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $count=1; foreach ($loans as $loan): ?>
                        <tr><td><?php echo $count++;?></td>
                            <td><?php echo $loan['loan_reference']; ?></td>
                            <td><?php echo htmlspecialchars($loan['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($loan['school_name']); ?></td>
                            <td><?php echo format_currency($loan['amount_requested']); ?></td>
                            <td><?php echo get_loan_status_badge($loan['status']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($loan['created_at'])); ?></td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#viewLoanModal<?php echo $loan['loan_id']; ?>">
                                        View
                                    </button>
                                    <?php if ($loan['status'] == 'Draft'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-success" 
                                            data-bs-toggle="modal" data-bs-target="#submitLoanModal<?php echo $loan['loan_id']; ?>">
                                        Submit
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-file-invoice-dollar fa-4x text-muted mb-3"></i>
                <h5>No Loan Applications</h5>
                <p class="text-muted">You haven't applied for any loans yet. Get started by applying for your first loan.</p>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#applyLoanModal">
                    Apply for Loan
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Apply Loan Modal -->
<div class="modal fade" id="applyLoanModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Apply for New Loan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="student_id" class="form-label">Student <span class="text-danger">*</span></label>
                        <select class="form-select" id="student_id" name="student_id" required>
                            <option value="">Select Student</option>
                            <?php foreach ($students as $student): ?>
                            <option value="<?php echo $student['student_id']; ?>">
                                <?php echo htmlspecialchars($student['student_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="school_id" class="form-label">School <span class="text-danger">*</span></label>
                        <select class="form-select" id="school_id" name="school_id" required>
                            <option value="">Select School</option>
                            <?php foreach ($schools as $school): ?>
                            <option value="<?php echo $school['school_id']; ?>">
                                <?php echo htmlspecialchars($school['school_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="amount_requested" class="form-label">Loan Amount (KES) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="amount_requested" name="amount_requested" 
                               min="1000" step="100" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="repayment_period" class="form-label">Repayment Period (Months) <span class="text-danger">*</span></label>
                        <select class="form-select" id="repayment_period" name="repayment_period" required>
                            <option value="">Select Period</option>
                            <option value="3">3 Months</option>
                            <option value="6">6 Months</option>
                            <option value="9">9 Months</option>
                            <option value="12">12 Months</option>
                        </select>
                    </div>
                    
                    <div class="alert alert-info">
                        <h6 class="alert-heading">Note:</h6>
                        <p class="mb-0">After creating this loan application, you'll need to pay a small access fee to verify your application before it can be submitted for review.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="apply_loan" class="btn btn-primary">Create Application</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View and Submit Modals for each Loan -->
<?php foreach ($loans as $loan): ?>
<!-- View Loan Modal -->
<div class="modal fade" id="viewLoanModal<?php echo $loan['loan_id']; ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Loan Application: <?php echo $loan['loan_reference']; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Student:</strong> <?php echo htmlspecialchars($loan['student_name']); ?>
                    </div>
                    <div class="col-md-6">
                        <strong>School:</strong> <?php echo htmlspecialchars($loan['school_name']); ?>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Amount Requested:</strong> <?php echo format_currency($loan['amount_requested']); ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Amount Approved:</strong> 
                        <?php echo $loan['amount_approved'] ? format_currency($loan['amount_approved']) : 'Not Approved Yet'; ?>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Repayment Period:</strong> <?php echo $loan['repayment_period'] ? $loan['repayment_period'] . ' months' : 'Not set'; ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Interest Rate:</strong> <?php echo $loan['interest_rate'] ? $loan['interest_rate'] . '%' : 'Not set'; ?>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Status:</strong> <?php echo get_loan_status_badge($loan['status']); ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Payment Verification:</strong> 
                        <span class="badge bg-<?php echo $loan['payment_verified'] == 'Yes' ? 'success' : ($loan['payment_verified'] == 'No' ? 'danger' : 'warning'); ?>">
                            <?php echo $loan['payment_verified']; ?>
                        </span>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Applied Date:</strong> <?php echo date('M j, Y g:i a', strtotime($loan['created_at'])); ?>
                    </div>
                    <?php if ($loan['approval_date']): ?>
                    <div class="col-md-6">
                        <strong>Approval Date:</strong> <?php echo date('M j, Y', strtotime($loan['approval_date'])); ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($loan['status'] == 'Disbursed' || $loan['status'] == 'Repayment Active'): ?>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Amount Disbursed:</strong> <?php echo format_currency($loan['amount_disbursed']); ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Disbursement Date:</strong> <?php echo date('M j, Y', strtotime($loan['disbursed_date'])); ?>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Due Date:</strong> <?php echo date('M j, Y', strtotime($loan['due_date'])); ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Total Paid:</strong> <?php echo format_currency($loan['total_paid']); ?>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <?php
$disbursed = $loan['amount_disbursed'] ?? 0;
$paid = $loan['total_paid'] ?? 0;
$remaining = max($disbursed - $paid, 0);
?>
                        <strong>Remaining Balance:</strong> 
                       <span class="fw-bold <?php echo $remaining > 0 ? 'text-danger' : 'text-success'; ?>">
    <?php echo format_currency($remaining); ?>
</span>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($loan['mfi_name']): ?>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <strong>MFI Partner:</strong> <?php echo htmlspecialchars($loan['mfi_name']); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <?php if ($loan['status'] == 'Draft' && $loan['payment_verified'] == 'Yes'): ?>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="loan_id" value="<?php echo $loan['loan_id']; ?>">
                    <button type="submit" name="submit_loan" class="btn btn-primary">Submit for Review</button>
                </form>
                <?php elseif ($loan['status'] == 'Draft' && $loan['payment_verified'] != 'Yes'): ?>
                <a href="payment.php?loan_id=<?php echo $loan['loan_id']; ?>" class="btn btn-warning">Complete Payment</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php endforeach; 

include '../../includes/footer.php'; 
?>