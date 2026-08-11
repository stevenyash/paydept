<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is a parent
require_login();
require_role('parent');

$parent_id = $_SESSION['user_id'];


// Get parent details
$query = "SELECT * FROM Parents WHERE parent_id = :parent_id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':parent_id', $parent_id);
$stmt->execute();
$parent = $stmt->fetch(PDO::FETCH_ASSOC);

$query = "SELECT setting_value FROM SystemSettings WHERE setting_key = 'access_fee' LIMIT 1";
$stmt = $pdo->query($query);
$access_fee_row = $stmt->fetch(PDO::FETCH_ASSOC);
$access_fee = $access_fee_row ? (float)$access_fee_row['setting_value'] : null;

if ($access_fee === null) {
    die("Access fee is not set in the system. Please contact the administrator.");
}

// Get any pending access fee payments that haven't expired
$query = "SELECT * FROM Transactions 
          WHERE payer_id = :parent_id 
          AND txn_type = 'Access Fee' 
          AND status = 'Pending' 
          AND (expires_at IS NULL OR expires_at > NOW()) 
          ORDER BY txn_date DESC 
          LIMIT 1";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':parent_id', $parent_id);
$stmt->execute();
$pending_payment = $stmt->fetch(PDO::FETCH_ASSOC);

// Get loan ID if coming from loan application
$loan_id = isset($_GET['loan_id']) ? $_GET['loan_id'] : null;

