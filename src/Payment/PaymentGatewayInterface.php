<?php
/**
 * Provider-agnostic Payment Gateway Interface
 */
interface PaymentGatewayInterface {
    public function initiateStk(array $requestData): array;
    public function getAccessToken(): ?string;
    public function formatPhoneNumber(string $phone): string;
}
