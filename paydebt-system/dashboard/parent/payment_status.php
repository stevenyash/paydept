<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in
require_login();

if (!isset($_GET['checkout_id'])) {
    $_SESSION['error'] = "Invalid payment status request";
    header('Location: payment.php');
    exit;
}

$checkout_id = $_GET['checkout_id'];
$parent_id = $_SESSION['user_id'];

try {


    // Get transaction details
    $query = "SELECT t.*, p.phone_number, p.full_name
              FROM Transactions t
              LEFT JOIN Parents p ON t.payer_id = p.parent_id
              WHERE t.checkout_request_id = :checkout_id 
              AND t.txn_type = 'Access Fee'";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':checkout_id', $checkout_id);
    $stmt->execute();
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$transaction) {
        logActivity($pdo, "payment_status", "Transaction not found for checkout_id: $checkout_id", "parent", $parent_id, "Transactions", null, "failed");
        $_SESSION['error'] = "Transaction not found. Please contact support with reference: $checkout_id";
        header('Location: payment.php');
        exit;
    }

    // Check if user owns this transaction
    if ($transaction['payer_id'] != $parent_id) {
        error_log("User $parent_id trying to access transaction belonging to user " . $transaction['payer_id']);
        $_SESSION['error'] = "You don't have permission to view this transaction";
        header('Location: payment.php');
        exit;
    }

    // Check if payment is completed - THIS IS THE CRITICAL FIX
    if ($transaction['status'] === 'Completed') {
        logActivity($pdo, "payment_status", "Payment completed for transaction ID {$transaction['transaction_id']}", "parent", $parent_id, "Transactions", $transaction['transaction_id'], "success");

        // Clear any pending payment session data
        unset($_SESSION['pending_checkout_id']);
        unset($_SESSION['pending_transaction_id']);

        // Store payment verification in session
        $_SESSION['payment_verified'] = true;
        $_SESSION['payment_txn_ref'] = $transaction['reference_no'];
        $_SESSION['payment_loan_id'] = $transaction['loan_id'] ? $transaction['loan_id'] : 'new';
        $_SESSION['payment_amount'] = $transaction['amount'];

        // Redirect to application form
        header("Location: apply.php?txn_ref=" . $transaction['reference_no'] . "&loan_id=" . ($transaction['loan_id'] ? $transaction['loan_id'] : 'new'));
        exit;
    }

    // Check if payment expired
    if ($transaction['expires_at'] && strtotime($transaction['expires_at']) < time()) {
        // Update transaction status to expired
        $query = "UPDATE Transactions SET status = 'Expired' WHERE transaction_id = :transaction_id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':transaction_id', $transaction['transaction_id']);
        $stmt->execute();
        logActivity($pdo, "payment_status", "Payment expired for transaction ID {$transaction['transaction_id']}", "parent", $parent_id, "Transactions", $transaction['transaction_id'], "failed");
        $_SESSION['error'] = "Payment request has expired. Please initiate a new payment.";
        header('Location: payment.php');
        exit;
    }

    if ($transaction['status'] === 'Failed') {
        logActivity($pdo, "payment_status", "Payment failed for transaction ID {$transaction['transaction_id']}: " . ($transaction['message'] ?? 'Unknown error'), "parent", $parent_id, "Transactions", $transaction['transaction_id'], "failed");

        $_SESSION['error'] = "Payment failed: " . (!empty($transaction['message']) ? $transaction['message'] : 'Unknown error');
        header('Location: payment.php');
        exit;
    }
} catch (Exception $e) {
    error_log("Error in payment-status: " . $e->getMessage());
    $_SESSION['error'] = "System error: " . $e->getMessage();
    header('Location: payment.php');
    exit;
}

$page_title = "Payment Status - PayDebt";
include '../../includes/header.php';

$parent_phone = isset($transaction['phone_number']) ? $transaction['phone_number'] : '';
$parent_name = isset($transaction['first_name']) ? $transaction['first_name'] . ' ' . $transaction['last_name'] : '';
?>

<div class="container py-4 mt-5">
    <div class="row justify-content-center mt-3">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-spinner fa-spin me-2"></i>Payment Status</h4>
                </div>
                <div class="card-body text-center">
                    <div class="mb-4">
                        <div class="spinner-border text-primary" style="width: 4rem; height: 4rem;" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>

                    <h5>Waiting for Payment Confirmation</h5>
                    <p class="text-muted">Dear <?php echo htmlspecialchars($parent_name); ?>, please check your phone <strong><?php echo htmlspecialchars($parent_phone); ?></strong> and enter your M-Pesa PIN to complete the payment.</p>

                    <div class="alert alert-info">
                        <h6><i class="fas fa-info-circle me-2"></i>Transaction Details</h6>
                        <p class="mb-1"><strong>Reference:</strong> <?php echo htmlspecialchars($transaction['reference_no']); ?></p>
                        <p class="mb-1"><strong>Amount:</strong> KES <?php echo htmlspecialchars($transaction['amount']); ?></p>
                        <p class="mb-1"><strong>Status:</strong> <span class="badge bg-warning"><?php echo htmlspecialchars($transaction['status']); ?></span></p>
                        <?php if ($transaction['expires_at']): ?>
                            <p class="mb-0"><strong>Expires at:</strong> <?php echo date('H:i:s', strtotime($transaction['expires_at'])); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="alert alert-warning">
                        <small>
                            <i class="fas fa-exclamation-triangle"></i>
                            If you've already paid but still see this message, please wait a few moments for the system to update or contact support.
                        </small>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                        <a href="payment.php" class="btn btn-outline-secondary me-md-2"><i class="fas fa-arrow-left me-1"></i> Back to Payment</a>
                        <button onclick="window.location.reload()" class="btn btn-outline-primary me-md-2"><i class="fas fa-sync-alt me-1"></i> Refresh Status</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Function to check payment status
    function checkPaymentStatus() {
        fetch('check-payment-status.php?checkout_request_id=<?php echo $checkout_id; ?>')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                console.log('Payment status response:', data);

                if (data.success) {
                    if (data.status === 'Completed') {
                        // Payment completed, redirect to application form
                        window.location.href = 'apply.php?txn_ref=' + data.reference_no + '&loan_id=' + (data.loan_id ? data.loan_id : 'new');
                    } else if (data.status === 'Failed' || data.status === 'Expired') {
                        // Payment failed or expired
                        window.location.href = 'payment.php?error=' + encodeURIComponent(data.message || 'Payment failed');
                    } else {
                        // Still pending, check again in 3 seconds
                        setTimeout(checkPaymentStatus, 3000);
                    }
                } else {
                    // Transaction not found or other error
                    if (data.status === 'NotFound') {
                        console.log('Transaction not found in database, retrying...');
                        setTimeout(checkPaymentStatus, 3000);
                    } else {
                        // Other error, show message
                        alert('Error: ' + (data.message || 'Unknown error occurred'));
                    }
                }
            })
            .catch(error => {
                console.error('Error checking payment status:', error);
                // On error, check again in 5 seconds
                setTimeout(checkPaymentStatus, 5000);
            });
    }

    // Start checking payment status immediately
    checkPaymentStatus();

    // Redirect if page is open for too long (3 minutes)
    setTimeout(function() {
        window.location.href = 'payment.php?error=Payment confirmation timeout. Please contact support if you have already paid.';
    }, 3 * 60 * 1000);
</script>

<?php include '../../includes/footer.php'; ?>