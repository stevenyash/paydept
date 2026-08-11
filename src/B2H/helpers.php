<?php
require_once __DIR__ . '/autoload.php';

/**
 * Helper function to send a B2H conversion webhook from any payment flow.
 *
 * @param mysqli $conn Database connection.
 * @param string $phoneNumber External user identifier / phone.
 * @param string $name User/collector name.
 * @param float $amount Transaction amount.
 * @param string $action B2H action name (default: DEBT_PAYMENT).
 * @param string|null $referralCode Explicit B2H referral code. If null, reads from cookie.
 */
function trackB2HConversion(mysqli $conn, string $phoneNumber, string $name, float $amount, string $action = 'DEBT_PAYMENT', ?string $referralCode = null): void {
    if ($referralCode === null && empty($_COOKIE['b2h_ref_track'])) {
        return;
    }

    try {
        $tracker = new B2HConversionTracker($conn);
        $tracker->track(
            $action,
            [
                'external_user_id' => $phoneNumber,
                'phone' => $phoneNumber,
                'phone_verified' => true,
                'name' => $name,
                'converted_at' => gmdate('Y-m-d\TH:i:s\Z'),
            ],
            $amount,
            'CONVERTED',
            $referralCode ?? $_COOKIE['b2h_ref_track']
        );
        if ($referralCode === null) {
            $tracker->clearReferralCode();
        }
    } catch (Exception $e) {
        error_log("B2H conversion tracking failed: " . $e->getMessage());
    }
}
