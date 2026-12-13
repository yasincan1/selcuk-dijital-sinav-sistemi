<?php
declare(strict_types=1);
require_once __DIR__.'/exam-components.php';
function defaultDeanRules():array{return ['midterm'=>40,'final'=>60,'project'=>0,'homework'=>0,'practical'=>0,'quiz'=>0,'bands'=>[[88,'AA',4],[80,'BA',3.5],[73,'BB',3],[66,'CB',2.5],[60,'CC',2],[50,'DC',1.5],[0,'FF',0]]];}
function ruleNow():string{return (new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d H:i:s');}
function activeRuleVersion(mysqli $db,int $offering,?string $asOf=null):array{
 $now=$asOf??ruleNow();$s=$db->prepare('SELECT r.id,r.term_id,r.effective_at,r.rules_json FROM dean_rules r JOIN course_offerings o ON o.term_id=r.term_id JOIN course_departments cd ON cd.course_id=o.course_id JOIN departments d ON d.id=cd.department_id WHERE o.id=? AND r.faculty_id=d.faculty_id AND r.effective_at<=? ORDER BY r.effective_at DESC,r.id DESC LIMIT 1');$s->bind_param('is',$offering,$now);$s->execute();$row=$s->get_result()->fetch_assoc();if($row)return $row;
 $s=$db->prepare('SELECT term_id FROM course_offerings WHERE id=?');$s->bind_param('i',$offering);$s->execute();$o=$s->get_result()->fetch_assoc();if(!$o)throw new DomainException('Ders bulunamadı.');return ['id'=>null,'term_id'=>$o['term_id'],'effective_at'=>null,'rules_json'=>json_encode(defaultDeanRules())];
}
function offeringRules(mysqli $db,int $id,bool $freeze=false):array{
 $s=$db->prepare('SELECT rules_json FROM offering_rule_snapshots WHERE offering_id=?');$s->bind_param('i',$id);$s->execute();$row=$s->get_result()->fetch_assoc();if($row)return json_decode($row['rules_json'],true,512,JSON_THROW_ON_ERROR);
 $row=activeRuleVersion($db,$id);$rules=json_decode($row['rules_json'],true,512,JSON_THROW_ON_ERROR);
 $plan=$db->prepare('SELECT weights_json FROM offering_assessment_plans WHERE offering_id=?');$plan->bind_param('i',$id);$plan->execute();$specific=$plan->get_result()->fetch_assoc();
 if($specific){$planRules=json_decode($specific['weights_json'],true,512,JSON_THROW_ON_ERROR);$rules=array_replace($rules,componentWeights($planRules));foreach(['primary','groups'] as $meta)if(isset($planRules[$meta]))$rules[$meta]=$planRules[$meta];}
 if($freeze){$json=json_encode($rules);$s=$db->prepare('INSERT IGNORE INTO offering_rule_snapshots(offering_id,rules_json,rule_version_id,term_id,effective_at) VALUES (?,?,?,?,?)');$s->bind_param('isiis',$id,$json,$row['id'],$row['term_id'],$row['effective_at']);$s->execute();return offeringRules($db,$id);}
 return $rules;
}
