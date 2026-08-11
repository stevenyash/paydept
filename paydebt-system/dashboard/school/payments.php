<?php
error_reporting(E_ALL);       
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1); 

session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is a school
require_login();
require_role('school');

$school_id = $_SESSION['user_id'];

// Get filter parameters
$status = $_GET['status'] ?? '';
$page = max(1, $_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query with filters
$where_conditions = ["l.school_id = :school_id"];
$params = [':school_id' => $school_id];

if (!empty($status)) {
    $where_conditions[] = "l.status = :status";
    $params[':status'] = $status;
}

$where_clause = implode(' AND ', $where_conditions);

// Get loans for this school
$query = "SELECT l.*, p.full_name as parent_name, p.phone_number, st.student_name, st.class, st.admission_number
          FROM Loans l 
          JOIN Parents p ON l.parent_id = p.parent_id 
          JOIN Students st ON l.student_id = st.student_id 
          WHERE $where_clause 
          ORDER BY l.created_at DESC 
          LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM Loans l WHERE $where_clause";
$count_stmt = $pdo->prepare($count_query);
foreach ($params as $key => $value) {
    $count_stmt->bindValue($key, $value);
}
$count_stmt->execute();
$total_loans = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_loans / $limit);

// Handle payment confirmation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_payment'])) {
    $loan_id = $_POST['loan_id'];

    try {
        $pdo->beginTransaction();

        // Verify the loan belongs to this school
        $verify_query = "SELECT * FROM Loans WHERE loan_id = :loan_id AND school_id = :school_id";
        $verify_stmt = $pdo->prepare($verify_query);
        $verify_stmt->bindParam(':loan_id', $loan_id);
        $verify_stmt->bindParam(':school_id', $school_id);
        $verify_stmt->execute();
        $loan = $verify_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$loan) {
            throw new Exception("Invalid loan or unauthorized access.");
        }

        // Update loan status if disbursed but not yet confirmed
        if ($loan['status'] === 'Disbursed') {
            $update_query = "UPDATE Loans SET status = 'Repayment Active' WHERE loan_id = :loan_id";
            $update_stmt = $pdo->prepare($update_query);
            $update_stmt->bindParam(':loan_id', $loan_id);
            $update_stmt->execute();
            
        }

        // Record payment confirmation transaction
        $reference_no = 'CONF_' . $loan_id . '_' . date('YmdHis');
        $confirm_query = "INSERT INTO Transactions 
                          (loan_id, payer_type, payer_id, amount, txn_type, payment_method, status, reference_no, txn_date)
                          VALUES (:loan_id, 'School', :school_id, :amount, 'Confirmation', 'System', 'Success', :reference_no, NOW())";
        $confirm_stmt = $pdo->prepare($confirm_query);
        $confirm_stmt->bindParam(':loan_id', $loan_id);
        $confirm_stmt->bindParam(':school_id', $school_id);
        $confirm_stmt->bindParam(':amount', $loan['amount_approved']);
        $confirm_stmt->bindParam(':reference_no', $reference_no);
        $confirm_stmt->execute();
        
        
        $confirmm_query = "UPDATE Loans SET school_confirmation = 'Confirmed' WHERE loan_id = :loan_id";
$confirmm_stmt = $pdo->prepare($confirmm_query);
$confirmm_stmt->bindParam(':loan_id', $loan_id);
$confirmm_stmt->execute();

$confirmmm_query = "UPDATE Loans SET payment_verified = 'Yes' WHERE loan_id = :loan_id";
$confirmmm_stmt = $pdo->prepare($confirmmm_query);
$confirmmm_stmt->bindParam(':loan_id', $loan_id);
$confirmmm_stmt->execute();

        

        // Log activity
        logActivity(
            $pdo,
            "payment_confirmation",
            "School confirmed receipt of loan #$loan_id (KES " . $loan['amount_approved'] . ")",
            "school",
            $school_id,
            "Loans",
            $loan_id,
            "success"
        );

        // Notify parent
        $parent_query = "SELECT p.phone_number 
                         FROM Loans l 
                         JOIN Parents p ON l.parent_id = p.parent_id 
                         WHERE l.loan_id = :loan_id";
        $parent_stmt = $pdo->prepare($parent_query);
        $parent_stmt->bindParam(':loan_id', $loan_id);
        $parent_stmt->execute();
        $parent = $parent_stmt->fetch(PDO::FETCH_ASSOC);

        if ($parent && !empty($parent['phone_number'])) {
            send_sms(
                $parent['phone_number'],
                "Your loan disbursement of KES " . $loan['amount_approved'] . " has been confirmed received by the school. Repayment will begin next month."
            );
        }

        $pdo->commit();
        $_SESSION['success'] = "Payment for loan #$loan_id has been confirmed.";

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Confirmation failed: " . $e->getMessage();

        // Log failed attempt
        logActivity(
            $pdo,
            "payment_confirmation",
            "Failed confirmation for loan #$loan_id: " . $e->getMessage(),
            "school",
            $school_id,
            "Loans",
            $loan_id,
            "failed"
        );
    }

    header("Location: payments.php");
    exit();
}

$page_title = "Payment Management - PayDebt";
include '../../includes/header.php';

