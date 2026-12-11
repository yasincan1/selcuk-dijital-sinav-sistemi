<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/management/common.php';
if(!$isDean){http_response_code(403);exit('Veri görünümü yalnız yetkili dekanlık içindir.');}
$csv=implode(',',$facultyIds);
$off="SELECT o.id FROM course_offerings o JOIN course_departments cd ON cd.course_id=o.course_id JOIN departments d ON d.id=cd.department_id WHERE d.faculty_id IN ($csv)";
$ex="SELECT id FROM exams WHERE offering_id IN ($off)";
$batch="SELECT id FROM import_batches WHERE offering_id IN ($off)";
$rowIds="SELECT id FROM import_rows WHERE batch_id IN ($batch)";
$scopeWhere=[
 'teachers'=>"directory_status='active' AND id IN (SELECT a.teacher_id FROM user_accounts a JOIN account_faculty_scope fs ON fs.account_id=a.id WHERE fs.faculty_id IN ($csv))",
 'students'=>"id IN (SELECT student_id FROM enrollments WHERE offering_id IN ($off))",
 'courses'=>"id IN (SELECT cd.course_id FROM course_departments cd JOIN departments d ON d.id=cd.department_id WHERE d.faculty_id IN ($csv))",
 'academic_terms'=>"id IN (SELECT term_id FROM faculty_terms WHERE faculty_id IN ($csv))",
 'course_offerings'=>"id IN ($off)",'enrollments'=>"offering_id IN ($off)",'exams'=>"id IN ($ex)",'exam_questions'=>"exam_id IN ($ex)",'exam_results'=>"exam_id IN ($ex)",'question_scores'=>"exam_id IN ($ex)",'result_totals'=>"exam_id IN ($ex)",'import_batches'=>"id IN ($batch)",'import_rows'=>"batch_id IN ($batch)",'import_row_scores'=>"row_id IN ($rowIds)",'offering_exam_requirements'=>"offering_id IN ($off)"];


function escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$labels = [
    'teachers' => 'Hocalar', 'students' => 'Öğrenciler', 'courses' => 'Dersler',
    'academic_terms' => 'Akademik dönemler', 'course_offerings' => 'Açılan dersler',
    'enrollments' => 'Öğrenci ders kayıtları', 'exams' => 'Sınavlar',
    'exam_questions' => 'Sorular', 'exam_results' => 'Sınav sonuçları',
    'question_scores' => 'Soru puanları', 'result_totals' => 'Toplam notlar',
    'import_batches' => 'Dosya yüklemeleri', 'import_rows' => 'Eşleştirme kayıtları',
    'import_row_scores' => 'Dosyadan gelen puanlar',
    'offering_exam_requirements' => 'Varsayılan vize/final varlık kontrolü',
];
$columns = [
    'teachers' => 'id, name, email, created_at',
];
$selected = $_GET['table'] ?? 'students';
if (!is_string($selected) || !isset($labels[$selected])) {
    http_response_code(400);
    exit('Geçersiz tablo seçimi.');
}
$page = max(1, (int) ($_GET['page'] ?? 1));
$counts = [];
$rows = [];
$fields = [];
$error = null;
try {
    $db = database();
    foreach ($labels as $table => $label) {
        $counts[$table] = (int) $db->query("SELECT COUNT(*) FROM `$table`" . (' WHERE '.($scopeWhere[$table]??'1=0')))->fetch_row()[0];
    }
    $pages = max(1, (int) ceil($counts[$selected] / 50));
    $page = min($page, $pages);
    $offset = ($page - 1) * 50;
    $projection = $columns[$selected] ?? '*';
    $where = ' WHERE '.($scopeWhere[$selected]??'1=0');
    $result = $db->query("SELECT $projection FROM `$selected`$where ORDER BY 1 LIMIT 50 OFFSET $offset");
    $fields = $result->fetch_fields();
    $rows = $result->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $exception) {
    http_response_code(503);
    error_log($exception->getMessage());
    $error = 'Veritabanına ulaşılamadı. XAMPP MySQL hizmetini ve config/database.php bağlantı ayarlarını kontrol et.';
}
?>
<!doctype html>
<html lang="tr">
<head><link rel="icon" type="image/png" href="/bmu/assets/selcuk-logo.png?v=1">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Veritabanı · Üniversite Sınav Sistemi</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f3f5fa;color:#17233b;font:15px/1.5 system-ui,sans-serif}header{background:#17233b;color:white;padding:28px 5vw}header small{color:#b8c5df}h1{margin:5px 0;font-size:28px}main{max-width:1500px;margin:auto;padding:28px 5vw}.stats{display:flex;gap:16px;flex-wrap:wrap;margin-bottom:24px}.stat{background:white;border:1px solid #dfe5ef;border-radius:12px;padding:18px 24px;min-width:150px}.stat strong{display:block;font-size:28px}.layout{display:grid;grid-template-columns:240px minmax(0,1fr);gap:24px}nav{display:flex;flex-direction:column;gap:5px}nav a{color:#40516c;text-decoration:none;padding:10px 12px;border-radius:8px;display:flex;justify-content:space-between}nav a:hover{background:#e5eaf4}nav a.active{background:#244bc4;color:white}nav span{font-size:12px;opacity:.8}.panel{background:white;border:1px solid #dfe5ef;border-radius:12px;overflow:hidden}.title{padding:20px 24px;border-bottom:1px solid #e7ebf2}h2{margin:0;font-size:20px}.muted{color:#687891;font-size:13px}.scroll{overflow:auto}table{border-collapse:collapse;width:100%;white-space:nowrap;font-size:13px}th,td{text-align:left;padding:12px 16px;border-bottom:1px solid #e9edf4}th{background:#f8faff;color:#53637b}tr.review td{background:#fff3ce}tr.unmatched td{background:#ffe9e9}tr.exact td{background:#edf9f1}.badge{padding:3px 8px;border-radius:6px;background:#e7edf8}.empty,.error{padding:24px}.error{background:#ffe9e9;border-radius:10px}.pager{display:flex;justify-content:space-between;padding:16px 24px}.pager a{color:#244bc4}footer{margin-top:20px;color:#687891;font-size:13px}@media(max-width:800px){.layout{grid-template-columns:1fr}nav{flex-direction:row;overflow:auto}nav a{white-space:nowrap;gap:10px}main{padding:20px}header{padding:24px 20px}}
    </style>
