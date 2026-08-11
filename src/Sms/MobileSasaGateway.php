<?php
require_once __DIR__ . '/SmsGatewayInterface.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../Utils/Logger.php';

/**
 * Mobile Sasa SMS Gateway Implementation
 */
class MobileSasaGateway implements SmsGatewayInterface {
    private $cfg;
    private $logger;

    public function __construct() {
        $this->cfg = Config::getSmsConfig();
        $this->logger = new Logger('logs/sms.log');
    }

    public function sendSingle(string $phone, string $message): array {
        $formatted = \PhoneFormatter::format($phone);
        $this->logger->info("Sending SMS to $formatted: $message");

        try {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $this->cfg['api_url'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => json_encode([
                    'senderID' => $this->cfg['sender_id'] ?? 'PAYDEBT',
                    'message' => $message,
                    'phone' => $formatted,
                ]),
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $this->cfg['api_key'],
                ],
            ]);

            $response = curl_exec($curl);
            $error = curl_error($curl);
            curl_close($curl);

            if ($error) {
                $this->logger->error("SMS curl error: $error");
                return ['status' => false, 'error' => $error];
            }

            $this->logger->info("SMS response: $response");
            $decoded = json_decode($response, true);
            return [
                'status' => isset($decoded['status']) ? $decoded['status'] : false,
                'response' => $decoded,
            ];
        } catch (Exception $e) {
            $this->logger->error("SMS exception: " . $e->getMessage());
            return ['status' => false, 'error' => $e->getMessage()];
        }
    }
}
