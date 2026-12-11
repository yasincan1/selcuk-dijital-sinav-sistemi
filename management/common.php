<?php
 declare(strict_types=1);
 require_once dirname(__DIR__).'/config/session.php';
 require_once dirname(__DIR__).'/config/database.php';
 require_once dirname(__DIR__).'/config/scope.php';
 function mh($v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
 function mq(mysqli $db,string $sql,array $args=[]):mysqli_stmt{$s=$db->prepare($sql);if($args)$s->bind_param(str_repeat('s',count($args)),...$args);$s->execute();return $s;}
 function auditEvent(mysqli $db,string $action,string $entity,?int $id,$before,$after,string $reason):void{
  global $scopeFaculty;
  $faculty=$entity==='term'?$scopeFaculty:null;
  if($id!==null&&$entity==='department')$faculty=mq($db,'SELECT faculty_id FROM departments WHERE id=?',[$id])->get_result()->fetch_column()?:null;
  if($id!==null&&$entity==='offering')$faculty=mq($db,'SELECT d.faculty_id FROM course_offerings o JOIN course_departments cd ON cd.course_id=o.course_id JOIN departments d ON d.id=cd.department_id WHERE o.id=? LIMIT 1',[$id])->get_result()->fetch_column()?:null;
  mq($db,'INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,after_json,reason,faculty_id) VALUES (?,?,?,?,?,?,?,?)',[$_SESSION['account_id'],$action,$entity,$id,json_encode($before,JSON_UNESCAPED_UNICODE),json_encode($after,JSON_UNESCAPED_UNICODE),$reason,$faculty]);
 }
 if(empty($_SESSION['account_id'])){header('Location: ../');exit;}
 $db=database();$actor=(int)$_SESSION['account_id'];
 $account=mq($db,'SELECT id,role,username FROM user_accounts WHERE id=?',[$actor])->get_result()->fetch_assoc();
 $chairs=mq($db,'SELECT department_id FROM department_chairs WHERE account_id=?',[$actor])->get_result()->fetch_all(MYSQLI_ASSOC);
 $isDean=$account&&$account['role']==='dean';$deptIds=array_map('intval',array_column($chairs,'department_id'));
 $facultyIds=$isDean?scopeIds($db,$actor,'account_faculties','faculty_id'):[];
 if($isDean&&!$facultyIds){http_response_code(403);exit('Dekanlık için fakülte yetkisi tanımlı değil.');}
 $scopeFaculty=(int)($_GET['scope_faculty']??$_POST['scope_faculty']??($facultyIds[0]??0));if($isDean&&!in_array($scopeFaculty,$facultyIds,true)){http_response_code(403);exit('Bu fakülteye erişim yetkin yok.');}
 if(!$isDean&&($account['role']!=='teacher'||!$deptIds)){http_response_code(403);exit('Bu yönetim ekranına erişim yetkin yok.');}
 function mayFaculty(int $id):bool{global $facultyIds;return in_array($id,$facultyIds,true);}
 function mayDepartment(int $id):bool{global $isDean,$deptIds,$db;if(!$isDean)return in_array($id,$deptIds,true);$d=mq($db,'SELECT faculty_id FROM departments WHERE id=?',[$id])->get_result()->fetch_assoc();return $d&&mayFaculty((int)$d['faculty_id']);}
