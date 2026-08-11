<?php
require_once '../../config/database.php';

header('Content-Type: application/json');

// Simple rate limiting based on IP
$ip = $_SERVER['REMOTE_ADDR'];
$request_count = isset($_SESSION['request_count'][$ip]) ? $_SESSION['request_count'][$ip] : 0;

if ($request_count > 10) {
    // Too many requests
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
    // Query database for transaction status
    $query = "SELECT status, message, expires_at FROM Transactions WHERE checkout_request_id = :checkout_request_id";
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
        }
        
        echo json_encode([
            'success' => true,
            'status' => $transaction['status'],
            'message' => $transaction['message'] || ''
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'status' => 'NotFound',
            'message' => 'Transaction not found'
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error checking payment status: ' . $e->getMessage()]);
}

// Reset rate limiting after 1 minute
if (!isset($_SESSION['rate_limit_reset']) || time() > $_SESSION['rate_limit_reset']) {
    unset($_SESSION['request_count']);
    $_SESSION['rate_limit_reset'] = time() + 60;
}