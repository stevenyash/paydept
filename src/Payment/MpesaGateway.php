<?php
require_once __DIR__ . '/PaymentGatewayInterface.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../Utils/Logger.php';

/**
 * M-Pesa Payment Gateway Implementation
 */
class MpesaGateway implements PaymentGatewayInterface {
    private $cfg;
    private $logger;

    public function __construct() {
        $this->cfg = Config::getMpesaConfig();
        $this->logger = new Logger('logs/mpesa.log');
    }

    public function initiateStk(array $requestData): array {
        $this->logger->info("Initiating STK for amount " . ($requestData['amount'] ?? 'unknown'));

        try {
            $token = $this->getAccessToken();
            if (!$token) {
                throw new Exception('Failed to get M-Pesa access token');
            }

            $timestamp = '20' . date('ymdhis');
            $password = base64_encode($this->cfg['business_shortcode'] . $this->cfg['passkey'] . $timestamp);

            $payload = [
                'BusinessShortCode' => $this->cfg['business_shortcode'],
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => (float) ($requestData['amount'] ?? 0),
                'PartyA' => $this->formatPhoneNumber($requestData['phone_number'] ?? ''),
                'PartyB' => $this->cfg['business_shortcode'],
                'PhoneNumber' => $this->formatPhoneNumber($requestData['phone_number'] ?? ''),
                'CallBackURL' => $this->cfg['callback_url'],
                'AccountReference' => $requestData['account_reference'] ?? 'PAYDEBT',
                'TransactionDesc' => $requestData['transaction_desc'] ?? 'Debt Payment',
            ];

            $response = $this->makeApiRequest(
                'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest',
                $token,
                $payload
            );

            $decoded = json_decode($response, true);
            $this->logger->info("STK response: " . $response);
            return $decoded ?? ['error' => $response];
        } catch (Exception $e) {
            $this->logger->error("STK failed: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    public function getAccessToken(): ?string {
        try {
            $url = 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
            $credentials = base64_encode($this->cfg['consumer_key'] . ':' . $this->cfg['consumer_secret']);
            $response = $this->makeApiRequest($url, null, null, [
                'Authorization: Basic ' . $credentials
            ]);

            $data = json_decode($response);
            return $data->access_token ?? null;
        } catch (Exception $e) {
            $this->logger->error("Token fetch failed: " . $e->getMessage());
            return null;
        }
    }

    public function formatPhoneNumber(string $phone): string {
        return \PhoneFormatter::format($phone);
    }

    private function makeApiRequest(string $url, ?string $token, ?array $data = null, array $extraHeaders = []): string {
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($curl, CURLOPT_TIMEOUT, 30);

        $headers = $extraHeaders;
        if ($token) {
            $headers[] = 'Content-Type: application/json';
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        if ($headers) {
            curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        }

        if ($data) {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);

        if ($error) {
            throw new Exception("cURL Error: $error");
        }

        return $response;
    }
}
