<?php

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

if (!function_exists('generateResetToken')) {
    function generateResetToken(array $payload): string
    {
        $secret = env('APP_SECRET', 'DEFAULTKEY2K2?');
        $issuedAt = time();
        $expire = $issuedAt + 3600;

        $token = [
            'iat' => $issuedAt,
            'exp' => $expire,
            'data' => $payload
        ];

        return JWT::encode($token, $secret, 'HS256');
    }
}

if (!function_exists('validateResetToken')) {
    function validateResetToken(string $token)
    {
        try {
            $secret = env('APP_SECRET', 'DEFAULTKEY2K2?');
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));
            return (array) $decoded->data;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
