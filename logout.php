<?php
declare(strict_types=1);
require_once __DIR__ . '/config/session.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) { http_response_code(403); exit('Geçersiz istek.'); }
$_SESSION = [];
session_destroy();
setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/bmu/','httponly'=>true,'samesite'=>'Lax']);
header('Location: ./'); exit;
