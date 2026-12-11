<?php
declare(strict_types=1);
require_once __DIR__.'/exam-components.php';
require_once __DIR__.'/error-monitor.php';
ini_set('session.use_strict_mode', '1');
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'path'=>'/bmu/']);
session_start();
$idleSeconds = (int)(getenv('BMU_SESSION_IDLE_SECONDS') ?: 3600);
if ($idleSeconds < 300) $idleSeconds = 300;
if (!empty($_SESSION['account_id']) && isset($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > $idleSeconds) {
    $_SESSION = [];
    session_regenerate_id(true);
}
if (!empty($_SESSION['account_id'])) $_SESSION['last_activity'] = time();
// Student accounts are retained as data; student portal access is disabled.
if (($_SESSION['role'] ?? null) === 'student' || !empty($_SESSION['student_id'])) {
    $_SESSION = [];
    session_regenerate_id(true);
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
