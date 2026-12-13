<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/session.php';
require_once dirname(__DIR__).'/config/database.php';
require_once dirname(__DIR__).'/teacher/test-functions.php';
function logScope(mysqli $db,int $actor):array{
 $account=testQuery($db,'SELECT role FROM user_accounts WHERE id=?',[$actor])->get_result()->fetch_assoc();if(!$account||!in_array($account['role'],['dean','teacher'],true))throw new DomainException('Kayıtlara erişim yetkin yok.');
 $faculty=array_map('intval',array_column(testQuery($db,'SELECT faculty_id FROM account_faculties WHERE account_id=?',[$actor])->get_result()->fetch_all(MYSQLI_ASSOC),'faculty_id'));
 $departments=array_map('intval',array_column(testQuery($db,'SELECT department_id FROM department_chairs WHERE account_id=?',[$actor])->get_result()->fetch_all(MYSQLI_ASSOC),'department_id'));
 if($account['role']==='dean'&&!$faculty)throw new DomainException('Fakülte yetkisi yok.');
 $own='l.actor_id='.$actor;
 if($account['role']==='dean'){$ids=implode(',',$faculty);$course="EXISTS(SELECT 1 FROM course_departments cd JOIN departments d ON d.id=cd.department_id WHERE cd.course_id=o.course_id AND d.faculty_id IN ($ids))";$scope='l.faculty_id IN ('.$ids.')';}
 elseif($departments){$ids=implode(',',$departments);$course="EXISTS(SELECT 1 FROM course_departments cd WHERE cd.course_id=o.course_id AND cd.department_id IN ($ids))";$scope='0=1';}
 else{$course="EXISTS(SELECT 1 FROM account_course_access ac WHERE ac.offering_id=o.id AND ac.account_id=$actor)";$scope='0=1';}
 $exam="EXISTS(SELECT 1 FROM exams e JOIN course_offerings o ON o.id=e.offering_id WHERE e.id=l.entity_id AND $course)";
 $result="EXISTS(SELECT 1 FROM exam_results r JOIN exams e ON e.id=r.exam_id JOIN course_offerings o ON o.id=e.offering_id WHERE r.id=l.entity_id AND $course)";
 $offering="EXISTS(SELECT 1 FROM course_offerings o WHERE o.id=l.entity_id AND $course)";
 $audit="($own OR $scope OR (l.entity_type='exam' AND $exam) OR (l.entity_type='exam_result' AND $result) OR (l.entity_type IN ('offering','course_offering') AND $offering))";
 $errors=$account['role']==='dean'?"($own OR l.faculty_id IN (".implode(',',$faculty)."))":"($own)";
 return ['audit'=>$audit,'errors'=>$errors,'role'=>$account['role'],'departments'=>$departments,'faculties'=>$faculty];
}
function logClean($value){if(!is_array($value))return $value;$out=[];foreach($value as $key=>$item){$out[$key]=preg_match('/password|hash|token|secret|csrf|cookie|api.key|session/i',(string)$key)?'[gizlendi]':logClean($item);}return $out;}
function logText(?string $json):string{if($json===null)return '—';try{$value=json_decode($json,true,512,JSON_THROW_ON_ERROR);return json_encode(logClean($value),JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);}catch(Throwable $e){return '[okunamadı]';}}
