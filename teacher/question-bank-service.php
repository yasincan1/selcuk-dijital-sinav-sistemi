<?php
declare(strict_types=1);
require_once __DIR__.'/history-service.php';

function bankQuestionSlots(mysqli $db,int $courseId,int $actor):array{
 $sql="SELECT e.id exam_id,e.format,e.exam_type,e.status,t.academic_year,t.semester,o.section,
  q.question_number,
  COALESCE(d.question_type,IF(e.format='test','test','written')) question_type,
  COALESCE(d.prompt,'') prompt,
  b.item_id
  FROM exams e JOIN course_offerings o ON o.id=e.offering_id
  JOIN academic_terms t ON t.id=o.term_id
  JOIN account_course_access ac ON ac.offering_id=o.id AND ac.account_id=?
  LEFT JOIN exam_questions q ON q.exam_id=e.id
  LEFT JOIN question_details d ON d.question_id=q.id
  LEFT JOIN question_bank_uses b ON b.exam_id=e.id AND b.question_number=q.question_number
  WHERE o.course_id=? AND e.format<>'test' AND q.id IS NOT NULL
  ORDER BY t.academic_year DESC,t.semester DESC,e.id DESC,q.question_number";
 $rows=testQuery($db,$sql,[$actor,$courseId])->get_result()->fetch_all(MYSQLI_ASSOC);
 // Pure test exams store the question count in test_exam_settings instead of exam_questions.
 $testExams=testQuery($db,"SELECT e.id exam_id,e.format,e.exam_type,e.status,t.academic_year,t.semester,o.section,s.question_count FROM exams e JOIN test_exam_settings s ON s.exam_id=e.id JOIN course_offerings o ON o.id=e.offering_id JOIN academic_terms t ON t.id=o.term_id JOIN account_course_access ac ON ac.offering_id=o.id AND ac.account_id=? WHERE o.course_id=? AND e.format='test' ORDER BY t.academic_year DESC,e.id DESC",[$actor,$courseId])->get_result()->fetch_all(MYSQLI_ASSOC);
 foreach($testExams as $e){$links=testQuery($db,'SELECT question_number,item_id FROM question_bank_uses WHERE exam_id=?',[$e['exam_id']])->get_result()->fetch_all(MYSQLI_ASSOC);$byNumber=array_column($links,'item_id','question_number');for($n=1;$n<=(int)$e['question_count'];$n++)$rows[]=$e+['question_number'=>$n,'question_type'=>'test','prompt'=>'','item_id'=>$byNumber[$n]??null];}
 usort($rows,fn($a,$b)=>((int)$b['exam_id']<=>(int)$a['exam_id'])?:((int)$a['question_number']<=>(int)$b['question_number']));return $rows;
}

function bankPublishedQuestionStats(mysqli $db,int $examId,int $number):array{
 $exam=testQuery($db,"SELECT format,status FROM exams WHERE id=?",[$examId])->get_result()->fetch_assoc();
 if(!$exam||$exam['status']!=='published')return ['n'=>0,'rate'=>null,'mean'=>null,'max'=>null,'full'=>0,'zero'=>0,'reason'=>'Henüz yayımlanmadı'];
 $analysisId=0;
 if($exam['format']==='test'){
  $source=testQuery($db,'SELECT p.source_analysis_id FROM published_result_totals p JOIN exam_results r ON r.id=p.result_id WHERE r.exam_id=? AND p.source_analysis_id IS NOT NULL ORDER BY p.published_at DESC,p.result_id DESC LIMIT 1',[$examId])->get_result()->fetch_assoc();
  if(!$source)return ['n'=>0,'rate'=>null,'mean'=>null,'max'=>null,'full'=>0,'zero'=>0,'reason'=>'Yayımlanmış soru sonucu yok'];$analysisId=(int)$source['source_analysis_id'];
 }
 $assessment=historicalAssessment($db,$examId,$analysisId);
 if(!$assessment)return ['n'=>0,'rate'=>null,'mean'=>null,'max'=>null,'full'=>0,'zero'=>0,'reason'=>'Sabit analiz kaydı yok'];
 $index=null;$question=null;foreach($assessment['questions'] as $i=>$q)if((int)$q['number']===$number){$index=$i;$question=$q;break;}
 if($index===null||!$question||($question['cancelled']??false))return ['n'=>0,'rate'=>null,'mean'=>null,'max'=>null,'full'=>0,'zero'=>0,'reason'=>'Soru bulunamadı veya iptal edildi'];
 $max=(float)$question['max'];if($max<=0)return ['n'=>0,'rate'=>null,'mean'=>null,'max'=>null,'full'=>0,'zero'=>0,'reason'=>'Azami puan yok'];
 $published=testQuery($db,'SELECT r.student_id FROM published_result_totals p JOIN exam_results r ON r.id=p.result_id WHERE r.exam_id=?'.($analysisId?' AND p.source_analysis_id=?':''),$analysisId?[$examId,$analysisId]:[$examId])->get_result()->fetch_all(MYSQLI_ASSOC);
 $allowed=array_fill_keys(array_map('intval',array_column($published,'student_id')),true);$n=0;$sum=0;$full=0;$zero=0;
 foreach($assessment['records'] as $r){if(!isset($allowed[(int)$r['student_id']])||!array_key_exists($index,$r['points']??[]))continue;$v=(float)$r['points'][$index];$n++;$sum+=$v;if(abs($v-$max)<0.005)$full++;if(abs($v)<0.005)$zero++;}
 return ['n'=>$n,'rate'=>$n?round(100*$sum/($n*$max),1):null,'mean'=>$n?round($sum/$n,2):null,'max'=>$max,'full'=>$full,'zero'=>$zero,'reason'=>$n?'':'Soru bazlı yayımlanmış puan yok'];
}

