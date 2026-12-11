<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/session.php';
require_once dirname(__DIR__).'/config/database.php';
require_once dirname(__DIR__).'/config/scope.php';
if (($_SESSION['role']??null)!=='dean'||empty($_SESSION['account_id'])) { header('Location: ../'); exit; }
if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(403); exit('Bu işlem için yetkin yok.'); }
function h($value):string { return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
$views=[
 'management'=>['title'=>'Akademik yönetim','url'=>'../management/'],
 'settings'=>['title'=>'Not kuralları','url'=>'../management/settings.php?tab=rules'],
 'optical'=>['title'=>'Optik şablonlar','url'=>'../management/settings.php?tab=optical'],
 'audit'=>['title'=>'İşlem kayıtları','url'=>'../management/settings.php?tab=audit'],
 'errors'=>['title'=>'Hata kayıtları','url'=>'../management/settings.php?tab=errors'],
 'teachers'=>['title'=>'Akademik personel','url'=>'../management/teachers.php'],
];
$view=is_string($_GET['view']??null)?$_GET['view']:'';
if (!isset($views[$view])) { header('Location: ?view=management'); exit; }
try {
 $db=database();$actor=(int)$_SESSION['account_id'];
 $query=$db->prepare("SELECT username FROM user_accounts WHERE id=? AND role='dean'");
 $query->bind_param('i',$actor);$query->execute();$account=$query->get_result()->fetch_assoc();
 if (!$account) { $_SESSION=[];session_destroy();header('Location: ../');exit; }
 if (!scopeIds($db,$actor,'account_faculties','faculty_id')) { http_response_code(403); exit('Fakülte yetkisi tanımlı değil.'); }
} catch (mysqli_sql_exception $e) { appErrorLog($e->getMessage());http_response_code(503);exit('Hesap hizmetine şu anda ulaşılamıyor.'); }
?>
<!doctype html><html lang="tr"><head><link rel="icon" type="image/png" href="/bmu/assets/selcuk-logo.png?v=1"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Dekanlık · <?=h($views[$view]['title'])?></title><link rel="stylesheet" href="../assets/dean.css?v=2"><link rel="stylesheet" href="../assets/dean-layout.css?v=8"><link rel="stylesheet" href="../assets/navigation.css?v=11"><script src="/bmu/assets/form-validation.js?v=4" defer></script></head><body class="dean-page">
<header><a href="./" class="brand"><img src="../assets/selcuk-logo.png" alt="Selçuk Üniversitesi logosu"><div><strong>Selçuk Üniversitesi</strong><small>Dijital Sınav Sistemi</small></div></a><div class="header-actions"><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><button class="logout-icon" type="submit" title="Çıkış yap" aria-label="Çıkış yap"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h4M14 8l4 4-4 4M8 12h10"/></svg></button></form></div></header>
<main><div class="layout"><aside class="dean-sidebar"><div class="sidebar-account"><div><span class="role-label">DEKANLIK HESABI</span><strong><?= h($account['username']) ?></strong></div></div><span class="nav-caption">YÖNETİM</span><nav aria-label="Dekanlık menüsü"><a href="?view=management" <?=$view==='management'?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18M5 21V9h14v12M3 9l9-6 9 6M9 13v4m6-4v4"/></svg><span>Akademik yönetim</span></a><a href="?view=settings" <?=$view==='settings'?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16M8 4v6m8-1v6m-5-1v6"/></svg><span>Not kuralları</span></a><a href="?view=optical" <?=$view==='optical'?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18H5zM8 7h2m4 0h2M8 12h2m4 0h2M8 17h2m4 0h2"/></svg><span>Optik şablonlar</span></a><a href="?view=audit" <?=$view==='audit'?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h16v18H4zM8 7h8M8 12h8M8 17h5"/></svg><span>İşlem kayıtları</span></a><a href="?view=errors" <?=$view==='errors'?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 10 18H2L12 3Zm0 6v5m0 3h.01"/></svg><span>Hata kayıtları</span></a></nav><div class="sidebar-footer"><span class="status-dot"></span> Dekanlık erişimi</div></aside><section class="panel embedded-panel <?=$view==='management'?'academic-workspace':''?>"><iframe id="dean-content" title="<?=h($views[$view]['title'])?>" src="<?=h($views[$view]['url'])?>"></iframe><noscript><p><a href="<?=h($views[$view]['url'])?>">Bölümü doğrudan aç</a></p></noscript></section></div></main><footer>Selçuk Üniversitesi · Dijital Sınav Sistemi</footer><script src="../assets/dean-content.js?v=8"></script></body></html>
