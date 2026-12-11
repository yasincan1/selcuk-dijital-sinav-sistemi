<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/config/session.php';
require_once dirname(__DIR__).'/config/database.php';
require_once __DIR__.'/question-ai-service.php';
require_once __DIR__.'/test-functions.php';

if (($_SESSION['role'] ?? '') !== 'teacher' || empty($_SESSION['account_id'])) {
    http_response_code(403);
    exit('Öğretim elemanı hesabıyla giriş yap.');
}
header('Cache-Control: private, no-store');
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['embed']) && ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') !== 'iframe') {
    header('Location: ./?view=question_ai&exam='.(int)($_GET['exam'] ?? 0));
    exit;
}
function aiH($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$db = database();
$id = (int)($_GET['exam'] ?? 0);
$actor = (int)$_SESSION['account_id'];
$error = null;
$notice = null;
try {
    $exam = documentExam($db, $id, $actor);
    $count = $exam['format'] === 'test'
        ? (int)(testQuery($db, 'SELECT question_count FROM test_exam_settings WHERE exam_id=?', [$id])->get_result()->fetch_assoc()['question_count'] ?? 0)
        : (int)$exam['requested_question_count'];
    if ($count < 1 || $count > 200) throw new DomainException('Önce sınavın soru sayısını belirle.');
    if ($exam['format'] === 'test' && !testQuery($db, 'SELECT exam_id FROM exam_entry_workflows WHERE exam_id=? AND stage>=2', [$id])->get_result()->num_rows) {
        throw new DomainException('Önce sınav dosyaları adımını tamamla.');
    }
    if ($exam['format'] !== 'test' && !testQuery($db, 'SELECT exam_id FROM written_entry_workflows WHERE exam_id=?', [$id])->get_result()->num_rows) {
        throw new DomainException('Önce sınıf listesini kaydet.');
    }
} catch (DomainException $e) {
    http_response_code(404);
    exit(aiH($e->getMessage()));
}
$returnUrl = $exam['format'] === 'test'
    ? 'exam-entry.php?embed=1&exam='.$id.'&step=2'
    : 'questions.php?embed=1&exam='.$id;
$draft = $_SESSION['question_ai'][$id] ?? null;
$document = testQuery($db, 'SELECT * FROM question_documents WHERE exam_id=? ORDER BY id DESC LIMIT 1', [$id])->get_result()->fetch_assoc();
$locked = $exam['status'] === 'published' || $exam['offering_status'] !== 'active' || $exam['term_status'] !== 'open';
if (!$locked) {
    $occupied = $exam['format'] === 'test'
        ? testQuery($db, 'SELECT id FROM test_analyses WHERE exam_id=? UNION ALL SELECT id FROM exam_results WHERE exam_id=? LIMIT 1', [$id, $id])->get_result()->num_rows
        : testQuery($db, 'SELECT id FROM exam_results WHERE exam_id=? UNION ALL SELECT exam_id FROM exam_outcome_versions WHERE exam_id=? LIMIT 1', [$id, $id])->get_result()->num_rows;
    $locked = $occupied > 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) throw new DomainException('Geçersiz istek.');
        if ($locked) throw new DomainException('Bu sınavın soruları veya cevap anahtarı artık değiştirilemez.');
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'upload') {
            $file = $_FILES['paper'] ?? null;
            if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) throw new DomainException('PDF veya DOCX sınav kâğıdı seç.');
            $name = mb_substr(basename(str_replace('\\', '/', (string)$file['name'])), 0, 255);
            $bytes = file_get_contents($file['tmp_name']);
            $ext = documentValidate($name, $bytes);
            $token = bin2hex(random_bytes(32));
            $stored = documentStorage().DIRECTORY_SEPARATOR.$token;
            if (!move_uploaded_file($file['tmp_name'], $stored)) throw new RuntimeException('Dosya kaydedilemedi.');
            try {
                $db->begin_transaction();
                $current = documentExam($db, $id, $actor, true);
                documentWritable($current);
                testQuery($db, 'INSERT INTO question_documents(exam_id,uploaded_by,original_name,stored_name,extension,size_bytes,sha256,reason) VALUES (?,?,?,?,?,?,?,?)',
                    [$id, $actor, $name, $token, $ext, strlen($bytes), hash('sha256', $bytes), 'Soru, seçenek, cevap ve puan ayrıştırması için öğretmen tarafından yüklendi.']);
                $db->commit();
            } catch (Throwable $e) {
                $db->rollback();
                if (is_file($stored)) unlink($stored);
                throw $e;
            }
            unset($_SESSION['question_ai'][$id]);
            header('Location: question-ai.php?embed=1&exam='.$id.'&uploaded=1');
            exit;
        }
        if ($action === 'extract') {
            if (!$document) throw new DomainException('Önce sınav kâğıdını yükle.');
            $requestedModel = geminiSettings()['model'];
            $questions = questionAiPropose($exam, $document, $count, ($_POST['ai_consent'] ?? '') === 'yes');
            $_SESSION['question_ai'][$id] = [
                'document_id' => (int)$document['id'],
                'document_sha256' => $document['sha256'],
                'model_provider' => 'Google Gemini',
                'model' => $requestedModel,
                'format' => $exam['format'],
                'count' => $count,
                'questions' => $questions,
            ];
            header('Location: question-ai.php?embed=1&exam='.$id.'&preview=1');
            exit;
        }
        if ($action === 'approve') {
            if (!$document || !$draft || (int)($draft['document_id'] ?? 0) !== (int)$document['id']
                || !hash_equals($document['sha256'], (string)($draft['document_sha256'] ?? ''))
                || $draft['format'] !== $exam['format'] || (int)$draft['count'] !== $count) {
                throw new DomainException('Sınav kâğıdı veya soru sayısı değişti. Yeniden ayrıştır.');
            }
            if (($_POST['confirm'] ?? '') !== 'yes') throw new DomainException('Önerileri kontrol edip onayla.');
            $input = !empty($_POST['questions_json'])
                ? json_decode((string)$_POST['questions_json'], true, 512, JSON_THROW_ON_ERROR)
                : ($_POST['questions'] ?? null);
            if (!is_array($input)) throw new DomainException('Soru alanları eksik.');
            $validImageIds = $document['extension'] === 'docx'
                ? array_keys(docxRichParts(file_get_contents(documentStorage().DIRECTORY_SEPARATOR.$document['stored_name']))['images'])
                : [];
            $approved = questionAiApproved($input, $count, $exam['format'], $validImageIds);
            $db->begin_transaction();
            try {
                $current = documentExam($db, $id, $actor, true);
                documentWritable($current);
                $latest = testQuery($db, 'SELECT id,sha256 FROM question_documents WHERE exam_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE', [$id])->get_result()->fetch_assoc();
                if (!$latest || (int)$latest['id'] !== (int)$draft['document_id'] || !hash_equals($latest['sha256'], $draft['document_sha256'])) {
                    throw new DomainException('Sınav kâğıdı değişti. Yeniden ayrıştır.');
                }
                if ($exam['format'] === 'test') {
                    if (testQuery($db, 'SELECT id FROM test_analyses WHERE exam_id=? UNION ALL SELECT id FROM exam_results WHERE exam_id=? LIMIT 1', [$id, $id])->get_result()->num_rows) throw new DomainException('Analizi başlayan sınavın anahtarı değiştirilemez.');
                    $key = array_column($approved, 'answer');
                    testQuery($db, 'INSERT INTO test_answer_keys(exam_id,answers_json) VALUES (?,?) ON DUPLICATE KEY UPDATE answers_json=VALUES(answers_json)', [$id, json_encode($key, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
                } else {
                    if (testQuery($db, 'SELECT id FROM exam_results WHERE exam_id=? UNION ALL SELECT exam_id FROM exam_outcome_versions WHERE exam_id=? LIMIT 1', [$id, $id])->get_result()->num_rows) throw new DomainException('Notu veya çıktı eşleştirmesi olan sınavın soruları değiştirilemez.');
                    testQuery($db, 'DELETE d FROM question_details d JOIN exam_questions q ON q.id=d.question_id WHERE q.exam_id=?', [$id]);
                    testQuery($db, 'DELETE FROM exam_questions WHERE exam_id=?', [$id]);
                    foreach ($approved as $question) {
                        $prompt = $question['text'];
                        if ($question['kind'] === 'test') foreach ($question['options'] as $letter => $option) if ($option !== '') $prompt .= "\n".$letter.') '.$option;
                        if (mb_strlen($prompt) > 5000) throw new DomainException('Soru '.$question['number'].' metni ve seçenekleri çok uzun.');
                        testQuery($db, 'INSERT INTO exam_questions(exam_id,question_number,max_points) VALUES (?,?,?)', [$id, $question['number'], $question['points']]);
                        $questionId = $db->insert_id;
                        testQuery($db, 'INSERT INTO question_details(question_id,question_type,prompt,correct_answer) VALUES (?,?,?,?)',
                            [$questionId, $question['kind'], $prompt, $question['kind'] === 'test' ? $question['answer'] : null]);
                    }
                }
                $model = (string)($draft['model'] ?? 'Bilinmiyor (eski taslak)');
                testQuery($db, 'UPDATE question_documents SET extraction_json=?,extraction_model=?,extraction_approved_by=?,extraction_approved_at=NOW() WHERE id=?',
                    [json_encode(['questions' => $approved], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $model, $actor, $document['id']]);
                testQuery($db, 'INSERT INTO audit_log(actor_id,action,entity_type,entity_id,after_json,reason) VALUES (?,?,?,?,?,?)',
                    [$actor, 'ai_question_extraction_approved', 'exam', $id,
                        json_encode(['document_id' => (int)$document['id'], 'question_count' => count($approved), 'model' => $model], JSON_UNESCAPED_UNICODE),
                        'Öğretmen AI soru ayrıştırmasını düzenleyip onayladı.']);
                $db->commit();
            } catch (Throwable $e) {
                $db->rollback();
                throw $e;
            }
            unset($_SESSION['question_ai'][$id]);
            header('Location: '.$returnUrl);
            exit;
        }
        throw new DomainException('Geçersiz işlem.');
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        appErrorLog($e->getMessage());
        $error = 'İşlem tamamlanamadı. Sınav kâğıdını ve alanları kontrol et.';
    }
}
$document = testQuery($db, 'SELECT * FROM question_documents WHERE exam_id=? ORDER BY id DESC LIMIT 1', [$id])->get_result()->fetch_assoc();
$docxImages = [];
if ($document && $document['extension'] === 'docx') {
    try {
        $path = documentStorage().DIRECTORY_SEPARATOR.$document['stored_name'];
        if (is_file($path) && hash_equals($document['sha256'], hash_file('sha256', $path))) {
            $docxImages = docxRichParts(file_get_contents($path))['images'];
        }
    } catch (Throwable $e) { appErrorLog($e->getMessage()); }
}
$draft = $_SESSION['question_ai'][$id] ?? null;
$preview = $draft && $document && (int)$draft['document_id'] === (int)$document['id'] ? $draft['questions'] : [];
if ($error && ($_POST['action'] ?? '') === 'approve') {
    $postedQuestions = !empty($_POST['questions_json'])
        ? json_decode((string)$_POST['questions_json'], true)
        : ($_POST['questions'] ?? null);
    if (is_array($postedQuestions)) {
    $preview = [];
    foreach (range(1, $count) as $number) {
        $q = $postedQuestions[$number] ?? [];
        $preview[] = ['number' => $number, 'kind' => $q['kind'] ?? 'written', 'text' => $q['text'] ?? '',
            'options' => $q['options'] ?? [], 'answer' => $q['answer'] ?? '', 'points' => $q['points'] ?? '',
            'correct' => $q['correct'] ?? [], 'sourcePage' => $q['source_page'] ?? 0,
            'imageRefs' => $q['image_refs'] ?? [], 'reviewNotes' => $draft['questions'][$number-1]['reviewNotes'] ?? []];
    }
    }
}
?>
<!doctype html>
<html lang="tr">
<head><link rel="icon" type="image/png" href="/bmu/assets/selcuk-logo.png?v=1">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Sınav kâğıdını ayrıştır</title>
  <link rel="stylesheet" href="../assets/dean.css">
  <link rel="stylesheet" href="../assets/teacher.css">
  <link rel="stylesheet" href="../assets/teacher-workspace.css?v=1">
  <link rel="stylesheet" href="../assets/question-ai.css?v=1">
  <script src="/bmu/assets/form-validation.js?v=4" defer></script>
</head>
<body class="teacher-screen">
<main class="question-ai-page">
  <div class="question-ai-heading">
    <div><h1>Sınav kâğıdını ayrıştır</h1><p><?=aiH($exam['name'])?> · <?=aiH($exam['format'] === 'test' ? 'Test' : ($exam['format'] === 'mixed' ? 'Karma' : 'Klasik'))?> · <?=$count?> soru</p></div>
    <a href="<?=aiH($returnUrl)?>">Sınava dön</a>
  </div>
  <p class="question-ai-intro">Gemini’nin okuduğu soru metni, seçenek, cevap ve puanları özgün belgeyle karşılaştır. Okunamayan alanlar boş bırakılır; uyarıları inceleyip onaylamadan önce elle tamamla. Testte belgede puan yazmıyorsa sınavın eşit soru puanı kullanılır.</p>
  <?php if ($error):?><div class="alert error" role="alert"><?=aiH($error)?></div><?php endif;?>
  <?php if (isset($_GET['uploaded'])):?><div class="alert">Sınav kâğıdı kaydedildi. Şimdi soruları ayrıştırabilirsin.</div><?php endif;?>
  <?php if ($locked):?><div class="alert">Bu sınavın soruları veya cevap anahtarı artık değiştirilemez.</div><?php else:?>
  <div class="question-ai-upload">
    <div><h2>Sınav kâğıdı</h2><p><?= $document ? 'Kayıtlı: '.aiH($document['original_name']) : 'PDF veya Word (.docx) · en fazla 2 MB' ?></p></div>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?=aiH($_SESSION['csrf'])?>">
      <input type="hidden" name="action" value="upload">
      <label class="question-ai-file">Dosya seç<input type="file" name="paper" accept=".pdf,.docx" required></label>
      <button type="submit">Kâğıdı kaydet</button>
    </form>
  </div>
  <?php if ($document):?>
  <form method="post" class="question-ai-extract">
    <input type="hidden" name="csrf" value="<?=aiH($_SESSION['csrf'])?>">
    <input type="hidden" name="action" value="extract">
    <label><input type="checkbox" name="ai_consent" value="yes" required> Sınav kâğıdını kişisel bilgiler açısından kontrol ettim; belgeyi Gemini'ye göndermeyi onaylıyorum.</label>
    <button type="submit">Gemini ile soruları ayrıştır</button>
    <span>Sonuç yalnız önizlemeye gelir; sen onaylayana kadar cevap anahtarı değişmez.</span>
  </form>
  <?php endif;?>
  <?php if ($preview):?>
  <?php $reviewCount=count(array_filter($preview, fn($q) => !empty($q['reviewNotes']))); if ($reviewCount):?><div class="question-ai-review-summary" role="status"><strong><?=$reviewCount?> soru kontrol istiyor.</strong> Uyarılı alanları sınav kâğıdıyla karşılaştırıp düzelt. Boş soru metni, eksik doğru şık ve eksik puan onaylanamaz.</div><?php endif;?>
  <div class="question-ai-compare">
  <form method="post" class="question-ai-preview">
    <input type="hidden" name="csrf" value="<?=aiH($_SESSION['csrf'])?>">
    <input type="hidden" name="action" value="approve">
    <input type="hidden" name="questions_json" value="">
    <div class="question-ai-preview-heading"><div><h2>Önizleme · <?=$count?> soru</h2><p>Yanlış okunan alanları düzelt. Boş kalan puanları ve doğru cevapları tamamla.</p></div><button type="submit">Onayla ve sınava aktar</button></div>
    <?php foreach ($preview as $q):$n=(int)$q['number'];$selected=$q['correct']??preg_split('/[|\/,;\s]+/',strtoupper((string)($q['answer']??'')));?>
    <fieldset class="question-ai-card <?=!empty($q['reviewNotes'])?'question-ai-card-review':''?>" data-number="<?=$n?>">
      <legend>Soru <?=$n?></legend>
      <?php if (!empty($q['reviewNotes'])):?><div class="question-ai-review-notes" role="note"><strong>Kaynak belgeyle kontrol et</strong><ul><?php foreach ($q['reviewNotes'] as $note):?><li><?=aiH($note)?></li><?php endforeach;?></ul></div><?php endif;?>
      <div class="question-ai-top">
        <label>Tür<select name="questions[<?=$n?>][kind]" <?=$exam['format']!=='mixed'?'disabled':'required'?>><?php if ($exam['format']==='mixed'):?><option value="" <?=($q['kind']??'')===''?'selected':''?>>Tür seç</option><?php endif;?><option value="test" <?=($q['kind']??'')==='test'?'selected':''?>>Test</option><option value="written" <?=($q['kind']??'')==='written'?'selected':''?>>Klasik</option></select></label>
        <?php if ($exam['format']!=='mixed'):?><input type="hidden" name="questions[<?=$n?>][kind]" value="<?=aiH($q['kind'])?>"><?php endif;?>
        <label>Azami puan<input name="questions[<?=$n?>][points]" inputmode="decimal" value="<?=aiH($q['points']??'')?>" placeholder="<?=$exam['format']==='test'?'Boşsa eşit puan':'Puan gir'?>"></label>
      </div>
      <?php if ($document['extension'] === 'pdf'):?>
      <div class="question-ai-source-line"><label>Kaynak PDF sayfası<input type="number" min="0" max="200" name="questions[<?=$n?>][source_page]" value="<?=aiH($q['sourcePage']??0)?>"></label><a class="question-ai-page-link" href="question-ai-source.php?exam=<?=$id?>&amp;document=<?=(int)$document['id']?>#page=<?=max(1,(int)($q['sourcePage']??1))?>" target="_blank" rel="noopener">Sayfayı aç</a></div>
      <?php else:?><input type="hidden" name="questions[<?=$n?>][source_page]" value="0"><?php endif;?>
      <label>Soru metni<textarea name="questions[<?=$n?>][text]" rows="3" maxlength="3500" required><?=aiH($q['text']??'')?></textarea></label>
      <?php if ($docxImages):?><div class="question-ai-image-choices"><strong>Bu sorudaki Word görselleri</strong><div><?php foreach ($docxImages as $image):?><label><input type="checkbox" name="questions[<?=$n?>][image_refs][]" value="<?=aiH($image['id'])?>" <?=in_array($image['id'],$q['imageRefs']??[],true)?'checked':''?>> <?=aiH($image['id'])?><?= $image['alt'] ? ' · '.aiH($image['alt']) : '' ?></label><?php endforeach;?></div></div><?php endif;?>
      <div class="question-ai-options"><strong>Seçenekler ve doğru cevap</strong><p class="question-ai-answer-read">Gemini’nin okuduğu cevap: <?=aiH(($q['answer']??'')?:'Belgede bulunamadı')?></p><div class="question-ai-option-grid"><?php foreach (['A','B','C','D','E'] as $letter):?><label><span><?=$letter?></span><input name="questions[<?=$n?>][options][<?=$letter?>]" value="<?=aiH($q['options'][$letter]??'')?>" maxlength="300" placeholder="Seçenek metni"><span class="question-ai-correct"><input type="checkbox" name="questions[<?=$n?>][correct][]" value="<?=$letter?>" <?=in_array($letter,$selected,true)?'checked':''?>> Doğru</span></label><?php endforeach;?></div></div>
      <label class="question-ai-written-answer">Klasik cevap / değerlendirme anahtarı (belgede varsa)<textarea name="questions[<?=$n?>][answer]" rows="2" maxlength="5000"><?=aiH(($q['kind']??'')==='written'?($q['answer']??''):'')?></textarea></label>
    </fieldset>
    <?php endforeach;?>
    <label class="question-ai-confirm"><input type="checkbox" name="confirm" value="yes" required> Soruları, cevapları ve puanları kontrol ettim.</label>
    <button type="submit" class="question-ai-bottom-save">Onayla ve sınava aktar</button>
  </form>
  <aside class="question-ai-original"><div class="question-ai-original-head"><strong>Özgün sınav kâğıdı</strong><a href="question-files.php?exam=<?=$id?>&amp;download=<?=(int)$document['id']?>">Belgeyi indir</a></div>
  <?php if ($document['extension'] === 'pdf'):?><iframe title="Özgün sınav kâğıdı" src="question-ai-source.php?exam=<?=$id?>&amp;document=<?=(int)$document['id']?>#page=1" loading="lazy"></iframe>
  <?php elseif ($docxImages):?><p>Word içindeki görselleri soru metnindeki G numaralarıyla karşılaştır.</p><div class="question-ai-gallery"><?php foreach ($docxImages as $image):?><figure><img loading="lazy" src="question-ai-source.php?exam=<?=$id?>&amp;document=<?=(int)$document['id']?>&amp;image=<?=aiH($image['id'])?>" alt="<?=aiH($image['alt'] ?: 'Word görseli '.$image['id'])?>"><figcaption><?=aiH($image['id'])?><?= $image['alt'] ? ' · '.aiH($image['alt']) : '' ?></figcaption></figure><?php endforeach;?></div>
  <?php else:?><p>Word belgesinde ayrı bir görsel bulunmadı. Metni, tabloyu ve denklemleri özgün belgeyle karşılaştır.</p><?php endif;?></aside>
  </div>
  <?php elseif ($document && $document['extraction_json']):?><p class="question-ai-approved">Bu sınav kâğıdının soru ayrıştırması öğretmen tarafından onaylandı. Soruları sınav ekranında düzenleyebilirsin.</p><?php endif;?>
  <?php endif;?>
</main>
<script src="../assets/question-ai.js?v=1" defer></script>
</body>
</html>
