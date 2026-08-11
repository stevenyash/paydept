<?php
/**
 * BitsHustleHubs (B2H) Webhook Signature Utilities
 *
 * Generates and verifies HMAC-SHA256 signatures for B2H webhook payloads.
 * Uses canonical JSON: sorted keys, no whitespace, separators (",", ":").
 */
class B2HSignature {

    /**
     * Generate canonical JSON string for signing.
     * Keys are sorted alphabetically, no unnecessary whitespace.
     *
     * @param array $payload
     * @return string
     */
    public static function canonicalJson(array $payload): string {
        self::ksortRecursive($payload);
        return json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Sign payload using canonical JSON matching B2H specification.
     *
     * @param array $payload
     * @param string $secret
     * @return string
     */
    public static function sign(array $payload, string $secret): string {
        $canonical = self::canonicalJson($payload);
        return hash_hmac('sha256', $canonical, $secret);
    }

    /**
     * Verify an inbound B2H webhook signature against raw request body.
     *
     * @param string $rawBody Raw HTTP request body.
     * @param string $signature Header signature to verify.
     * @param string $secret Webhook secret.
     * @return bool
     */
    public static function verify(string $rawBody, string $signature, string $secret): bool {
        if (empty($signature) || empty($secret)) {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, $signature);
    }

    /**
     * Recursive ksort to ensure nested objects are also sorted.
     *
     * @param array &$array
     */
    private static function ksortRecursive(array &$array): void {
        ksort($array);
        foreach ($array as &$value) {
            if (is_array($value)) {
                self::ksortRecursive($value);
            }
        }
    }
}
