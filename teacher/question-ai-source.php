<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/session.php';
require_once dirname(__DIR__).'/config/database.php';
require_once __DIR__.'/document-service.php';
require_once __DIR__.'/docx-rich.php';

if (($_SESSION['role'] ?? '') !== 'teacher' || empty($_SESSION['account_id'])) {
    http_response_code(403);
    exit;
}
$db = database();
$examId = (int)($_GET['exam'] ?? 0);
$documentId = (int)($_GET['document'] ?? 0);
try {
    documentExam($db, $examId, (int)$_SESSION['account_id']);
    $document = testQuery($db, 'SELECT * FROM question_documents WHERE id=? AND exam_id=?', [$documentId, $examId])->get_result()->fetch_assoc();
    if (!$document || !preg_match('/^[a-f0-9]{64}$/D', $document['stored_name'])) throw new DomainException('Belge bulunamadı.');
    $path = documentStorage().DIRECTORY_SEPARATOR.$document['stored_name'];
    if (!is_file($path) || !hash_equals($document['sha256'], hash_file('sha256', $path))) throw new DomainException('Belge bütünlüğü doğrulanamadı.');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    if (isset($_GET['image'])) {
        if ($document['extension'] !== 'docx' || !preg_match('/^G(?:[1-9]|1[0-9]|20)$/D', (string)$_GET['image'])) throw new DomainException('Görsel bulunamadı.');
        $images = docxRichParts(file_get_contents($path))['images'];
        $image = $images[(string)$_GET['image']] ?? null;
        if (!$image || !$image['mime']) throw new DomainException('Görsel biçimi desteklenmiyor.');
        header('Content-Type: '.$image['mime']);
        header('Content-Length: '.strlen($image['bytes']));
        session_write_close();
        echo $image['bytes'];
        exit;
    }
    if ($document['extension'] !== 'pdf') throw new DomainException('PDF önizlemesi bulunamadı.');
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="sinav-kagidi.pdf"');
    header('Content-Length: '.filesize($path));
    session_write_close();
    readfile($path);
} catch (DomainException $e) {
    http_response_code(404);
    exit('İçerik bulunamadı.');
} catch (Throwable $e) {
    appErrorLog($e->getMessage());
    http_response_code(503);
    exit('İçerik gösterilemiyor.');
}
