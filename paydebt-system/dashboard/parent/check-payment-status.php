<?php
// Start session at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/database.php';

header('Content-Type: application/json');

// Initialize rate limiting session variables
if (!isset($_SESSION['request_count'])) {
    $_SESSION['request_count'] = [];
}
if (!isset($_SESSION['rate_limit_reset'])) {
    $_SESSION['rate_limit_reset'] = time() + 60;
}

// Simple rate limiting based on IP
$ip = $_SERVER['REMOTE_ADDR'];
$request_count = isset($_SESSION['request_count'][$ip]) ? $_SESSION['request_count'][$ip] : 0;

if ($request_count > 50) { // Increased limit for polling
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many requests']);
    exit;
}

$_SESSION['request_count'][$ip] = $request_count + 1;

if (!isset($_GET['checkout_request_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing checkout_request_id']);
    exit;
}

$checkoutRequestId = $_GET['checkout_request_id'];

try {
    
    // Query database for transaction status with more fields
    $query = "SELECT transaction_id, status, message, expires_at, reference_no, loan_id, payer_id 
              FROM Transactions 
              WHERE checkout_request_id = :checkout_request_id";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':checkout_request_id', $checkoutRequestId);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Check if payment has expired
        if ($transaction['status'] === 'Pending' && $transaction['expires_at'] && strtotime($transaction['expires_at']) < time()) {
            // Update status to expired
            $updateQuery = "UPDATE Transactions SET status = 'Expired' WHERE checkout_request_id = :checkout_request_id";
            $updateStmt = $pdo->prepare($updateQuery);
            $updateStmt->bindParam(':checkout_request_id', $checkoutRequestId);
            $updateStmt->execute();
            
        $transaction['status'] = 'Expired';
$transaction['message'] = 'Payment request expired';

// log activity
logActivity($pdo, "check_payment_status", "Payment request expired for checkout_request_id $checkoutRequestId", "system", null, "Transactions", $transaction['transaction_id'], "failed");

        }
        
        echo json_encode([
            'success' => true,
            'status' => $transaction['status'],
            'message' => !empty($transaction['message']) ? $transaction['message'] : '',
            'transaction_id' => $transaction['transaction_id'],
            'reference_no' => $transaction['reference_no'],
            'loan_id' => $transaction['loan_id'],
            'payer_id' => $transaction['payer_id']
        ]);
    } else {
        // Log the missing transaction for debugging
        error_log("Transaction not found for checkout_request_id: " . $checkoutRequestId);
        logActivity($pdo, "check_payment_status", "Transaction not found for checkout_request_id $checkoutRequestId", "system", null, "Transactions", null, "failed");

        
        echo json_encode([
            'success' => false,
            'status' => 'NotFound',
            'message' => 'Transaction not found in database'
        ]);
    }
} catch (Exception $e) {
    error_log("Error in check-payment-status: " . $e->getMessage());
    logActivity($pdo, "check_payment_status", "Exception occurred: " . $e->getMessage(), "system", null, "Transactions", null, "failed");

    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error checking payment status: ' . $e->getMessage()]);
}

// Reset rate limiting after 1 minute
if (time() > $_SESSION['rate_limit_reset']) {
    $_SESSION['request_count'] = [];
    $_SESSION['rate_limit_reset'] = time() + 60;
}