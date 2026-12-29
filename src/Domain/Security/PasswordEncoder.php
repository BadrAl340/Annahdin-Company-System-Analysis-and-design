<?php
// src/Domain/Security/PasswordEncoder.php - تشفير كلمات المرور باستخدام BCrypt (NFR-002)

namespace App\Domain\Security;

interface PasswordEncoder
{
    public function encode(string $raw): string;
    public function matches(string $raw, string $encoded): bool;
}

class BCryptPasswordEncoder implements PasswordEncoder
{
    public function encode(string $raw): string
    {
        return password_hash($raw, PASSWORD_BCRYPT);
    }

    public function matches(string $raw, string $encoded): bool
    {
        return password_verify($raw, $encoded);
    }
}
