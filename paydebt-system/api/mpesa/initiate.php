<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';

// Set header
header('Content-Type: application/json');

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get input data
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
if (!isset($input['phone']) || !isset($input['amount']) || !isset($input['loan_id']) || !isset($input['type'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$phone = $input['phone'];
$amount = $input['amount'];
$loan_id = $input['loan_id'];
$type = $input['type']; // 'access_fee' or 'repayment'

// Format phone number (ensure it's in 254 format)
if (substr($phone, 0, 1) === '0') {
    $phone = '254' . substr($phone, 1);
} elseif (substr($phone, 0, 1) === '+') {
    $phone = substr($phone, 1);
}

// Validate amount
if ($amount <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid amount']);
    exit;
}

// In a real implementation, you would:
// 1. Generate a unique transaction reference
// 2. Initiate M-Pesa STK push request
// 3. Save the transaction in pending status
// 4. Return the request to the client

// For demo purposes, we'll simulate a successful initiation
$transaction_reference = 'MPESA_' . time() . '_' . $loan_id;

try {
    // Save transaction to database
    $query = "INSERT INTO Transactions (loan_id, payer_type, payer_id, amount, txn_type, payment_method, status, reference_no, txn_date)
             VALUES (:loan_id, 'Parent', :payer_id, :amount, :txn_type, 'M-Pesa', 'Pending', :reference_no, NOW())";
    $stmt = $pdo->prepare($query);
    
    // Determine transaction type
    $txn_type = ($type === 'access_fee') ? 'Access Fee' : 'Repayment';
    
    // For demo, we'll use a placeholder payer_id (in real system, get from session)
    $payer_id = 1;
    
    $stmt->bindParam(':loan_id', $loan_id);
    $stmt->bindParam(':payer_id', $payer_id);
    $stmt->bindParam(':amount', $amount);
    $stmt->bindParam(':txn_type', $txn_type);
    $stmt->bindParam(':reference_no', $transaction_reference);
    $stmt->execute();
    
    // Simulate M-Pesa request (in real implementation, this would call Safaricom API)
    $mpesa_response = [
        'success' => true,
        'message' => 'Payment request initiated successfully',
        'data' => [
            'checkout_request_id' => 'ws_CO_' . date('YmdHis') . '_' . $loan_id,
            'customer_message' => 'Please enter your M-Pesa PIN to complete the payment',
            'transaction_reference' => $transaction_reference
        ]
    ];
    
    echo json_encode($mpesa_response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error initiating payment: ' . $e->getMessage()]);
}