<?php
declare(strict_types=1);
require_once __DIR__.'/document-service.php';require_once dirname(__DIR__).'/config/gemini.php';
require_once __DIR__.'/ai-privacy.php';
require_once __DIR__.'/manual-outcome-matrix.php';
function entryAiAvailable():bool{return is_file(documentStorage().'/ai-adapter.php')&&geminiReady();}
function entryAiValidate(array $proposal,int $count,array $outcomes):array{
 $ids=array_fill_keys(array_map('intval',array_column($outcomes,'id')),true);$seen=[];$clean=[];
 if(!isset($proposal['questions'])||!is_array($proposal['questions']))throw new DomainException('API soru listesi geçersiz.');
 foreach($proposal['questions'] as $q){
  if(!is_array($q)||!is_string($q['text']??null))throw new DomainException('API soru alanları geçersiz.');
  $number=filter_var($q['number']??null,FILTER_VALIDATE_INT);
  $text=trim($q['text']);
  if(!$number||$number<1||$number>$count||isset($seen[$number])||$text===''||mb_strlen($text)>20000)throw new DomainException('API yanıtında eksik/tekrarlanan veya okunamayan soru var. Öneri kaydedilmedi.');
  // Existing pending proposals used a single outcome; keep them approvable.
  $links=$q['relations']??null;
  if($links===null&&isset($q['outcome_id'],$q['reason']))$links=[['outcome_id'=>$q['outcome_id'],'relation_type'=>'primary','share_percent'=>100,'reason'=>$q['reason']]];
  if(!is_array($links)||!array_is_list($links)||count($links)<1||count($links)>count($ids))throw new DomainException('Soru '.$number.' için çıktı ilişkileri geçersiz.');
  $relations=[];$linked=[];$sum=0;$primary=0;
  foreach($links as $link){
   if(!is_array($link)||!is_string($link['relation_type']??null)||!is_string($link['reason']??null))throw new DomainException('Soru '.$number.' için ilişki alanları geçersiz.');
   $outcomeId=filter_var($link['outcome_id']??null,FILTER_VALIDATE_INT);
   $type=$link['relation_type'];$share=$link['share_percent']??null;$reason=trim($link['reason']);
   if(!$outcomeId||!isset($ids[$outcomeId])||isset($linked[$outcomeId])||!in_array($type,['primary','secondary'],true)||!is_int($share)||$share<1||$share>100||$reason===''||mb_strlen($reason)>300)throw new DomainException('Soru '.$number.' için çıktı, puan payı veya kısa gerekçe geçersiz.');
   $linked[$outcomeId]=true;$sum+=$share;$primary+=($type==='primary'?1:0);
   $relations[]=['outcome_id'=>$outcomeId,'relation_type'=>$type,'share_percent'=>$share,'reason'=>$reason];
  }
  if($sum!==100||$primary!==1)throw new DomainException('Soru '.$number.' için paylar toplamı %100 ve tam bir birincil çıktı olmalı.');
  $seen[$number]=true;$clean[]=['number'=>$number,'text'=>$text,'relations'=>$relations];
 }
 if(count($clean)!==$count)throw new DomainException('API bütün soruları okuyamadı. Eksik sorular için eşleştirme uydurulmadı.');
 usort($clean,fn($a,$b)=>$a['number']<=>$b['number']);return $clean;
}
function entryAiLinks(array $questions):array{
 $rows=[];
 foreach($questions as $question)foreach($question['relations'] as $relation)$rows[]=[
  'question'=>$question['number'],'outcome'=>$relation['outcome_id'],
  'basis'=>$relation['share_percent']*100,'type'=>$relation['relation_type'],
 ];
 return $rows;
}
/** Apply the teacher's matrix choices while preserving unchanged AI percentages and reasons. */
function entryAiMatrixReview(array $proposal,array $selection,int $count,array $outcomes):array{
 $matrix=manualOutcomeMatrixLinks($selection,$outcomes,$count);
 $chosen=[];foreach($matrix as $link)$chosen[$link['question']][]=$link;
 if(!isset($proposal['questions'])||!is_array($proposal['questions'])||count($proposal['questions'])!==$count)throw new DomainException('API önerileri eksik.');
 $questions=[];$seen=[];
 foreach($proposal['questions'] as $question){
  $number=(int)($question['number']??0);
  if($number<1||$number>$count||isset($seen[$number])||!is_string($question['text']??null)||trim($question['text'])==='')throw new DomainException('API soru önerisi geçersiz.');
  $seen[$number]=true;$original=$question['relations']??[];
  if(!$original&&isset($question['outcome_id'],$question['reason']))$original=[['outcome_id'=>$question['outcome_id'],'relation_type'=>'primary','share_percent'=>100,'reason'=>$question['reason']]];
  if($original){$verified=entryAiValidate(['questions'=>[['number'=>1,'text'=>$question['text'],'relations'=>$original]]],1,$outcomes);$original=$verified[0]['relations'];}
  $originalIds=array_map(static fn(array $relation):int=>(int)$relation['outcome_id'],$original);
  $selectedIds=array_map(static fn(array $link):int=>$link['outcome'],$chosen[$number]);
  sort($originalIds);sort($selectedIds);
  if($originalIds===$selectedIds){$status=($question['review_status']??'')==='edited'?'edited':'accepted';$relations=$original;}
  else{
   $status='edited';$relations=[];
   $base=intdiv(100,count($chosen[$number]));$remainder=100%count($chosen[$number]);
   foreach($chosen[$number] as $position=>$link)$relations[]=[
    'outcome_id'=>$link['outcome'],'relation_type'=>$link['type'],
    'share_percent'=>$base+($position<$remainder?1:0),'reason'=>'Öğretmen matriste düzenledi.',
   ];
  }
  $questions[]=['number'=>$number,'text'=>$question['text'],'relations'=>$relations,'review_status'=>$status];
 }
 usort($questions,static fn(array $a,array $b):int=>$a['number']<=>$b['number']);
 $proposal['questions']=$questions;
 return $proposal;
}
/** Review actions change only a proposal draft; they never publish outcome links. */
function entryAiReviewDecision(array $proposal,int $count,array $outcomes,int $number,string $decision,array $posted=[]):array{
 if($number<1||$number>$count||!in_array($decision,['accept','edit','delete'],true))throw new DomainException('Öneri işlemi geçersiz.');
 if(!isset($proposal['questions'])||!is_array($proposal['questions']))throw new DomainException('Öneri bulunamadı.');
 $index=null;
 foreach($proposal['questions'] as $i=>$question)if(is_array($question)&&(int)($question['number']??0)===$number){$index=$i;break;}
 if($index===null)throw new DomainException('Soru önerisi bulunamadı.');
 $question=$proposal['questions'][$index];
 if(!is_string($question['text']??null)||trim($question['text'])==='')throw new DomainException('Soru metni geçersiz.');
 if($decision==='delete'){
  $question['relations']=[];$question['review_status']='deleted';
 }else{
  if($decision==='edit'){
   $rows=$posted['relations']??null;
   if(!is_array($rows)||count($rows)>6)throw new DomainException('Düzenlenen çıktı ilişkileri geçersiz.');
   $relations=[];
   foreach($rows as $row){
    if(!is_array($row))throw new DomainException('Düzenlenen ilişki geçersiz.');
    if(($row['remove']??'')==='1')continue;
    if(($row['outcome_id']??'')===''&&($row['share_percent']??'')===''&&trim((string)($row['reason']??''))==='')continue;
    $relations[]=['outcome_id'=>$row['outcome_id']??null,'relation_type'=>$row['relation_type']??'',
     'share_percent'=>filter_var($row['share_percent']??null,FILTER_VALIDATE_INT),'reason'=>$row['reason']??null];
   }
   $question['relations']=$relations;
  }
  $single=$question;$single['number']=1;
  $clean=entryAiValidate(['questions'=>[$single]],1,$outcomes)[0];
  $question['relations']=$clean['relations'];
  $question['review_status']=$decision==='accept'?'accepted':'edited';
 }
 $proposal['questions'][$index]=$question;
 return $proposal;
}
/** Accept valid pending suggestions in one action; keep teacher edits and deletions intact. */
function entryAiAcceptAll(array $proposal,int $count,array $outcomes):array{
 if(!isset($proposal['questions'])||!is_array($proposal['questions'])||count($proposal['questions'])!==$count)throw new DomainException('Öneri listesi eksik.');
 $seen=[];
 foreach($proposal['questions'] as $question){
  $number=(int)($question['number']??0);
  if($number<1||$number>$count||isset($seen[$number]))throw new DomainException('Soru numaraları geçersiz.');
  $seen[$number]=true;
  if(($question['review_status']??'pending')==='pending')$proposal=entryAiReviewDecision($proposal,$count,$outcomes,$number,'accept');
 }
 return $proposal;
}
function entryAiReviewedQuestions(array $proposal,int $count,array $outcomes):array{
 foreach($proposal['questions']??[] as $question)if(!in_array($question['review_status']??'pending',['accepted','edited'],true)){
  throw new DomainException('Her soru önerisini kabul et veya düzenle. Silinen öneriye yeni ilişki ekle ya da elle eşleştir.');
 }
 return entryAiValidate($proposal,$count,$outcomes);
}
function entryAiProvenance(array $proposal):array{
 return ['provider'=>(string)($proposal['model_provider']??'Bilinmiyor (eski öneri)'),
  'model'=>(string)($proposal['model']??'Bilinmiyor (eski öneri)'),
  'document_id'=>(int)($proposal['document_id']??0),
  'document_sha256'=>(string)($proposal['document_sha256']??'')];
}
// Private adapter contract: callable(array $request): array. Student records are never sent.
function entryAiPropose(mysqli $db,array $exam,array $document,array $version,array $outcomes,bool $consented=false):array{
 if(!entryAiAvailable())throw new DomainException('API bağlantısı henüz tanımlı değil.');if(!$outcomes)throw new DomainException('Ders öğrenme çıktıları yok.');$path=documentStorage().'/'.$document['stored_name'];if(!is_file($path)||!hash_equals($document['sha256'],hash_file('sha256',$path)))throw new DomainException('Soru dosyası bütünlüğü doğrulanamadı.');aiPrivacyCheck($path,$document['extension'],$consented);aiPrivacyCheckText((string)$exam['code']."\n".(string)$exam['name'], 'Ders bilgisinde');foreach($outcomes as $outcome)aiPrivacyCheckText((string)($outcome['code']??'')."\n".(string)($outcome['description']??''), 'Öğrenme çıktısında');$adapter=require documentStorage().'/ai-adapter.php';if(!is_callable($adapter))throw new DomainException('API adaptörü yapılandırması geçersiz.');
 $transferBytes=aiPrivacyDocumentForTransfer($path,$document['extension']);$model=geminiSettings()['model'];$response=$adapter(['task'=>'extract_questions_and_match_outcomes','course'=>['code'=>$exam['code'],'name'=>$exam['name']],'question_count'=>(int)$exam['question_count'],'document'=>['extension'=>$document['extension'],'sha256'=>hash('sha256',$transferBytes),'content_base64'=>base64_encode($transferBytes)],'outcomes'=>$outcomes,'instructions'=>'Only suggest; never change grades. Return all question numbers and original question text. For each question propose one primary outcome and optional secondary outcomes only when separately measured. Give each relationship an integer share_percent; shares must total 100. Give each a brief Turkish reason. Never invent unreadable content.']);if(!is_array($response))throw new DomainException('API yanıtı geçersiz.');return ['model_provider'=>'Google Gemini','model'=>$model,'document_id'=>(int)$document['id'],'document_sha256'=>$document['sha256'],'version_id'=>(int)$version['id'],'snapshot'=>['version'=>$version,'outcomes'=>$outcomes],'questions'=>entryAiValidate($response,(int)$exam['question_count'],$outcomes)];
}
