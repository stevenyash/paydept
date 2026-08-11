<?php
/**
 * BitsHustleHubs (B2H) Inbound Webhook Receiver
 *
 * Receives outbound events from B2H (action.approved, commission.paid).
 * Verifies HMAC-SHA256 signature and logs events.
 */
require_once __DIR__ . '/../src/B2H/autoload.php';

$logger = new Logger('logs/b2h_webhooks.log');

// Read raw request body
$rawBody = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_B2H_SIGNATURE'] ?? '';
$eventType = $_SERVER['HTTP_X_B2H_EVENT'] ?? '';

if (empty($rawBody)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'empty request body']);
    exit;
}

if (empty($signature)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'missing signature']);
    $logger->error("Webhook received without signature");
    exit;
}

// Verify signature
$config = Config::getB2HConfig();
$webhookSecret = $config['webhook_secret'];

if (!B2HSignature::verify($rawBody, $signature, $webhookSecret)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'invalid signature']);
    $logger->error("Webhook signature verification failed");
    exit;
}

// Parse payload
$payload = json_decode($rawBody, true);
if (!$payload) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'invalid JSON']);
    $logger->error("Webhook payload is not valid JSON");
    exit;
}

// Log event to database
$cfg = Config::getDbConfig();
$conn = new mysqli($cfg['host'], $cfg['username'], $cfg['password'], $cfg['database']);

if ($conn->connect_error) {
    $logger->error("Database connection failed: " . $conn->connect_error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'database error']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO b2h_webhook_events (event_type, platform_id, raw_payload, signature, signature_verified, processed)
    VALUES (?, ?, ?, ?, TRUE, FALSE)");

$platformId = $payload['platform_id'] ?? null;
$signatureVerified = true;
$processed = false;

$stmt->bind_param("ssss", $eventType, $platformId, $rawBody, $signature);

if (!$stmt->execute()) {
    $logger->error("Failed to log webhook event: " . $stmt->error);
}
$stmt->close();
$conn->close();

// Process event based on type
$logger->info("Received B2H webhook event: $eventType");

switch ($eventType) {
    case 'action.approved':
        $actionName = $payload['data']['name'] ?? 'unknown';
        $logger->info("Action approved: $actionName");
        break;

    case 'commission.paid':
        $referralId = $payload['data']['referral_id'] ?? 'unknown';
        $amount = $payload['data']['amount'] ?? 0;
        $currency = $payload['data']['currency'] ?? 'KES';
        $logger->info("Commission paid: $amount $currency for referral $referralId");
        break;

    default:
        $logger->info("Unknown event type: $eventType");
}

// Respond with success
http_response_code(200);
echo json_encode(['success' => true, 'message' => 'webhook received']);
