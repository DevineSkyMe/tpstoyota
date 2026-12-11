<?php

namespace App\Support;

/**
 * Well-known passwords that must never protect a real account.
 */
class WeakPasswords
{
    public const LIST = [
        'password', 'password1', 'password123', '12345678', '123456789', '1234567890',
        'qwerty123', 'admin123', 'admin', 'toyota', 'toyota123', 'tps12345', 'letmein1',
    ];

    public static function isCommon(string $password): bool
    {
        return in_array(strtolower(trim($password)), self::LIST, true);
    }

    public static function isWeak(string $password): bool
    {
        return self::isCommon($password) || strlen($password) < 8;
    }
}