?>
<div class="container py-4 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <h2>Payment Management</h2>
        <a href="reports.php" class="btn btn-outline-dark">Generate Reports</a>
    </div>
    
    <?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Filter Payments</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="Disbursed" <?php echo $status == 'Disbursed' ? 'selected' : ''; ?>>Disbursed (Unconfirmed)</option>
                        <option value="Repayment Active" <?php echo $status == 'Repayment Active' ? 'selected' : ''; ?>>Repayment Active</option>
                        <option value="Cleared" <?php echo $status == 'Cleared' ? 'selected' : ''; ?>>Cleared</option>
                    </select>
                </div>
                <div class="col-md-4 align-self-end">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="payments.php" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Loan Payments</h5>
            <span class="text-muted"><?php echo $total_loans; ?> loans found</span>
        </div>
        <div class="card-body">
            <?php if (count($loans) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Loan ID</th>
                            <th>Reference NO.</th>
                            <th>Parent</th>
                            <th>Student</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Disbursed Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $count=1; foreach ($loans as $loan): ?>
                        <tr><td><?php echo $count++;?></td>
                            <td><?php echo htmlspecialchars($loan['loan_reference']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($loan['parent_name']); ?>
                                <br><small class="text-muted"><?php echo format_phone($loan['phone_number']); ?></small>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($loan['student_name']); ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($loan['class']); ?> - <?php echo htmlspecialchars($loan['admission_number']); ?></small>
                            </td>
                            <td><?php echo format_currency($loan['amount_approved']); ?></td>
                            <td><?php echo get_loan_status_badge($loan['status']); ?></td>
                            <td>
                                <?php if ($loan['disbursed_date']): ?>
                                <?php echo date('M j, Y', strtotime($loan['disbursed_date'])); ?>
                                <?php else: ?>
                                <span class="text-muted">Not disbursed</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($loan['status'] == 'Disbursed'): ?>
                                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#confirmModal<?php echo $loan['loan_id']; ?>">
                                    Confirm
                                </button>
                                <?php else: ?>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#detailsModal<?php echo $loan['loan_id']; ?>">
                                    View
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Loan pagination">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            
            <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-file-invoice-dollar fa-4x text-muted mb-3"></i>
                <h5>No loans found</h5>
                <p class="text-muted">There are no loans matching your filters.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Confirmation Modals -->
<?php foreach ($loans as $loan): ?>
<?php if ($loan['status'] == 'Disbursed'): ?>
<!-- Confirm Payment Modal -->
<div class="modal fade" id="confirmModal<?php echo $loan['loan_id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Payment Received</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Confirm that you have received <strong><?php echo format_currency($loan['amount_approved']); ?></strong> for loan with Reference No: <?php echo $loan['loan_reference']; ?>?</p>
                    
                    <div class="mb-3">
                        <label class="form-label">Parent:</label>
                        <p><?php echo htmlspecialchars($loan['parent_name']); ?></p>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Student:</label>
                        <p><?php echo htmlspecialchars($loan['student_name']); ?> (<?php echo htmlspecialchars($loan['class']); ?>)</p>
                    </div>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="confirmReceived<?php echo $loan['loan_id']; ?>" required>
                        <label class="form-check-label" for="confirmReceived<?php echo $loan['loan_id']; ?>">I confirm the funds have been received</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="loan_id" value="<?php echo $loan['loan_id']; ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="confirm_payment" class="btn btn-success">Confirm Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php else: ?>
<!-- Loan Details Modal -->
<div class="modal fade" id="detailsModal<?php echo $loan['loan_id']; ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Loan Details - <?php echo htmlspecialchars($loan['loan_reference'])?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Loan Information</h6>
                        <p><strong>Reference No: </strong><?php echo htmlspecialchars($loan['loan_reference'])?></p>
                    </div>
                    <div class="col-md-6">
                        <h6>Parent Information</h6>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($loan['parent_name']); ?></p>
                        <p><strong>Phone:</strong> <?php echo format_phone($loan['phone_number']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6>Student Information</h6>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($loan['student_name']); ?></p>
                        <p><strong>Class:</strong> <?php echo htmlspecialchars($loan['class']); ?></p>
                        <p><strong>Admission No:</strong> <?php echo htmlspecialchars($loan['admission_number']); ?></p>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-md-6">
                        <h6>Loan Details</h6>
                        <p><strong>Amount:</strong> <?php echo format_currency($loan['amount_approved']); ?></p>
                        <p><strong>Status:</strong> <?php echo get_loan_status_badge($loan['status']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6>Dates</h6>
                        <p><strong>Application Date:</strong> <?php echo date('M j, Y', strtotime($loan['created_at'])); ?></p>
                        <?php if ($loan['disbursed_date']): ?>
                        <p><strong>Disbursed Date:</strong> <?php echo date('M j, Y', strtotime($loan['disbursed_date'])); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($loan['status'] == 'Repayment Active' || $loan['status'] == 'Cleared'): ?>
                <div class="mt-3">
                    <h6>Repayment Schedule</h6>
                    <?php
                    $repay_query = "SELECT * FROM Repayments WHERE loan_id = :loan_id ORDER BY installment_no";
                    $repay_stmt = $pdo->prepare($repay_query);
                    $repay_stmt->bindParam(':loan_id', $loan['loan_id']);
                    $repay_stmt->execute();
                    $repayments = $repay_stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Installment</th>
                                    <th>Due Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Paid Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($repayments as $repayment): ?>
                                <tr>
                                    <td>#<?php echo $repayment['installment_no']; ?></td>
                                    <td><?php echo date('M j, Y', strtotime($repayment['due_date'])); ?></td>
                                    <td><?php echo format_currency($repayment['amount_due']); ?></td>
                                    <td>
                                        <?php if ($repayment['status'] == 'Paid'): ?>
                                        <span class="badge bg-success">Paid</span>
                                        <?php elseif ($repayment['status'] == 'Overdue'): ?>
                                        <span class="badge bg-danger">Overdue</span>
                                        <?php else: ?>
                                        <span class="badge bg-warning">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($repayment['paid_date']): ?>
                                        <?php echo date('M j, Y', strtotime($repayment['paid_date'])); ?>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php endforeach; ?>

<?php include '../../includes/footer.php'; ?>