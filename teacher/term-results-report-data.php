<?php
declare(strict_types=1);
require_once __DIR__.'/structured-common.php';
require_once __DIR__.'/term-results-data.php';
require_once __DIR__.'/term-outcome-diff.php';

$db=database();
$chairOwnOnly=testQuery($db,'SELECT 1 FROM department_chairs WHERE account_id=? LIMIT 1',[(int)$_SESSION['account_id']])->get_result()->num_rows>0;
$db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY|MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
$offerings=testQuery($db,"SELECT o.id,o.course_id,o.section,o.status,ots.status term_status,c.code,c.name,t.academic_year,t.semester,t.id term_id,
    teacher.name teacher_name,
    (SELECT d.name FROM course_departments cd JOIN departments d ON d.id=cd.department_id WHERE cd.course_id=c.id ORDER BY d.id LIMIT 1) department_name,
    (SELECT f.name FROM course_departments cd JOIN departments d ON d.id=cd.department_id JOIN faculties f ON f.id=d.faculty_id WHERE cd.course_id=c.id ORDER BY d.id LIMIT 1) faculty_name
    FROM course_offerings o JOIN courses c ON c.id=o.course_id JOIN teachers teacher ON teacher.id=o.teacher_id
    JOIN academic_terms t ON t.id=o.term_id JOIN offering_term_status ots ON ots.offering_id=o.id
    WHERE EXISTS(SELECT 1 FROM account_course_access ac WHERE ac.offering_id=o.id AND ac.account_id=?)
    AND (?=0 OR o.teacher_id=(SELECT teacher_id FROM user_accounts WHERE id=?))
    ORDER BY t.academic_year DESC,FIELD(t.semester,'summer','spring','fall'),c.code,o.section",[$_SESSION['account_id'],(int)$chairOwnOnly,$_SESSION['account_id']])->get_result()->fetch_all(MYSQLI_ASSOC);
$selectedId=(int)($_GET['course']??($offerings[0]['id']??0));$selected=null;
foreach($offerings as $o)if((int)$o['id']===$selectedId)$selected=$o;
if(!$selected&&$selectedId){$db->rollback();http_response_code(404);exit('Ders bulunamadı veya erişim yetkin yok.');}
$rows=$selected?combinedRows($db,$selectedId):[];$summary=combinedSummary($rows);$comparison=[];
$planRules=$selected?offeringRules($db,$selectedId):[];
$planWeights=$selected?componentWeights($planRules):[];
$planEditable=$selected&&$selected['status']==='active'&&$selected['term_status']==='open'&&!testQuery($db,"SELECT offering_id FROM offering_rule_snapshots WHERE offering_id=? UNION ALL SELECT offering_id FROM exam_results WHERE offering_id=? AND status='approved' LIMIT 1",[$selectedId,$selectedId])->get_result()->num_rows;
if($selected)foreach($offerings as $o)if((int)$o['course_id']===(int)$selected['course_id']){$o['summary']=(int)$o['id']===$selectedId?$summary:combinedSummary(combinedRows($db,(int)$o['id']));$comparison[]=$o;}
$outcomeSnapshots=[];$outcomeDifferences=[];
foreach($comparison as $o)$outcomeSnapshots[(int)$o['id']]=offeringOutcomeDefinitions($db,(int)$o['id']);
if($selected)foreach($comparison as $o){$otherId=(int)$o['id'];if($otherId===$selectedId)continue;$current=$outcomeSnapshots[$selectedId];$previous=$outcomeSnapshots[$otherId];$outcomeDifferences[$otherId]=$current&&$previous?outcomeDefinitionDiff($current['outcomes'],$previous['outcomes']):null;}
$db->commit();header('Cache-Control: private, no-store');
function termLabel(array $o):string{return $o['academic_year'].' '.(['fall'=>'Güz','spring'=>'Bahar','summer'=>'Yaz'][$o['semester']]).' / '.$o['section'];}
function tn($n):string{return $n===null?'—':number_format((float)$n,2,',','');}
