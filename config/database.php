<?php
declare(strict_types=1);

function database(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $privatePath = dirname(__DIR__, 3) . '/bmu-private/database.php';
    $private = is_file($privatePath) ? require $privatePath : [];
    if (!is_array($private)) {
        throw new RuntimeException('Özel veritabanı ayarları geçersiz.');
    }
    $user = getenv('DB_USER') ?: ($private['user'] ?? 'root');
    $password = getenv('DB_PASSWORD') ?: ($private['password'] ?? '');
    if ((getenv('BMU_ENV') === 'production' || $private !== []) && ($user === 'root' || $password === '')) {
        throw new RuntimeException('Canlı ortam için ayrı veritabanı kullanıcısı ve şifre gereklidir.');
    }
    $connection = new mysqli(
        getenv('DB_HOST') ?: ($private['host'] ?? '127.0.0.1'),
        $user,
        $password,
        getenv('DB_NAME') ?: ($private['name'] ?? 'universite_sinav'),
        (int) (getenv('DB_PORT') ?: ($private['port'] ?? 3306))
    );
    $connection->set_charset('utf8mb4');
    return $connection;
}
