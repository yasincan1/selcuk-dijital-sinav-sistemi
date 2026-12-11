<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/teacher/term-results-data.php';
function managementOfferings(mysqli $db,int $actor,int $term,int $faculty=0,int $department=0):array {
 return testQuery($db,"SELECT o.id,o.section,c.code,c.name,d.id department_id,d.name department,f.id faculty_id,f.name faculty FROM course_offerings o JOIN courses c ON c.id=o.course_id JOIN course_departments cd ON cd.course_id=c.id JOIN departments d ON d.id=cd.department_id JOIN faculties f ON f.id=d.faculty_id WHERE o.term_id=? AND (?=0 OR f.id=?) AND (?=0 OR d.id=?) AND (EXISTS(SELECT 1 FROM user_accounts u JOIN account_faculties af ON af.account_id=u.id WHERE u.id=? AND u.role='dean' AND af.faculty_id=f.id) OR EXISTS(SELECT 1 FROM department_chairs ch WHERE ch.account_id=? AND ch.department_id=d.id AND EXISTS(SELECT 1 FROM user_accounts cu WHERE cu.id=ch.account_id AND cu.role='teacher'))) ORDER BY f.name,d.name,c.code,o.section",[$term,$faculty,$faculty,$department,$department,$actor,$actor])->get_result()->fetch_all(MYSQLI_ASSOC);
}
function managementGroups(array $offerings,string $key):array {
 $groups=[];foreach($offerings as $o){$id=$o[$key.'_id'];if(!isset($groups[$id]))$groups[$id]=['id'=>$id,'name'=>$o[$key],'offerings'=>0,'courses'=>[],'rows'=>[]];$groups[$id]['offerings']++;$groups[$id]['courses'][$o['code']]=true;$groups[$id]['rows']=array_merge($groups[$id]['rows'],$o['rows']);}
 foreach($groups as &$g){$g['summary']=combinedSummary($g['rows']);$g['course_count']=count($g['courses']);unset($g['rows'],$g['courses']);}unset($g);return $groups;
}
