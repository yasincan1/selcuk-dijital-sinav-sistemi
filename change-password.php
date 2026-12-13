<?php
declare(strict_types=1);
require_once __DIR__.'/config/session.php';
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/config/password-policy.php';
if (!in_array($_SESSION['role'] ?? '', ['teacher', 'dean'], true) || empty($_SESSION['account_id'])) {
    header('Location: /bmu/'); exit;
}
$error = null;
$db = database();
$accountId = (int)$_SESSION['account_id'];
$statement = $db->prepare('SELECT username,password_hash,must_change_password FROM user_accounts WHERE id=?');
$statement->bind_param('i', $accountId);
$statement->execute();
$account = $statement->get_result()->fetch_assoc();
if (!$account) { http_response_code(403); exit('Hesap bulunamadı.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) throw new DomainException('Oturum süresi doldu. Sayfayı yenile.');
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        if (!password_verify($current, $account['password_hash'])) throw new DomainException('Mevcut şifre hatalı.');
        if ($new !== (string)($_POST['confirm_password'] ?? '')) throw new DomainException('Yeni şifreler eşleşmiyor.');
        if (password_verify($new, $account['password_hash'])) throw new DomainException('Öncekinden farklı bir şifre seç.');
        $hash = accountPasswordHash($new, $account['username']);
        $db->begin_transaction();
        $update = $db->prepare('UPDATE user_accounts SET password_hash=?,must_change_password=0 WHERE id=? AND password_hash=?');
        $update->bind_param('sis', $hash, $accountId, $account['password_hash']);
        $update->execute();
        if ($update->affected_rows !== 1) throw new DomainException('Hesap başka bir oturumda değişti. Yeniden giriş yap.');
        $audit = $db->prepare("INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,after_json,reason) VALUES (?,'change_password','account',?,?,?,'Kullanıcı şifresini değiştirdi.')");
        $before = json_encode(['must_change_password'=>(int)$account['must_change_password']], JSON_THROW_ON_ERROR);
        $after = json_encode(['must_change_password'=>0], JSON_THROW_ON_ERROR);
        $audit->bind_param('iiss', $accountId, $accountId, $before, $after);
        $audit->execute();
        $db->commit();
        session_regenerate_id(true);
        header('Location: /bmu/'.($_SESSION['role'] === 'dean' ? 'dean/' : 'teacher/')); exit;
    } catch (DomainException $exception) {
        $db->rollback(); $error = $exception->getMessage();
    } catch (Throwable $exception) {
        $db->rollback(); appErrorLog($exception->getMessage()); $error = 'Şifre değiştirilemedi. Yeniden dene.';
    }
}
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Şifreni değiştir · Dijital Sınav Sistemi</title><link rel="icon" href="assets/selcuk-logo.png"><link rel="stylesheet" href="assets/login.css?v=8"><style>.password-card{width:min(430px,calc(100% - 36px));margin:9vh auto;padding:32px;background:white;box-shadow:0 12px 36px #00000012}.password-card h1{font-size:26px}.password-card label{display:block;margin:17px 0 7px}.password-card input{width:100%;box-sizing:border-box;padding:14px;border:1px solid #d9d4c7}.password-card button{width:100%;margin-top:24px;padding:15px;background:#f4c400;border:0;cursor:pointer}.password-card .notice{margin:14px 0}.password-card small{display:block;margin-top:12px;color:#816d4b}</style></head><body><main class="password-card"><h1>Şifreni değiştir</h1><p>İlk giriş veya şifre sıfırlama sonrasında kendi şifreni belirlemen gerekiyor.</p><?php if($error):?><div class="notice" role="alert"><?=e($error)?></div><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><label for="current">Geçici / mevcut şifre</label><input id="current" type="password" name="current_password" autocomplete="current-password" required><label for="new">Yeni şifre</label><input id="new" type="password" name="new_password" autocomplete="new-password" minlength="15" required><label for="confirm">Yeni şifre tekrar</label><input id="confirm" type="password" name="confirm_password" autocomplete="new-password" minlength="15" required><small>En az 15 karakter kullan; kolay tahmin edilen veya kullanıcı adını içeren şifreler kabul edilmez.</small><button type="submit">Şifreyi kaydet ve devam et</button></form><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><button type="submit" style="background:transparent;border:1px solid #ded6c5">Çıkış yap</button></form></main></body></html>
