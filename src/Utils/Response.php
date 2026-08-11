<?php
/**
 * Response Helper - reusable response formatting
 */
class Response {
    public static function json(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public static function html(string $html, int $statusCode = 200): void {
        http_response_code($statusCode);
        echo $html;
        exit;
    }
}
