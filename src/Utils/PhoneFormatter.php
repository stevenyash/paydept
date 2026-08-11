<?php
/**
 * Phone Formatter - reusable utility
 */
class PhoneFormatter {
    public static function format(string $phone): string {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone) === 9 && substr($phone, 0, 1) === '0') {
            return '254' . substr($phone, 1);
        }
        if (strlen($phone) === 10 && substr($phone, 0, 1) === '0') {
            return '254' . substr($phone, 1);
        }
        if (strlen($phone) === 12 && substr($phone, 0, 3) === '254') {
            return $phone;
        }
        if (strlen($phone) === 9 || strlen($phone) === 10) {
            return '254' . $phone;
        }
        return $phone;
    }
}
