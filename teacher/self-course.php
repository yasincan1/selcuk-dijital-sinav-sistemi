<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/session.php';
require_once dirname(__DIR__).'/config/database.php';
require_once __DIR__.'/self-course-service.php';

if (($_SESSION['role']??null)!=='teacher' || empty($_SESSION['account_id'])) { http_response_code(403); exit('Öğretmen girişi gerekli.'); }
if ($_SERVER['REQUEST_METHOD']!=='POST' || !is_string($_POST['csrf']??null)
    || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) { http_response_code(403); exit('Geçersiz istek.'); }

try {
    $db=database();
    $db->begin_transaction();
    $offering=createSelfCourse($db,(int)$_SESSION['account_id'],(string)($_POST['code']??''),(string)($_POST['name']??''),(int)($_POST['department_id']??0),(int)($_POST['term_id']??0));
    $db->commit();
    $_SESSION['self_course_ok']='Yeni ders oluşturuldu.';
    header('Location: ./?course='.$offering);
    exit;
} catch (DomainException $e) {
    if (isset($db)) $db->rollback();
    $_SESSION['self_course_error']=$e->getMessage();
} catch (mysqli_sql_exception $e) {
    if (isset($db)) $db->rollback();
    appErrorLog($e->getMessage());
    $_SESSION['self_course_error']='Ders eklenemedi. Kaydı kontrol edip tekrar dene.';
}
header('Location: ./');
exit;
