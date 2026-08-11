<?php
// Error reporting at the very top
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

// Check if files exist before including
$required_files = [
    '../../config/database.php',
    '../../includes/auth.php',
    '../../includes/functions.php'
];

foreach ($required_files as $file) {
    if (!file_exists($file)) {
        die("Required file missing: $file");
    }
}

require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is a parent
try {
    require_login();
    require_role('parent');
} catch (Exception $e) {
    die("Authentication error: " . $e->getMessage());
}

$parent_id = $_SESSION['user_id'] ?? null;

if (!$parent_id) {
    die("Parent ID not found in session");
}

// Handle repayment request FIRST (before any HTML output)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['loan_id'])) {
    $loan_id = $_POST['loan_id'];
    $installment_no = $_POST['installment_no'];
    $amount = $_POST['amount'];

    try {
        $pdo->beginTransaction();

        // Update repayment record
        $updateQuery = "UPDATE Repayments 
                        SET amount_paid = :amount, paid_date = NOW(), status = 'Paid'
                        WHERE loan_id = :loan_id AND installment_no = :installment_no";
        $stmt = $pdo->prepare($updateQuery);
        $stmt->bindParam(':amount', $amount);
        $stmt->bindParam(':loan_id', $loan_id);
        $stmt->bindParam(':installment_no', $installment_no);
        $stmt->execute();

        // Check if all installments are paid
        $checkQuery = "SELECT COUNT(*) as pending FROM Repayments 
                       WHERE loan_id = :loan_id AND status != 'Paid'";
        $stmt = $pdo->prepare($checkQuery);
        $stmt->bindParam(':loan_id', $loan_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result['pending'] == 0) {
            // Update loan status to Cleared
            $clearLoanQuery = "UPDATE Loans SET status = 'Cleared' WHERE loan_id = :loan_id";
            $stmt = $pdo->prepare($clearLoanQuery);
            $stmt->bindParam(':loan_id', $loan_id);
            $stmt->execute();
        }

        // Record transaction
        $transactionReference = 'MPESA_' . uniqid();
        $insertTxnQuery = "INSERT INTO Transactions 
                           (loan_id, payer_type, payer_id, amount, txn_type, payment_method, status, reference_no, txn_date)
                           VALUES (:loan_id, 'Parent', :parent_id, :amount, 'Repayment', 'M-Pesa', 'Success', :reference_no, NOW())";
        $stmt = $pdo->prepare($insertTxnQuery);
        $stmt->bindParam(':loan_id', $loan_id);
        $stmt->bindParam(':parent_id', $parent_id);
        $stmt->bindParam(':amount', $amount);
        $stmt->bindParam(':reference_no', $transactionReference);
        $stmt->execute();

        $pdo->commit();

        // Log successful repayment
        logActivity(
            $pdo,
            "repayment",
            "Payment of KES $amount for loan reference completed successfully.",
            "parent",
            $parent_id,
            "Repayments",
            $loan_id,
            "success"
        );

        $_SESSION['success'] = "Payment of " . format_currency($amount) . " was successful!";
        header("Location: repay.php");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();

        // Log failed repayment
        logActivity(
            $pdo,
            "repayment",
            "Failed payment attempt of KES $amount for loan reference: " . $e->getMessage(),
            "parent",
            $parent_id,
            "Repayments",
            $loan_id,
            "failed"
        );

        $_SESSION['error'] = "Payment failed: " . $e->getMessage();
        header("Location: repay.php");
        exit();
    }
}

// Get active loans for this parent (only if not processing POST)
// UPDATED QUERY: Added loan_reference field
$query = "SELECT l.*, l.loan_reference, s.school_name, st.student_name 
          FROM Loans l 
          JOIN Schools s ON l.school_id = s.school_id 
          JOIN Students st ON l.student_id = st.student_id 
          WHERE l.parent_id = :parent_id 
          AND l.status IN ('Disbursed', 'Repayment Active')
          ORDER BY l.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':parent_id', $parent_id);