// Handle payment initiation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid form submission. Please try again.";
        header('Location: payment.php');
        exit;
    }

    // Rate limiting check
    $last_payment_attempt = isset($_SESSION['last_payment_attempt']) ? $_SESSION['last_payment_attempt'] : 0;
    if (time() - $last_payment_attempt < 3) { // 30 seconds between attempts
        $_SESSION['error'] = "Please wait a moment before trying again.";
        header('Location: payment.php');
        exit;
    }

    $_SESSION['last_payment_attempt'] = time();

    $phone = $_POST['phone'];
   $amount = $access_fee;

    // Format phone number
    if (substr($phone, 0, 1) === '0') {
        $phone = '254' . substr($phone, 1);
    } elseif (substr($phone, 0, 1) === '+') {
        $phone = substr($phone, 1);
    }

    // Validate phone number
    if (!preg_match('/^254[0-9]{9}$/', $phone)) {
        $_SESSION['error'] = "Invalid phone number format. Please use 07XX or +254 format.";
        header('Location: payment.php');
        exit;
    }

    try {
        // Include the JadaMpesa class
        require_once '../../api/mpesa/JadaMpesa.php';

        // Create JadaMpesa instance
        $jadaMpesa = new JadaMpesa();

        // Prepare the request data for JadaMpesa
        $_REQUEST['phone_number'] = $phone;
        $_REQUEST['claim_amount'] = $amount;

        // Initiate STK push
        $mpesaResponse = $jadaMpesa->initiateStk();
        $responseData = json_decode($mpesaResponse, true);

        // Check if STK push was successful
        if (isset($responseData['ResponseCode']) && $responseData['ResponseCode'] == '0') {
            // STK push successful
            $checkoutRequestID = $responseData['CheckoutRequestID'];
            $merchantRequestID = $responseData['MerchantRequestID'];

            // Generate transaction reference
            $transaction_reference = 'MPESA_' . time() . '_' . $parent_id;

            // Calculate expiration time (30 minutes from now)
            $expires_at = date('Y-m-d H:i:s', strtotime('+30 minutes'));
            logActivity(
                $pdo,
                "initiate_payment",
                "Access fee payment initiated. Transaction ID $transaction_id, CheckoutRequestID $checkoutRequestID",
                "parent",
                $parent_id,
                "Transactions",
                $transaction_id,
                "success"
            );


            // Save transaction to database
            $query = "INSERT INTO Transactions (loan_id, payer_type, payer_id, amount, txn_type, payment_method, status, reference_no, checkout_request_id, merchant_request_id, txn_date, expires_at)
                     VALUES (:loan_id, 'Parent', :payer_id, :amount, 'Access Fee', 'M-Pesa', 'Pending', :reference_no, :checkout_request_id, :merchant_request_id, NOW(), :expires_at)";
            $stmt = $pdo->prepare($query);

            $stmt->bindParam(':loan_id', $loan_id);
            $stmt->bindParam(':payer_id', $parent_id);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':reference_no', $transaction_reference);
            $stmt->bindParam(':checkout_request_id', $checkoutRequestID);
            $stmt->bindParam(':merchant_request_id', $merchantRequestID);
            $stmt->bindParam(':expires_at', $expires_at);
            $stmt->execute();

            $transaction_id = $pdo->lastInsertId();

            $_SESSION['success'] = "Payment request sent to your phone. Please enter your M-Pesa PIN to complete the payment.";
            $_SESSION['pending_checkout_id'] = $checkoutRequestID;
            $_SESSION['pending_transaction_id'] = $transaction_id;

            // Redirect to payment status page
            header("Location: payment_status.php?checkout_id=" . $checkoutRequestID);
            exit;
        } else {
            // STK push failed
            $errorMessage = isset($responseData['errorMessage']) ? $responseData['errorMessage'] : (isset($responseData['ResponseDescription']) ? $responseData['ResponseDescription'] : 'Unknown error occurred');
            logActivity(
                $pdo,
                "initiate_payment",
                "Failed to initiate payment for Parent ID $parent_id. Error: $errorMessage",
                "parent",
                $parent_id,
                "Transactions",
                null,
                "failed"
            );

            $_SESSION['error'] = "Failed to initiate payment: " . $errorMessage;
            header('Location: payment.php');
            exit;
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error initiating payment: " . $e->getMessage();
        logActivity(
            $pdo,
            "initiate_payment",
            "Exception while initiating payment for Parent ID $parent_id: " . $e->getMessage(),
            "parent",
            $parent_id,
            "Transactions",
            null,
            "failed"
        );

        header('Location: payment.php');
        exit;
    }
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = "Pay Access Fee - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    <div class="row justify-content-center mt-3">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Pay Access Fee</h4>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger">
                            <?php echo $_SESSION['error'];
                            unset($_SESSION['error']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($pending_payment): ?>
                        <div class="alert alert-info">
                            <h5><i class="fas fa-info-circle me-2"></i>Pending Payment</h5>
                            <p>You have a pending payment request. Please check your phone and enter your M-Pesa PIN.</p>
                            <p class="mb-0">Reference: <?php echo $pending_payment['reference_no']; ?></p>
                            <p>Expires at: <?php echo date('H:i:s', strtotime($pending_payment['expires_at'])); ?></p>
                            <a href="payment-status.php?checkout_id=<?php echo $pending_payment['checkout_request_id']; ?>" class="btn btn-sm btn-primary">Check Payment Status</a>
                        </div>
                    <?php endif; ?>

                    <div class="alert alert-warning">
                        <h5><i class="fas fa-exclamation-circle me-2"></i>Important</h5>
                        <p class="mb-0">A non-refundable access fee of KES <?php echo $access_fee; ?> is required to acces the loan application form.</p>

                    </div>

                    <form method="POST" id="paymentForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                        <?php if ($loan_id): ?>
                            <input type="hidden" name="loan_id" value="<?php echo $loan_id; ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="phone" class="form-label">M-Pesa Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone"
                                value="<?php echo isset($parent['phone_number']) ? $parent['phone_number'] : ''; ?>"
                                placeholder="07XX or +254..." required>
                            <div class="form-text">Enter the phone number registered with M-Pesa</div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="terms_agree" name="terms_agree" required>
                                <label class="form-check-label" for="terms_agree">
                                    I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">terms and conditions</a>
                                </label>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
<button type="submit" class="btn btn-primary btn-lg">Pay KES <?php echo $access_fee; ?> via M-Pesa</button>

                            <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Terms Modal -->
<div class="modal fade" id="termsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Terms and Conditions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>Access Fee</h6>
                <p>1. A non-refundable access fee of KES <?php echo $access_fee; ?> is required to apply for a loan</p>
                <p>2. This fee covers the cost of processing your application</p>
                <p>3. The fee is valid for 30 minutes after payment initiation</p>
                <p>4. If payment expires, you will need to initiate a new payment</p>

                <h6>Privacy Policy</h6>
                <p>Your phone number will be used solely for processing the M-Pesa payment and will not be shared with third parties.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Format phone number as user types
    document.getElementById('phone').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');

        if (value.startsWith('254')) {
            e.target.value = value;
        } else if (value.startsWith('0')) {
            e.target.value = value;
        } else if (value.length > 0) {
            e.target.value = '0' + value;
        }
    });

    // Form validation
    document.getElementById('paymentForm').addEventListener('submit', function(e) {
        let phone = document.getElementById('phone').value;
        let terms = document.getElementById('terms_agree').checked;

        if (!terms) {
            e.preventDefault();
            alert('Please agree to the terms and conditions');
            return false;
        }

        // Basic phone validation
        if (!phone.match(/^(0|254|\+254)/)) {
            e.preventDefault();
            alert('Please enter a valid Kenyan phone number starting with 0, 254, or +254');
            return false;
        }
    });
</script>

<?php include '../../includes/footer.php'; ?>