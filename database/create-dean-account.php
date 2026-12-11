<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__).'/config/database.php';
require_once dirname(__DIR__).'/config/password-policy.php';
$db=database();
$password=randomAccountPassword();
$hash=accountPasswordHash($password);
$username='dekanlik@example.test';
$statement=$db->prepare("INSERT INTO user_accounts(username,password_hash,role) SELECT ?,?,'dean' WHERE NOT EXISTS(SELECT 1 FROM user_accounts WHERE username=?)");
$statement->bind_param('sss',$username,$hash,$username);
$statement->execute();
echo $statement->affected_rows ? "Dekanlık hesabı oluşturuldu. İlk giriş şifresi: $password\n" : "Dekanlık hesabı zaten mevcut; şifresi değişmedi.\n";