$stmt->execute();
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get repayments for each loan
foreach ($loans as $key => $loan) {
    $query = "SELECT * FROM Repayments WHERE loan_id = :loan_id ORDER BY installment_no";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':loan_id', $loan['loan_id']);
    $stmt->execute();
    $loans[$key]['repayments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page_title = "Make Repayment - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    <div class="row mt-3">
        <div class="col-md-8 mx-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Your Loans</h2>
                <a href="index.php" class="btn btn-outline-secondary">Back to Dashboard</a>
            </div>
            
            <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Make Loan Repayment</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($loans)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-receipt fa-4x text-muted mb-3"></i>
                        <h5>No Active Loans</h5>
                        <p>You don't have any active loans requiring repayment at this time.</p>
                        <a href="index.php" class="btn btn-primary">Back to Dashboard</a>
                    </div>
                    <?php else: ?>
                    <div class="accordion" id="loansAccordion">
                        <?php foreach ($loans as $index => $loan): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="heading<?php echo $loan['loan_id']; ?>">
                                <button class="accordion-button <?php echo $index === 0 ? '' : 'collapsed'; ?>" 
                                        type="button" data-bs-toggle="collapse" 
                                        data-bs-target="#collapse<?php echo $loan['loan_id']; ?>" 
                                        aria-expanded="<?php echo $index === 0 ? 'true' : 'false'; ?>" 
                                        aria-controls="collapse<?php echo $loan['loan_id']; ?>">
                                    <!-- UPDATED: Display loan_reference instead of loan_id -->
                                    Loan Ref: <?php echo !empty($loan['loan_reference']) ? htmlspecialchars($loan['loan_reference']) : 'REF-' . $loan['loan_id']; ?> - 
                                    <?php echo htmlspecialchars($loan['student_name']); ?> - 
                                    <?php echo format_currency($loan['amount_approved'] ?? $loan['amount_requested']); ?>
                                </button>
                            </h2>
                            <div id="collapse<?php echo $loan['loan_id']; ?>" 
                                 class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>" 
                                 aria-labelledby="heading<?php echo $loan['loan_id']; ?>" 
                                 data-bs-parent="#loansAccordion">
                                <div class="accordion-body">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <p><strong>Loan Reference:</strong> <?php echo !empty($loan['loan_reference']) ? htmlspecialchars($loan['loan_reference']) : 'REF-' . $loan['loan_id']; ?></p>
                                            <p><strong>Student:</strong> <?php echo htmlspecialchars($loan['student_name']); ?></p>
                                            <p><strong>School:</strong> <?php echo htmlspecialchars($loan['school_name']); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Loan Amount:</strong> <?php echo format_currency($loan['amount_approved'] ?? $loan['amount_requested']); ?></p>
                                            <p><strong>Status:</strong> <?php echo get_loan_status_badge($loan['status']); ?></p>
                                            <p><strong>Loan ID:</strong> #<?php echo $loan['loan_id']; ?></p>
                                        </div>
                                    </div>
                                    
                                    <h6>Repayment Schedule</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Installment</th>
                                                    <th>Due Date</th>
                                                    <th>Amount Due</th>
                                                    <th>Status</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php 
                                                $installment_amount = ($loan['amount_approved'] ?? $loan['amount_requested']) / 4;
                                                foreach ($loan['repayments'] as $repayment): 
                                                ?>
                                                <tr class="<?php echo $repayment['status'] == 'Overdue' ? 'table-danger' : ''; ?>">
                                                    <td>#<?php echo $repayment['installment_no']; ?></td>
                                                    <td><?php echo date('M j, Y', strtotime($repayment['due_date'])); ?></td>
                                                    <td><?php echo format_currency($installment_amount); ?></td>
                                                    <td>
                                                        <?php if ($repayment['status'] == 'Paid'): ?>
                                                        <span class="badge bg-success">Paid on <?php echo date('M j', strtotime($repayment['paid_date'])); ?></span>
                                                        <?php else: ?>
                                                        <span class="badge bg-<?php echo $repayment['status'] == 'Overdue' ? 'danger' : 'warning'; ?>">
                                                            <?php echo $repayment['status']; ?>
                                                        </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($repayment['status'] != 'Paid'): ?>
                                                        <button type="button" class="btn btn-sm btn-primary" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#repayModal" 
                                                                data-loan-id="<?php echo $loan['loan_id']; ?>"
                                                                data-loan-ref="<?php echo !empty($loan['loan_reference']) ? htmlspecialchars($loan['loan_reference']) : 'REF-' . $loan['loan_id']; ?>"
                                                                data-installment="<?php echo $repayment['installment_no']; ?>"
                                                                data-amount="<?php echo $installment_amount; ?>">
                                                            Pay Now
                                                        </button>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Repayment Modal -->
<div class="modal fade" id="repayModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="repayForm">
                <div class="modal-body">
                    <!-- UPDATED: Show loan reference in modal -->
                    <div class="alert alert-info">
                        <strong>Loan Reference:</strong> <span id="loanReference"></span>
                    </div>
                    <p>You are about to make a payment for installment <span id="installmentNumber"></span>.</p>
                    <div class="mb-3">
                        <label class="form-label">Amount to Pay</label>
                        <div class="input-group">
                            <span class="input-group-text">KES</span>
                            <input type="text" class="form-control" id="paymentAmount" readonly>
                        </div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="confirmPayment" required>
                        <label class="form-check-label" for="confirmPayment">I confirm that I want to make this payment</label>
                    </div>
                    
                    <input type="hidden" name="loan_id" id="modalLoanId">
                    <input type="hidden" name="installment_no" id="modalInstallmentNo">
                    <input type="hidden" name="amount" id="modalAmount">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Confirm Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var repayModal = document.getElementById('repayModal');
    repayModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var loanId = button.getAttribute('data-loan-id');
        var loanRef = button.getAttribute('data-loan-ref');
        var installment = button.getAttribute('data-installment');
        var amount = button.getAttribute('data-amount');
        
        document.getElementById('loanReference').textContent = loanRef;
        document.getElementById('installmentNumber').textContent = '#' + installment;
        document.getElementById('paymentAmount').value = amount;
        document.getElementById('modalLoanId').value = loanId;
        document.getElementById('modalInstallmentNo').value = installment;
        document.getElementById('modalAmount').value = amount;
    });
});
</script>

<?php include '../../includes/footer.php'; ?>