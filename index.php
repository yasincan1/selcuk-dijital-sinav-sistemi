<?php
declare(strict_types=1);
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
$loginError = null;

if (($_SESSION['role'] ?? null) === 'dean' && !empty($_SESSION['account_id'])) { header('Location: dean/'); exit; }
if (($_SESSION['role'] ?? null) === 'teacher' && !empty($_SESSION['account_id'])) { header('Location: teacher/'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        $loginError = 'Oturum süresi doldu. Sayfayı yenileyip tekrar dene.';
    } else {
        try {
            $db = database();
            $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $statement = $db->prepare('SELECT id,password_hash,role,student_id,teacher_id FROM user_accounts WHERE username=?');
            $statement->bind_param('s',$username);
            $statement->execute();
            $account = $statement->get_result()->fetch_assoc();
            if ($account && in_array($account['role'],['teacher','dean'],true) && password_verify($password,$account['password_hash'])) {
                if ($account['role'] === 'dean') {
                    session_regenerate_id(true);
                    unset($_SESSION['student_id']);
                    $_SESSION['account_id'] = (int)$account['id'];
                    $_SESSION['role'] = 'dean';
                    $_SESSION['csrf'] = bin2hex(random_bytes(32));
                    header('Location: dean/'); exit;
                }
                if ($account['role'] === 'teacher') {
                    session_regenerate_id(true);
                    unset($_SESSION['student_id']);
                    $_SESSION['account_id'] = (int)$account['id'];
                    $_SESSION['role'] = 'teacher';
                    $_SESSION['csrf'] = bin2hex(random_bytes(32));
                    header('Location: teacher/'); exit;
                }
                $loginError = 'Bu hesabın paneli henüz hazırlanmadı.';
            } else { $loginError = 'Kullanıcı bilgileri veya şifre hatalı.'; }
        } catch (mysqli_sql_exception $exception) {
            error_log($exception->getMessage());
            $loginError = 'Giriş hizmetine şu anda ulaşılamıyor.';
        }
    }
}
?>
<!doctype html>
<html lang="tr">
<head><link rel="icon" type="image/png" href="/bmu/assets/selcuk-logo.png?v=1"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#262626"><title>Giriş · Selçuk Üniversitesi Sınav Sistemi</title><link rel="stylesheet" href="assets/login.css?v=8"><link rel="stylesheet" href="assets/navigation.css?v=11"><script src="/bmu/assets/form-validation.js?v=1" defer></script></head>
<body>
<header><a class="brand" href="./"><img class="university-logo" src="assets/selcuk-logo.png" alt="Selçuk Üniversitesi logosu"><span><strong>Selçuk Üniversitesi</strong><small>Dijital Sınav Sistemi</small></span></a></header>
<main>
<section class="login-side" aria-labelledby="title"><div class="card"><span class="welcome">SELÇUK’A HOŞ GELDİN</span><h2 id="title">Hesabına giriş yap</h2>
<?php if ($loginError): ?><div class="notice" role="alert"><?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form method="post" action="./"><input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8') ?>"><label id="username-label" for="username">Kurumsal e-posta</label><div class="input-wrap"><span aria-hidden="true">＠</span><input id="username" name="username" autocomplete="username" placeholder="Kurumsal e-posta adresini gir" required maxlength="190"></div><div class="label-row"><label for="password">Şifre</label><button type="button" class="text-button" id="forgot">Şifremi unuttum</button></div><div class="input-wrap"><span aria-hidden="true">⚿</span><input id="password" name="password" type="password" autocomplete="current-password" placeholder="Şifreni gir" required><button type="button" id="show-password" aria-label="Şifreyi göster" aria-pressed="false">Göster</button></div><p class="hint" id="hint">Öğretmen, bölüm başkanlığı ve dekanlık için ortak giriş.</p><button type="submit" class="submit">Giriş yap <span aria-hidden="true">→</span></button></form>
<div class="notice" id="help-message" role="status" hidden></div><div class="support"><span class="help-icon" aria-hidden="true">?</span><p>Giriş yapmakta sorun mu yaşıyorsun?<br><button type="button" id="help" class="text-button">Giriş desteği al ↗</button></p></div></div></section>
</main><footer><span>© <?= date('Y') ?> Selçuk Üniversitesi · Dijital Sınav Sistemi</span><div><button type="button" id="privacy">Gizlilik bilgisi</button><span>/</span><span>Türkçe ⌄</span></div></footer><script src="assets/login.js?v=3"></script>
</body></html>
