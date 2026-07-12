<?php

namespace App\Services;

class EsewaService
{
    public static function generateSignature(array $fields, string $secret): string
    {
        $message = collect($fields)
            ->map(fn ($value, $key) => "{$key}={$value}")
            ->implode(',');

        return base64_encode(hash_hmac('sha256', $message, $secret, true));
    }
}