<script src="/bmu/assets/form-validation.js?v=1" defer></script></head>
<body>
<header><small>ÜNİVERSİTE SINAV SİSTEMİ</small><h1>Veritabanı görünümü</h1><small>universite_sinav · Yapay örnek veriler</small></header>
<main>
<?php if ($error !== null): ?>
    <div class="error"><?= escape($error) ?></div>
<?php else: ?>
    <section class="stats">
        <?php foreach (['teachers', 'students', 'courses', 'exams'] as $table): ?>
        <div class="stat"><strong><?= $counts[$table] ?></strong><?= escape($labels[$table]) ?></div>
        <?php endforeach; ?>
    </section>
    <div class="layout">
        <nav aria-label="Veritabanı tabloları">
            <?php foreach ($labels as $table => $label): ?>
            <a class="<?= $selected === $table ? 'active' : '' ?>" href="?table=<?= escape($table) ?>" <?= $selected === $table ? 'aria-current="page"' : '' ?>><?= escape($label) ?><span><?= $counts[$table] ?></span></a>
            <?php endforeach; ?>
        </nav>
        <section class="panel">
            <div class="title"><h2><?= escape($labels[$selected]) ?></h2><div class="muted"><?= escape($selected) ?> · <?= $counts[$selected] ?> kayıt</div></div>
            <?php if (!$rows): ?><div class="empty">Bu tabloda henüz kayıt yok.</div><?php else: ?>
            <div class="scroll"><table><thead><tr>
                <?php foreach ($fields as $field): ?><th scope="col"><?= escape($field->name) ?></th><?php endforeach; ?>
            </tr></thead><tbody>
                <?php foreach ($rows as $row): ?>
                <tr class="<?= escape(in_array($row['match_status'] ?? '', ['review', 'unmatched', 'exact'], true) ? $row['match_status'] : '') ?>">
                    <?php foreach ($row as $key => $value): ?><td><?php if ($value === null): ?><span class="muted">—</span><?php elseif ($key === 'match_status'): ?><span class="badge"><?= escape(['exact'=>'Kesin eşleşme','review'=>'Hoca kontrolü','unmatched'=>'Eşleşmedi','manual'=>'Elle eşleştirildi','pending'=>'Bekliyor','rejected'=>'Reddedildi'][$value] ?? $value) ?></span><?php else: ?><?= escape($value) ?><?php endif; ?></td><?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody></table></div>
            <?php endif; ?>
            <div class="pager">
                <span>Sayfa <?= $page ?> / <?= $pages ?></span>
                <div><?php if ($page > 1): ?><a href="?table=<?= escape($selected) ?>&amp;page=<?= $page-1 ?>">Önceki</a> <?php endif; ?><?php if ($page < $pages): ?><a href="?table=<?= escape($selected) ?>&amp;page=<?= $page+1 ?>">Sonraki</a><?php endif; ?></div>
            </div>
        </section>
    </div>
    <footer>Sarı: hoca kontrolü gerekli · Kırmızı: eşleşme yok · Yeşil: kesin eşleşme. Bu ekran yerel geliştirme içindir; hosting öncesinde giriş ve yetki kontrolü eklenecek.</footer>
<?php endif; ?>
</main>
</body>
</html>
