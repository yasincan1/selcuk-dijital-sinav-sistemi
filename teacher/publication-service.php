<?php
 declare(strict_types=1);
 require_once __DIR__.'/test-functions.php';
 require_once __DIR__.'/history-service.php';
 require_once dirname(__DIR__).'/config/dean-rules.php';
 function publicationContext(mysqli $db,int $examId,int $analysisId,int $actor,bool $lock=false):array{
  if($analysisId){$a=testQuery($db,'SELECT * FROM test_analyses WHERE id=?',[$analysisId])->get_result()->fetch_assoc();if(!$a)throw new DomainException('Analiz bulunamadı.');$examId=(int)$a['exam_id'];}
  else $a=null;
  $exam=testQuery($db,'SELECT e.*,o.status offering_status,tm.status term_status,c.name,t.academic_year FROM exams e JOIN course_offerings o ON o.id=e.offering_id JOIN courses c ON c.id=o.course_id JOIN academic_terms t ON t.id=o.term_id JOIN offering_term_status tm ON tm.offering_id=o.id WHERE e.id=? AND EXISTS(SELECT 1 FROM account_course_access ac WHERE ac.offering_id=o.id AND ac.account_id=?)'.($lock?' FOR UPDATE':''),[$examId,$actor])->get_result()->fetch_assoc();
  if(!$exam)throw new DomainException('Sınava erişim yetkin yok.');
  if($a&&$exam['format']!=='test')throw new DomainException('Analiz biçimi bu sınavla uyumlu değil.');
  if(!$a&&$exam['format']==='test')throw new DomainException('Test sınavı için yayınlanacak analiz raporunu seç.');
  if($lock&&$a)$a=testQuery($db,'SELECT * FROM test_analyses WHERE id=? FOR UPDATE',[$analysisId])->get_result()->fetch_assoc();
  return ['exam'=>$exam,'analysis'=>$a];
 }
 function publicationPreview(mysqli $db,array $context):array{
  $e=$context['exam'];$a=$context['analysis'];$ready=[];$excluded=[];
  $students=array_column(testQuery($db,'SELECT s.id,s.name,s.student_number FROM enrollments en JOIN students s ON s.id=en.student_id WHERE en.offering_id=?',[$e['offering_id']])->get_result()->fetch_all(MYSQLI_ASSOC),null,'id');
  $results=array_column(testQuery($db,'SELECT * FROM exam_results WHERE exam_id=?',[$e['id']])->get_result()->fetch_all(MYSQLI_ASSOC),null,'student_id');
  if($a){
   $key=json_decode($a['key_json'],true);$roster=json_decode($a['roster_json'],true);$numbers=array_map('strval',array_column($roster,'number'));
   if(!is_array($key)||count($key)!==(int)$a['question_count']||!validTestKey($key))throw new DomainException('Analizin cevap anahtarı geçersiz.');
   $rows=testQuery($db,'SELECT * FROM test_analysis_rows WHERE analysis_id=? ORDER BY id',[$a['id']])->get_result()->fetch_all(MYSQLI_ASSOC);$counts=[];foreach($rows as $r)if($r['matched_student_id'])$counts[$r['matched_student_id']]=($counts[$r['matched_student_id']]??0)+1;
   foreach($rows as $r){$sid=(int)$r['matched_student_id'];$reason=null;$answers=json_decode($r['answers_json'],true);$rowKey=analysisRowKey($a,$r);
    if(!$rowKey)$reason='Kitapçık eksik veya tanımsız.';
    elseif(doublePending($a,$r))$reason='Çift işaretler öğretmen incelemesi bekliyor.';
    elseif(!in_array($r['match_status'],['exact','manual'],true)||!isset($students[$sid]))$reason='Eşleşmesi kesinleşmedi veya öğrenci derse kayıtlı değil.';
    elseif(!in_array((string)$students[$sid]['student_number'],$numbers,true))$reason='Öğrenci analiz sınıf listesinde değil.';
    elseif(($counts[$sid]??0)!==1)$reason='Aynı öğrenciye ait birden fazla satır var.';
    elseif(($results[$sid]['status']??'')==='approved')$reason='Bu öğrencinin sınav notu zaten yayınlanmış; üzerine yazılmaz.';
    elseif(!is_array($answers)||count($answers)!==count($key)||!validStudentAnswers($answers))$reason='Cevaplar eksik veya geçersiz.';
    if($reason){$excluded[]=['label'=>$r['student_number'].' '.$r['student_name'],'reason'=>$reason];continue;}
    $base=testScore($answers,$rowKey,json_decode($a['cancelled_json']??'[]',true),$a['cancellation_policy']??'full')['score'];$bonus=bonusTotal((float)$base,$r['bonus_points']??0);$score=$bonus['score'];$ready[]=['student_id'=>$sid,'student'=>$students[$sid],'score'=>$score,'base_score'=>$bonus['base_score'],'bonus_points'=>$bonus['bonus_points'],'bonus_applied'=>$bonus['bonus_applied'],'bonus_reason'=>$r['bonus_reason']??'','result_id'=>$results[$sid]['id']??null,'row_id'=>$r['id'],'fingerprint'=>hash('sha256',json_encode($r))];
   }
  }else{
   $questions=testQuery($db,'SELECT id,max_points FROM exam_questions WHERE exam_id=? ORDER BY id',[$e['id']])->get_result()->fetch_all(MYSQLI_ASSOC);$max=array_column($questions,'max_points','id');$valid=$questions&&abs(array_sum($max)-100)<.00001;
   foreach($students as $sid=>$s){$r=$results[$sid]??null;$reason=null;$points=$r?array_column(testQuery($db,'SELECT question_id,points FROM question_scores WHERE result_id=? ORDER BY question_id',[$r['id']])->get_result()->fetch_all(MYSQLI_ASSOC),'points','question_id'):[];
    if(!$valid)$reason='Soru puanlarının toplamı 100 değil.';elseif(!$r)$reason='Not girişi yapılmadı.';elseif($r['status']==='approved')$reason='Not zaten yayınlanmış.';elseif(($r['total_only_points']??null)===null&&(count($points)!==count($max)||array_diff_key($max,$points)))$reason='Soru puanları tamamlanmadı.';else foreach($points as $qid=>$p)if(!is_numeric($p)||(float)$p<0||(float)$p>(float)($max[$qid]??-1)){$reason='Geçersiz soru puanı.';break;}
    if($reason){$excluded[]=['label'=>$s['student_number'].' '.$s['name'],'reason'=>$reason];continue;}
    $ready[]=['student_id'=>$sid,'student'=>$s,'score'=>bonusTotal((float)($r['total_only_points']??array_sum($points)),$r['bonus_points']??0)['score'],'base_score'=>round(($r['total_only_points']??array_sum($points)),2),'bonus_points'=>(float)($r['bonus_points']??0),'bonus_applied'=>bonusTotal((float)($r['total_only_points']??array_sum($points)),$r['bonus_points']??0)['bonus_applied'],'bonus_reason'=>$r['bonus_reason']??'','result_id'=>$r['id'],'row_id'=>null,'fingerprint'=>hash('sha256',json_encode([$r,$points,$max]))];
   }
  }
  return ['ready'=>$ready,'excluded'=>$excluded,'digest'=>hash('sha256',json_encode([$e,$a,$ready,$excluded]))];
 }
 function publishGrades(mysqli $db,int $examId,int $analysisId,int $actor,string $digest):int{
  $db->begin_transaction();try{
   $context=publicationContext($db,$examId,$analysisId,$actor,true);$e=$context['exam'];
   if($e['offering_status']!=='active'||$e['term_status']!=='open')throw new DomainException('Kapalı/arşiv dönemde not yayınlanamaz.');
   $preview=publicationPreview($db,$context);
   if(!hash_equals($preview['digest'],$digest))throw new DomainException('Önizlemeden sonra sonuçlar değişti. Güncel listeyi kontrol edip tekrar onayla.');
   if(!$preview['ready'])throw new DomainException('Yayınlanabilecek yeni sonuç bulunmuyor.');
   offeringRules($db,(int)$e['offering_id'],true);
   foreach($preview['ready'] as $r){$rid=$r['result_id'];if(!$rid){testQuery($db,"INSERT INTO exam_results(exam_id,offering_id,student_id,status) VALUES (?,?,?,'approved')",[$e['id'],$e['offering_id'],$r['student_id']]);$rid=$db->insert_id;testQuery($db,'UPDATE exam_results SET bonus_points=?,bonus_reason=? WHERE id=?',[$r['bonus_points']??0,$r['bonus_reason']??'',$rid]);}else testQuery($db,"UPDATE exam_results SET status='approved' WHERE id=? AND status<>'approved'",[$rid]);
    testQuery($db,'INSERT INTO published_result_totals(result_id,total_points,published_by,source_analysis_id,source_row_id) VALUES (?,?,?,?,?)',[$rid,$r['score'],$actor,$context['analysis']['id']??null,$r['row_id']]);
    testQuery($db,'INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,after_json,reason) VALUES (?,?,?,?,?,?,?)',[$actor,'publish_grade','exam_result',$rid,json_encode(['status'=>'unpublished']),json_encode(['exam_id'=>$e['id'],'student_id'=>$r['student_id'],'score'=>$r['score'],'base_score'=>$r['base_score'],'bonus_points'=>$r['bonus_points'],'bonus_applied'=>$r['bonus_applied'],'analysis_id'=>$context['analysis']['id']??null]),'Öğretmen sonuç önizlemesini onaylayarak notu yayınladı.']);
   }
   testQuery($db,"UPDATE exams SET status='published' WHERE id=?",[$e['id']]);freezeAssessment($db,(int)$e['id'],(int)($context['analysis']['id']??0),$actor,'Öğretmenin açık not yayınlama onayı',true);$db->commit();return count($preview['ready']);
  }catch(Throwable $error){$db->rollback();throw $error;}
 }