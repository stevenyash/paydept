<?php
/**
 * BitsHustleHubs (B2H) Integration Setup Script
 *
 * Registers PayDebt actions with B2H, configures referral rates,
 * and sets the inbound webhook URL.
 *
 * Run from command line or browser after deploying the integration.
 *   php scripts/b2h_setup.php
 */
require_once __DIR__ . '/../src/B2H/autoload.php';

$client = new B2HClient();
$logger = new Logger('logs/b2h_setup.log');

$actions = [
    [
        'name' => 'DEBT_PAYMENT',
        'display_name' => 'Debt Payment',
        'description' => 'User pays a debt through PayDebt Technologies platform.',
        'sortOrder' => 1,
    ],
    [
        'name' => 'CLAIM_SUBMISSION',
        'display_name' => 'Claim Submission',
        'description' => 'User submits a new debt claim on the PayDebt platform.',
        'sortOrder' => 2,
    ],
    [
        'name' => 'SUBSCRIPTION_SIGNUP',
        'display_name' => 'Subscription Signup',
        'description' => 'User signs up for a PayDebt subscription plan.',
        'sortOrder' => 3,
    ],
];

$rates = [
    [
        'action' => 'DEBT_PAYMENT',
        'rate' => 10.0,
        'is_percentage' => true,
        'tier' => 'DEFAULT',
    ],
    [
        'action' => 'CLAIM_SUBMISSION',
        'rate' => 50.0,
        'is_percentage' => false,
        'tier' => 'DEFAULT',
    ],
    [
        'action' => 'SUBSCRIPTION_SIGNUP',
        'rate' => 100.0,
        'is_percentage' => false,
        'tier' => 'DEFAULT',
    ],
];

echo "=== BitsHustleHubs Integration Setup ===\n\n";

// 1. Register actions
echo "Registering actions...\n";
foreach ($actions as $action) {
    try {
        $response = $client->registerAction(
            $action['name'],
            $action['display_name'],
            $action['description'],
            $action['sortOrder']
        );
        $httpCode = $response['http_code'] ?? 'N/A';
        unset($response['http_code']);

        if (($response['success'] ?? false) === true) {
            echo "  [OK] {$action['name']}: {$response['message']}\n";
            $logger->info("Registered action {$action['name']}: " . json_encode($response));
        } else {
            $message = $response['message'] ?? 'unknown error';
            echo "  [INFO] {$action['name']}: $message (HTTP $httpCode)\n";
            $logger->info("Action {$action['name']} result: $message (HTTP $httpCode) " . json_encode($response));
        }
    } catch (Exception $e) {
        echo "  [ERROR] {$action['name']}: " . $e->getMessage() . "\n";
        $logger->error("Failed to register action {$action['name']}: " . $e->getMessage());
    }
}

// 2. Set referral rates
echo "\nConfiguring referral rates...\n";
foreach ($rates as $rate) {
    try {
        $response = $client->setRate(
            $rate['action'],
            $rate['rate'],
            $rate['is_percentage'],
            $rate['tier']
        );
        $httpCode = $response['http_code'] ?? 'N/A';
        unset($response['http_code']);

        if (($response['success'] ?? false) === true) {
            $type = $rate['is_percentage'] ? 'percentage' : 'fixed KES';
            echo "  [OK] {$rate['action']}: {$rate['rate']} $type saved\n";
            $logger->info("Set rate for {$rate['action']}: " . json_encode($response));
        } else {
            $message = $response['message'] ?? 'unknown error';
            echo "  [INFO] {$rate['action']}: $message (HTTP $httpCode)\n";
            $logger->info("Rate {$rate['action']} result: $message (HTTP $httpCode) " . json_encode($response));
        }
    } catch (Exception $e) {
        echo "  [ERROR] {$rate['action']}: " . $e->getMessage() . "\n";
        $logger->error("Failed to set rate for {$rate['action']}: " . $e->getMessage());
    }
}

// 3. Configure webhook URL
echo "\nConfiguring inbound webhook URL...\n";
try {
    $response = $client->configureWebhookUrl();
    $httpCode = $response['http_code'] ?? 'N/A';
    unset($response['http_code']);

    $httpCode = $response['http_code'] ?? 'N/A';
    unset($response['http_code']);

    if (($response['success'] ?? false) === true) {
        echo "  [OK] Webhook URL configured\n";
        $logger->info("Webhook URL configured: " . json_encode($response));
    } else {
        $message = $response['message'] ?? 'unknown error';
        echo "  [INFO] Webhook URL: $message (HTTP $httpCode)\n";
        $logger->info("Webhook URL result: $message (HTTP $httpCode) " . json_encode($response));
    }
} catch (Exception $e) {
    echo "  [ERROR] Webhook URL: " . $e->getMessage() . "\n";
    $logger->error("Failed to configure webhook URL: " . $e->getMessage());
}

echo "\n=== Setup complete ===\n";
echo "Note: Actions may require B2H admin approval before rates become active.\n";
