<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/B2HSignature.php';

/**
 * BitsHustleHubs (B2H) API Client
 *
 * Handles authenticated requests to B2H management endpoints and
 * signing/sending conversion webhooks.
 */
class B2HClient {
    private string $baseUrl;
    private string $apiKey;
    private string $webhookSecret;
    private string $platformId;
    private string $webhookUrl;
    private Logger $logger;

    public function __construct(?array $config = null, ?Logger $logger = null) {
        $config ??= Config::getB2HConfig();
        $this->baseUrl = rtrim($config['base_url'] ?? '', '/');
        $this->apiKey = $config['api_key'] ?? '';
        $this->webhookSecret = $config['webhook_secret'] ?? '';
        $this->platformId = $config['platform_id'] ?? '';
        $this->webhookUrl = $config['webhook_url'] ?? '';
        $this->logger = $logger ?? new Logger('logs/b2h.log');
    }

    /**
     * Discover all registered B2H platforms.
     *
     * @return array
     */
    public function getPlatforms(): array {
        return $this->request('GET', '/api/platforms');
    }

    /**
     * Get own platform info.
     *
     * @return array
     */
    public function getPlatformInfo(): array {
        return $this->request('GET', '/platforms/me');
    }

    /**
     * Register a platform action that triggers commissions.
     *
     * @param string $name Machine-readable action name.
     * @param string $displayName Human-readable name.
     * @param string $description Optional description.
     * @param int $sortOrder Optional display order.
     * @return array
     */
    public function registerAction(string $name, string $displayName, string $description = '', int $sortOrder = 0): array {
        return $this->request('POST', '/api/platform-actions/register', [
            'name' => $name,
            'display_name' => $displayName,
            'description' => $description,
            'sortOrder' => $sortOrder,
        ]);
    }

    /**
     * List approved actions for this platform.
     *
     * @return array
     */
    public function listActions(): array {
        return $this->request('GET', '/api/platform-actions', ['platform_id' => $this->platformId]);
    }

    /**
     * Set a referral rate for an action.
     *
     * @param string $action Action name.
     * @param float $rate Rate value.
     * @param bool $isPercentage Whether rate is a percentage.
     * @param string $tier Ambassador tier.
     * @return array
     */
    public function setRate(string $action, float $rate, bool $isPercentage = false, string $tier = 'DEFAULT'): array {
        return $this->request('POST', '/api/referral-rates', [
            'platform_id' => $this->platformId,
            'tier' => $tier,
            'action' => $action,
            'rate' => $rate,
            'is_percentage' => $isPercentage,
        ]);
    }

    /**
     * List referral rates for this platform.
     *
     * @return array
     */
    public function listRates(): array {
        return $this->request('GET', '/api/referral-rates', ['platform_id' => $this->platformId]);
    }

    /**
     * Set the webhook URL to receive B2H outbound events.
     *
     * @param string $url HTTPS webhook endpoint.
     * @return array
     */
    public function setWebhookUrl(string $url): array {
        return $this->request('PUT', '/platforms/me/webhook-url', ['webhook_url' => $url]);
    }

    /**
     * Send a conversion webhook to B2H.
     *
     * @param array $payload Conversion payload (must include platform_id, action, etc.).
     * @return array
     */
    public function sendConversion(array $payload): array {
        $payload['platform_id'] ??= $this->platformId;
        $payload['timestamp'] ??= gmdate('Y-m-d\TH:i:s\Z');

        $signature = B2HSignature::sign($payload, $this->webhookSecret);

        $this->logger->info("Sending conversion webhook to B2H for action {$payload['action']}");

        return $this->rawRequest('POST', '/api/webhooks/external-conversion', $payload, [
            'X-Webhook-Signature: ' . $signature,
        ]);
    }

    /**
     * Configure the platform webhook URL on B2H using the configured value.
     *
     * @return array
     */
    public function configureWebhookUrl(): array {
        if (empty($this->webhookUrl)) {
            throw new Exception('B2H_WEBHOOK_URL is not configured');
        }
        return $this->setWebhookUrl($this->webhookUrl);
    }

    /**
     * Generic authenticated request to B2H management API.
     */
    private function request(string $method, string $path, ?array $data = null): array {
        $headers = [
            'X-API-Key: ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        return $this->rawRequest($method, $path, $data, $headers);
    }

    /**
     * Execute cURL request to B2H.
     */
    private function rawRequest(string $method, string $path, ?array $data = null, array $headers = []): array {
        if (empty($this->baseUrl)) {
            throw new Exception('B2H base URL is not configured');
        }

        $url = $this->baseUrl . $path;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        } elseif (strtoupper($method) === 'PUT') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            if ($data !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        } elseif (strtoupper($method) === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        } elseif (strtoupper($method) === 'GET' && $data !== null) {
            $url .= '?' . http_build_query($data);
            curl_setopt($ch, CURLOPT_URL, $url);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            $this->logger->error("B2H request failed: $curlError");
            throw new Exception('B2H request failed: ' . $curlError);
        }

        $decoded = json_decode($response, true) ?? ['raw_response' => $response];
        $decoded['http_code'] = $httpCode;

        $this->logger->debug("B2H response [$httpCode]: $response");

        return $decoded;
    }

    public function getPlatformId(): string {
        return $this->platformId;
    }
}
