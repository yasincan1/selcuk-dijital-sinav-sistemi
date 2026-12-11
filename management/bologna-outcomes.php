<?php
declare(strict_types=1);
function bolognaOutcomeParse(string $html):array{
 $dom=new DOMDocument();$prev=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.$html);libxml_clear_errors();libxml_use_internal_errors($prev);$xp=new DOMXPath($dom);$out=[];$found=false;
 foreach($xp->query('//table') as $table){$heading=$xp->query('./thead/tr[1]/th',$table);if(!$heading->length)continue;$title=preg_replace('/\s+/u',' ',trim($heading->item(0)->textContent));
 if(!in_array($title,['DERS ÖĞRENİM ÇIKTILARI','DERS ÖĞRENME ÇIKTILARI'],true))continue;$found=true;
 foreach($xp->query('./tbody/tr',$table) as $tr){$cells=$xp->query('./td',$tr);if($cells->length<2)continue;$code=preg_replace('/\s+/u','',trim($cells->item(0)->textContent));$description=preg_replace('/\s+/u',' ',trim($cells->item(1)->textContent));
 if(!$code||!$description)continue;if(mb_strlen($code)>30||mb_strlen($description)>20000||isset($out[$code]))return ['outcomes'=>[],'outcome_status'=>'invalid'];$out[$code]=['code'=>$code,'description'=>$description];
 }}return ['outcomes'=>array_values($out),'outcome_status'=>$out?'found':($found?'empty':'unrecognized')];
}
function bolognaOutcomeQuery(mysqli $db,string $sql,array $values=[]):mysqli_stmt{$s=$db->prepare($sql);if($values)$s->bind_param(str_repeat('s',count($values)),...$values);$s->execute();return $s;}
function bolognaOutcomeSave(mysqli $db,array $v,array $row,int $actor,bool $ownTransaction=true):array{
 if($ownTransaction)$db->begin_transaction();try{
 $q=fn($sql,$args=[])=>bolognaOutcomeQuery($db,$sql,$args);
 $latest=$q('SELECT * FROM bologna_versions WHERE course_id=? AND department_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE',[$v['course_id'],$v['department_id']])->get_result()->fetch_assoc();
 if(!$latest||(int)$latest['id']!==(int)$v['id'])throw new DomainException('Ders sürümü aktarım sırasında değişti.');
 $old=$q('SELECT code,description FROM learning_outcomes WHERE version_id=? ORDER BY id',[$v['id']])->get_result()->fetch_all(MYSQLI_ASSOC);$version=(int)$v['id'];$status=$row['outcome_status']??'unavailable';$new=$row['outcomes']??[];
 $meta=[];$metaChanged=false;foreach(['credit','theory_hours','practice_hours'] as $field){$meta[$field]=$row[$field]??$v[$field]??null;$before=$v[$field]??null;if(($meta[$field]===null)!==($before===null)||($meta[$field]!==null&&(float)$meta[$field] !== (float)$before))$metaChanged=true;}
 if(($status==='found'&&$new!==$old)||$metaChanged){
 if($status!=='found')$new=$old;
 $q('INSERT INTO bologna_versions(department_id,course_id,code,name,semester,ects,source_url,source_reference,created_by) VALUES (?,?,?,?,?,?,?,?,?)',[$v['department_id'],$v['course_id'],$v['code'],$v['name'],$v['semester'],$v['ects'],$v['source_url'],$v['source_reference'],$actor]);$version=(int)$db->insert_id;
 $q('UPDATE bologna_versions SET credit=?,theory_hours=?,practice_hours=? WHERE id=?',[$meta['credit'],$meta['theory_hours'],$meta['practice_hours'],$version]);
 $q('INSERT INTO bologna_version_staff(version_id,names_json,fetch_status) SELECT ?,names_json,fetch_status FROM bologna_version_staff WHERE version_id=?',[$version,$v['id']]);
 foreach($new as $o)$q('INSERT INTO learning_outcomes(version_id,code,description) VALUES (?,?,?)',[$version,$o['code'],$o['description']]);
 $q('INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,after_json,reason) VALUES (?,?,?,?,?,?,?)',[$actor,'bologna_outcomes','bologna_version',$version,json_encode(['version'=>$v['id'],'outcomes'=>$old],JSON_UNESCAPED_UNICODE),json_encode(['version'=>$version,'outcomes'=>$new],JSON_UNESCAPED_UNICODE),'Bologna öğrenme çıktıları kullanıcı talebiyle kaynaktan aktarıldı; geçmiş sürüm korundu.']);
 }
 $url=$row['outcome_source']??'';$hash=$row['outcome_hash']??null;
 $q('INSERT INTO bologna_outcome_checks(course_id,department_id,version_id,status,outcome_count,source_url,source_sha256) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE version_id=VALUES(version_id),status=VALUES(status),outcome_count=VALUES(outcome_count),source_url=VALUES(source_url),source_sha256=VALUES(source_sha256),checked_at=CURRENT_TIMESTAMP',[$v['course_id'],$v['department_id'],$version,$status,count($new),$url,$hash]);
 if($ownTransaction)$db->commit();return ['version'=>$version,'status'=>$status,'count'=>count($new),'changed'=>$version!==(int)$v['id']];
 }catch(Throwable $e){if($ownTransaction)$db->rollback();throw $e;}
}
