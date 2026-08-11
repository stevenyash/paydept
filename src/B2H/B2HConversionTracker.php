<?php
require_once __DIR__ . '/B2HClient.php';

/**
 * BitsHustleHubs (B2H) Conversion Tracker
 *
 * Tracks B2H referral conversions and sends webhooks to B2H.
 * Logs every conversion attempt in the local database.
 */
class B2HConversionTracker {
    private B2HClient $client;
    private ?mysqli $conn = null;
    private bool $ownsConnection = false;
    private Logger $logger;

    public function __construct(?mysqli $conn = null, ?B2HClient $client = null, ?Logger $logger = null) {
        $this->client = $client ?? new B2HClient();
        $this->logger = $logger ?? new Logger('logs/b2h.log');

        if ($conn) {
            $this->conn = $conn;
        } else {
            $cfg = Config::getDbConfig();
            $this->conn = new mysqli($cfg['host'], $cfg['username'], $cfg['password'], $cfg['database']);
            $this->ownsConnection = true;
            if ($this->conn->connect_error) {
                throw new Exception('Database connection failed: ' . $this->conn->connect_error);
            }
        }
    }

    /**
     * Track a conversion for a user who came via a B2H referral.
     *
     * @param string $action B2H action name.
     * @param array $userData User details: external_user_id, email, phone, name.
     * @param float|null $amount Transaction amount (required for CONVERTED).
     * @param string $status PENDING or CONVERTED.
     * @param string|null $referralCode Optional explicit referral code. If null, reads from cookie/session.
     * @return array B2H response.
     */
    public function track(string $action, array $userData, ?float $amount = null, string $status = 'CONVERTED', ?string $referralCode = null): array {
        $referralCode ??= $this->getReferralCode();
        if (empty($referralCode)) {
            $this->logger->info("No B2H referral code found; skipping conversion tracking for action $action");
            return ['success' => true, 'message' => 'no B2H referral code present', 'tracked' => false];
        }

        $payload = [
            'referral_code' => $referralCode,
            'action' => $action,
            'platform_id' => $this->client->getPlatformId(),
            'conversion_status' => $status,
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'external_user_id' => $userData['external_user_id'] ?? '',
        ];

        if (!empty($userData['email'])) {
            $payload['email'] = $userData['email'];
            $payload['email_verified'] = $userData['email_verified'] ?? true;
        }

        if (!empty($userData['phone'])) {
            $payload['phone'] = $userData['phone'];
            $payload['phone_verified'] = $userData['phone_verified'] ?? true;
        }

        if (!empty($userData['name'])) {
            $payload['name'] = $userData['name'];
        }

        if (!empty($userData['converted_at'])) {
            $payload['converted_at'] = $userData['converted_at'];
        }

        if ($status === 'CONVERTED' && $amount !== null) {
            $payload['amount'] = $amount;
        }

        $response = [];
        $httpCode = null;
        $errorMessage = null;

        try {
            $response = $this->client->sendConversion($payload);
            $httpCode = $response['http_code'] ?? null;
            unset($response['http_code']);
        } catch (Exception $e) {
            $errorMessage = $e->getMessage();
            $this->logger->error("B2H conversion failed: $errorMessage");
        }

        $this->logConversion($referralCode, $action, $status, $amount, $userData, $payload, $response, $httpCode, $errorMessage);

        return $response ?: [
            'success' => false,
            'message' => $errorMessage ?? 'unknown error',
            'tracked' => false,
        ];
    }

    /**
     * Check if the current request/session has a B2H referral code.
     *
     * @return string|null
     */
    public function getReferralCode(): ?string {
        if (isset($_COOKIE['b2h_ref_track']) && !empty($_COOKIE['b2h_ref_track'])) {
            return $_COOKIE['b2h_ref_track'];
        }
        if (isset($_SESSION['b2h_referral_code']) && !empty($_SESSION['b2h_referral_code'])) {
            return $_SESSION['b2h_referral_code'];
        }
        return null;
    }

    /**
     * Persist a B2H referral code for the current user.
     *
     * @param string $code
     * @param int $ttlDays
     */
    public function storeReferralCode(string $code, int $ttlDays = 30): void {
        setcookie('b2h_ref_track', $code, time() + ($ttlDays * 24 * 60 * 60), '/');
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['b2h_referral_code'] = $code;
    }

    /**
     * Clear the B2H referral tracking cookie/session.
     */
    public function clearReferralCode(): void {
        setcookie('b2h_ref_track', '', time() - 3600, '/');
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['b2h_referral_code']);
    }

    /**
     * Determine if a referral code looks like a B2H code.
     * B2H codes typically look like AMB123_REF.
     *
     * @param string $code
     * @return bool
     */
    public static function isB2HReferralCode(string $code): bool {
        return (bool) preg_match('/^AMB[A-Z0-9]+_REF$/i', $code);
    }

    private function logConversion(
        string $referralCode,
        string $action,
        string $status,
        ?float $amount,
        array $userData,
        array $payload,
        array $response,
        ?int $httpCode,
        ?string $errorMessage
    ): void {
        $stmt = $this->conn->prepare("INSERT INTO b2h_conversions
            (referral_code, action, platform_id, conversion_status, amount, external_user_id, email, phone, payload, response, http_code, error_message)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $platformId = $payload['platform_id'];
        $externalUserId = $userData['external_user_id'] ?? null;
        $email = $userData['email'] ?? null;
        $phone = $userData['phone'] ?? null;
        $amountValue = $amount !== null ? (string) $amount : null;
        $payloadJson = json_encode($payload);
        $responseJson = !empty($response) ? json_encode($response) : null;

        $stmt->bind_param(
            "ssssssssssis",
            $referralCode,
            $action,
            $platformId,
            $status,
            $amountValue,
            $externalUserId,
            $email,
            $phone,
            $payloadJson,
            $responseJson,
            $httpCode,
            $errorMessage
        );

        if (!$stmt->execute()) {
            $this->logger->error("Failed to log B2H conversion: " . $stmt->error);
        }
        $stmt->close();
    }

    public function __destruct() {
        if ($this->conn && $this->ownsConnection) {
            $this->conn->close();
        }
    }
}
