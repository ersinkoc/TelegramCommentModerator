<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Encryption {
    private const CIPHER = 'aes-256-cbc';

    public static function encrypt(string $data): array {
        $key = self::get_encryption_key();
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length(self::CIPHER));
        $encrypted = openssl_encrypt($data, self::CIPHER, $key, 0, $iv);

        return [
            'data' => base64_encode($encrypted),
            'iv'   => base64_encode($iv)
        ];
    }

    public static function decrypt(string $encrypted_data, string $iv): string {
        $key = self::get_encryption_key();
        $decrypted = openssl_decrypt(
            base64_decode($encrypted_data),
            self::CIPHER,
            $key,
            0,
            base64_decode($iv)
        );

        return $decrypted ?: '';
    }

    private static function get_encryption_key(): string {
        $salt = defined('AUTH_KEY') ? AUTH_KEY : 'tcm-fallback-key';
        $salt .= defined('SECURE_AUTH_KEY') ? SECURE_AUTH_KEY : '';
        return hash('sha256', $salt, true);
    }
}
