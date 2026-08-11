<?php
/**
 * Provider-agnostic SMS Gateway Interface
 */
interface SmsGatewayInterface {
    public function sendSingle(string $phone, string $message): array;
}