function bankItemHistory(mysqli $db,int $itemId):array{
 $rows=testQuery($db,"SELECT u.exam_id,u.question_number,e.exam_type,e.format,e.status,t.academic_year,t.semester,o.section FROM question_bank_uses u JOIN exams e ON e.id=u.exam_id JOIN course_offerings o ON o.id=e.offering_id JOIN academic_terms t ON t.id=o.term_id WHERE u.item_id=? ORDER BY t.academic_year DESC,e.id DESC",[$itemId])->get_result()->fetch_all(MYSQLI_ASSOC);
 foreach($rows as &$row)$row['stats']=bankPublishedQuestionStats($db,(int)$row['exam_id'],(int)$row['question_number']);unset($row);return $rows;
}

function bankAuthorizedItemHistory(mysqli $db,int $itemId,int $courseId,int $actor):array{
 $allowed=testQuery($db,'SELECT i.id FROM question_bank_items i WHERE i.id=? AND i.course_id=? AND EXISTS(SELECT 1 FROM course_offerings o JOIN account_course_access a ON a.offering_id=o.id WHERE o.course_id=i.course_id AND a.account_id=?)',[$itemId,$courseId,$actor])->get_result()->fetch_assoc();
 if(!$allowed)throw new DomainException('Bu banka sorusuna erişim yetkin yok.');
 $rows=testQuery($db,'SELECT u.exam_id,u.question_number,e.exam_type,e.format,e.status,t.academic_year,t.semester,o.section FROM question_bank_uses u JOIN exams e ON e.id=u.exam_id JOIN course_offerings o ON o.id=e.offering_id JOIN academic_terms t ON t.id=o.term_id JOIN account_course_access a ON a.offering_id=o.id AND a.account_id=? WHERE u.item_id=? AND o.course_id=? ORDER BY t.academic_year DESC,e.id DESC',[$actor,$itemId,$courseId])->get_result()->fetch_all(MYSQLI_ASSOC);
 foreach($rows as &$row)$row['stats']=bankPublishedQuestionStats($db,(int)$row['exam_id'],(int)$row['question_number']);unset($row);return $rows;
}

function bankContainsStudentIdentity(mysqli $db,string $text):bool{
 if(preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/iu',$text))return true;
 preg_match_all('/(?<!\d)\d{6,12}(?!\d)/u',$text,$matches);
 foreach(array_unique($matches[0]) as $number)if(testQuery($db,'SELECT id FROM students WHERE student_number=? LIMIT 1',[$number])->get_result()->num_rows)return true;
 foreach(testQuery($db,'SELECT name FROM students')->get_result() as $student){$name=trim((string)$student['name']);if(mb_strlen($name)>=6&&mb_stripos($text,$name)!==false)return true;}
 return false;
}
