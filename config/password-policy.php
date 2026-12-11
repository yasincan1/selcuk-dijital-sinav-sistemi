<?php
declare(strict_types=1);

function accountPasswordHash(string $password, string $username = ''): string
{
    if (mb_strlen($password, 'UTF-8') < 15 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new DomainException('Şifre en az 15 karakter ve en fazla 72 bayt olmalı.');
    }
    $normalized = mb_strtolower(trim($password), 'UTF-8');
    $blocked = ['admin123', 'dekan123!', 'ogrenci123!', 'ogretmen123!', 'password123', 'password123!', '123456789012345', '1234567890123456'];
    if (in_array($normalized, $blocked, true) || preg_match('/^(.)\1{14,}$/us', $password)) {
        throw new DomainException('Bu şifre çok yaygın veya kolay tahmin ediliyor; farklı bir şifre seç.');
    }
    $localPart = mb_strtolower(explode('@', $username, 2)[0], 'UTF-8');
    if (mb_strlen($localPart, 'UTF-8') >= 4 && str_contains($normalized, $localPart)) {
        throw new DomainException('Şifrede kullanıcı adını kullanma.');
    }
    return password_hash($password, PASSWORD_DEFAULT);
}

function randomAccountPassword(): string
{
    return bin2hex(random_bytes(16));
}
