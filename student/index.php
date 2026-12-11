<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/session.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/grading.php';
if (($_SESSION['role'] ?? null) !== 'student' || empty($_SESSION['student_id'])) { header('Location: ../'); exit; }
function h($value): string { return htmlspecialchars((string)$value,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8'); }
function numberLabel($value): string { return rtrim(rtrim(number_format((float)$value,2,',',''),'0'),','); }
try {
    $db = database();
    $id = (int)$_SESSION['student_id'];
    $statement = $db->prepare('SELECT s.name,s.student_number,p.faculty,p.department,p.class_year,p.email,t.name AS advisor FROM students s LEFT JOIN student_profiles p ON p.student_id=s.id LEFT JOIN teachers t ON t.id=p.advisor_id WHERE s.id=?');
    $statement->bind_param('i',$id); $statement->execute();
    $student = $statement->get_result()->fetch_assoc();
    if (!$student) { session_destroy(); header('Location: ../'); exit; }
    $statement = $db->prepare("SELECT o.id,c.code,c.name,t.academic_year,t.semester,cd.credits,eg.letter_grade,eg.grade_point,eg.exempt,e.exam_type,r.id result_id,r.status,rt.total_points FROM enrollments en JOIN course_offerings o ON o.id=en.offering_id JOIN courses c ON c.id=o.course_id JOIN academic_terms t ON t.id=o.term_id LEFT JOIN course_credit_details cd ON cd.course_id=c.id LEFT JOIN enrollment_grades eg ON eg.enrollment_id=en.id LEFT JOIN exams e ON e.offering_id=o.id LEFT JOIN exam_results r ON r.exam_id=e.id AND r.student_id=en.student_id LEFT JOIN result_totals rt ON rt.id=r.id WHERE en.student_id=? ORDER BY t.academic_year DESC,t.semester,c.code");
    $statement->bind_param('i',$id); $statement->execute();
    $terms = []; $approvedCount = 0;
    foreach ($statement->get_result() as $row) {
        $term = $row['academic_year'].' '.(['fall'=>'GÜZ','spring'=>'BAHAR','summer'=>'YAZ'][$row['semester']]).' YARIYILI';
        if (!isset($terms[$term][$row['id']])) { $terms[$term][$row['id']] = ['code'=>$row['code'],'name'=>$row['name'],'year'=>substr($row['academic_year'],5,4),'credits'=>$row['credits'],'letter'=>$row['letter_grade'],'point'=>$row['grade_point'],'exempt'=>$row['exempt'],'grades'=>[],'results'=>[]]; }
        if ($row['exam_type']) {
            $terms[$term][$row['id']]['grades'][$row['exam_type']] = $row['status']==='approved' ? $row['total_points'] : null;
            if ($row['status']==='approved') {$approvedCount++;$terms[$term][$row['id']]['results'][$row['exam_type']]=(int)$row['result_id'];}
        }
    }
    foreach ($terms as &$courses) {
        foreach ($courses as &$course) {
            if ($course['letter'] === 'F') { $course['point']=0; continue; }
            if (isset($course['grades']['midterm']) && (isset($course['grades']['final']) || isset($course['grades']['resit']))) {
                $grade=courseGrade((float)$course['grades']['midterm'],(float)($course['grades']['final'] ?? 0),isset($course['grades']['resit'])?(float)$course['grades']['resit']:null);
                $course['letter']=$grade['letter']; $course['point']=$grade['point'];
            } else { $course['letter']=null; $course['point']=null; }
        }
        unset($course);
    }
    unset($courses);
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage()); http_response_code(503); exit('Not bilgilerine şu anda ulaşılamıyor. Lütfen daha sonra tekrar dene.');
}
?>
<!doctype html><html lang="tr"><head><link rel="icon" type="image/png" href="/bmu/assets/selcuk-logo.png?v=1"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Notlarım · Selçuk Üniversitesi</title><link rel="stylesheet" href="../assets/student.css?v=3"><script src="/bmu/assets/form-validation.js?v=1" defer></script></head><body>
<header><a class="brand" href="./"><img src="../assets/selcuk-logo.png" alt="Selçuk Üniversitesi logosu"><div><strong>SELÇUK ÜNİVERSİTESİ</strong><small>Öğrenci sınav portalı</small></div></a><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><button>Çıkış yap ↗</button></form></header>
<main><div class="page-title">ANASAYFA</div>
<div class="home-layout"><section class="student-information"><div class="portrait" aria-label="Öğrenci fotoğrafı eklenmedi"><svg viewBox="0 0 100 120" aria-hidden="true"><circle cx="50" cy="38" r="22"/><path d="M12 110V95a38 38 0 0 1 76 0v15z"/></svg><small>Fotoğraf yok</small></div><table class="profile-table"><tbody>
<?php foreach (['Öğrenci No.'=>$student['student_number'],'Adı Soyadı'=>$student['name'],'Fakülte'=>$student['faculty'],'Bölüm'=>$student['department'],'Danışman'=>$student['advisor'],'Sınıf'=> $student['class_year'] ? $student['class_year'].'. Sınıf' : null,'E-posta'=>$student['email']] as $label=>$value): ?><tr><th><?= h($label) ?>:</th><td><?= h($value ?? 'Tanımlanmadı') ?></td></tr><?php endforeach; ?>
</tbody></table></section><aside class="announcements"><h2>DUYURU</h2><div class="announcement yellow"><strong>Sınav sonuçları</strong><p>Onaylanan sınav notlarını aşağıdaki dönem tablolarından takip edebilirsin.</p></div><div class="announcement blue"><strong>Not hesaplama bilgisi</strong><p>Vize %40, final %60 olarak hesaplanır. Bütünleme notu varsa final yerine kullanılır.</p></div><div class="announcement green"><strong>Öğrenci işlemleri</strong><p>Not itirazı ve kayıt bilgilerin için öğrenci işleri birimiyle görüşebilirsin.</p></div></aside></div>
<div class="page-title grades-title">NOT BİLGİLERİ</div>
<div class="info-banner">Bu sayfadaki bilgiler, bilgilendirme amaçlıdır.</div>
<?php foreach ($terms as $term=>$courses): ?>
<?php
$weighted = 0; $credits = 0; $complete = true;
foreach ($courses as $course) {
    if ($course['exempt']) continue;
    if ($course['point'] === null || $course['credits'] === null) { $complete = false; continue; }
    $weighted += (float)$course['point'] * (float)$course['credits'];
    $credits += (float)$course['credits'];
}
?>
<section class="transcript"><div class="term-heading"><?= h($term) ?></div><div class="table-wrap"><table><thead><tr><th>Ders Kodu</th><th>Yıl</th><th>Ders Adı</th><th>Kredi</th><th>Katsayı</th><th>Muaf</th><th>Ara Sınav 1</th><th>Ara Sınav 2</th><th>Genel Sınav</th><th>Bütünleme</th><th>Tek Ders</th><th>Harf</th></tr></thead><tbody>
<?php foreach ($courses as $course): ?><tr class="<?= in_array($course['letter'], ['FF','F'], true) ? 'failed' : '' ?>"><td><?= h($course['code']) ?></td><td><?= h($course['year']) ?></td><td class="course-name"><?= h(mb_strtoupper(str_replace(['i','ı'],['İ','I'],$course['name']),'UTF-8')) ?><small style="display:block;margin-top:8px"><?php foreach($course['results'] as $type=>$rid):?><a style="margin-right:12px" href="result.php?id=<?=$rid?>"><?=h(['midterm'=>'Vize','final'=>'Final','resit'=>'Büt'][$type])?> ayrıntısı</a><?php endforeach;?></small></td><td><?= $course['credits'] !== null ? h(numberLabel($course['credits'])) : '' ?></td><td><?= $course['point'] !== null ? h(numberLabel($course['point'])) : '' ?></td><td><?= $course['exempt'] ? 'Evet' : '' ?></td><td><?= isset($course['grades']['midterm']) ? h(numberLabel($course['grades']['midterm'])) : '' ?></td><td></td><td><?= isset($course['grades']['final']) ? h(numberLabel($course['grades']['final'])) : '' ?></td><td><?= isset($course['grades']['resit']) ? h(numberLabel($course['grades']['resit'])) : '' ?></td><td></td><td><?= h($course['letter'] ?? '') ?></td></tr><?php endforeach; ?>
</tbody><tfoot><tr><td colspan="12"><?= h($term) ?>: <strong><?= $complete && $credits > 0 ? h(number_format($weighted/$credits,2,',','')) : 'Henüz kesinleşmedi' ?></strong></td></tr></tfoot></table></div></section>
<?php endforeach; ?>
<?php if (!$terms): ?><p>Henüz kayıtlı dersin bulunmuyor.</p><?php endif; ?><p class="note">Boş sınav alanları henüz açıklanmayan veya planlanmayan sınavları gösterir. Ara Sınav 2 ve Tek Ders alanları henüz kullanılmıyor. Dönem ortalaması tüm ders sonuçları kesinleştiğinde, kredi ağırlıklı hesaplanır. Başarı notu en yakın tam sayıya yuvarlanır. F devamsızlığı, FF not başarısızlığını gösterir. Kayıtlar yapay örnektir.</p></main><footer>Selçuk Üniversitesi · Dijital Sınav Sistemi</footer></body></html>
