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
if (!isset($input['phone']) || !isset($input['message'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$phone = $input['phone'];
$message = $input['message'];
$loan_id = $input['loan_id'] ?? null;

// Format phone number (ensure it's in 254 format)
if (substr($phone, 0, 1) === '0') {
    $phone = '254' . substr($phone, 1);
} elseif (substr($phone, 0, 1) === '+') {
    $phone = substr($phone, 1);
}

// Validate message length
if (strlen($message) > 160) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message too long. Maximum 160 characters']);
    exit;
}

try {
    // In a real implementation, you would integrate with an SMS gateway like Africa's Talking
    // This is a mock implementation that simulates sending an SMS
    
    // Save SMS to database for tracking
    $query = "INSERT INTO SMSLogs (phone, message, loan_id, status, sent_at) 
             VALUES (:phone, :message, :loan_id, 'Sent', NOW())";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':phone', $phone);
    $stmt->bindParam(':message', $message);
    $stmt->bindParam(':loan_id', $loan_id);
    $stmt->execute();
    
    // Simulate SMS sending (in real implementation, this would call the SMS API)
    $sms_id = $pdo->lastInsertId();
    
    // For demo purposes, we'll just log the SMS
    file_put_contents('sms_log.log', date('Y-m-d H:i:s') . " - To: $phone - Message: $message\n", FILE_APPEND);
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'SMS sent successfully',
        'data' => [
            'sms_id' => $sms_id,
            'phone' => $phone,
            'message' => $message
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error sending SMS: ' . $e->getMessage()]);
}