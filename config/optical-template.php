<?php
declare(strict_types=1);
require_once __DIR__.'/dean-rules.php';
function activeOpticalTemplates(mysqli $db,int $offering,?string $asOf=null):array{
 $now=$asOf??ruleNow();$s=$db->prepare('SELECT DISTINCT ot.* FROM optical_template_versions ot JOIN departments d ON d.faculty_id=ot.faculty_id JOIN course_departments cd ON cd.department_id=d.id JOIN course_offerings co ON co.course_id=cd.course_id WHERE co.id=? AND ot.id=(SELECT v.id FROM optical_template_versions v WHERE v.faculty_id=ot.faculty_id AND v.name=ot.name AND (v.term_id=co.term_id OR v.term_id IS NULL) AND v.effective_at<=? ORDER BY (v.term_id IS NOT NULL) DESC,v.effective_at DESC,v.id DESC LIMIT 1) ORDER BY ot.name,ot.id');$s->bind_param('is',$offering,$now);$s->execute();return $s->get_result()->fetch_all(MYSQLI_ASSOC);
}
// Prefer the current term, then the most recently effective dean template.
function automaticOpticalTemplate(mysqli $db,int $offering):?array{
 $templates=activeOpticalTemplates($db,$offering);
 usort($templates,static fn(array $a,array $b):int => ((int)($b['term_id']!==null)<=>(int)($a['term_id']!==null)) ?: strcmp((string)$b['effective_at'],(string)$a['effective_at']) ?: ((int)$b['id']<=>(int)$a['id']));
 return $templates[0]??null;
}
function activeOpticalTemplate(mysqli $db,int $offering,int $id):array{foreach(activeOpticalTemplates($db,$offering) as $template)if((int)$template['id']===$id)return $template;throw new DomainException('Optik şablon bu dersin dönemi/fakültesi için yürürlükte değil. Şablonu yeniden seç.');}
function opticalKeyRows(string $text,int $count,array $config):array{
 $marker=trim((string)($config['key_marker']??''));
 if($marker==='')throw new DomainException('Seçilen optik şablonda cevap anahtarı satırı tanımlı değil.');
 $lines=preg_split('/\r\n|\n|\r/',preg_replace('/^\xEF\xBB\xBF/','',$text));$found=[];
 foreach($lines as $i=>$line){if(trim($line)===''||(!empty($config['header'])&&$i===0))continue;
  if(($config['format']??'delimited')==='fixed'){$number=trim(mb_substr($line,(int)$config['number']-1,(int)$config['number_length']));$answers=mb_str_split(mb_substr($line,(int)$config['answers']-1,$count));}
  else{$cells=explode((string)$config['delimiter'],$line);$number=trim($cells[(int)$config['number']-1]??'');$answers=array_slice($cells,(int)$config['answers']-1,$count);}
  if(mb_strtoupper($number,'UTF-8')!==mb_strtoupper($marker,'UTF-8'))continue;
  if(count($answers)!==$count)throw new DomainException('Anahtar satırındaki cevap sayısı sınavla uyuşmuyor.');
  $found[]=testKey(implode(';',array_map('trim',$answers)),$count);
 }
 if(count($found)!==1)throw new DomainException(count($found)?'Dosyada birden fazla cevap anahtarı satırı var.':'Optik dosyada tanımlı cevap anahtarı satırı bulunamadı.');
 return $found[0];
}
function opticalAnswers(string $text,int $count,array $config):array{
 $lines=preg_split('/\r\n|\n|\r/',preg_replace('/^\xEF\xBB\xBF/','',$text));$normalized=[];
 foreach($lines as $i=>$line){if(trim($line)===''||($config['header']&&$i===0))continue;
  if(($config['format']??'delimited')==='fixed'){
  $number=trim(mb_substr($line,$config['number']-1,$config['number_length']));if(($config['key_marker']??'')!==''&&mb_strtoupper($number,'UTF-8')===mb_strtoupper((string)$config['key_marker'],'UTF-8'))continue;$name=trim(mb_substr($line,$config['name']-1,$config['name_length']));$book=$config['booklet']?trim(mb_substr($line,$config['booklet']-1,1)):'';
  if(mb_strlen($line)<$config['answers']-1+$count)throw new DomainException('Optik satırında cevap alanları eksik.');
  $answers=mb_str_split(mb_substr($line,$config['answers']-1,$count));$normalized[]=implode(';',array_merge([$number,$name],$config['booklet']?[$book]:[],$answers));continue;
 }
 $cells=explode($config['delimiter'],$line);$number=trim($cells[$config['number']-1]??'');if(($config['key_marker']??'')!==''&&mb_strtoupper($number,'UTF-8')===mb_strtoupper((string)$config['key_marker'],'UTF-8'))continue;$name=trim($cells[$config['name']-1]??'');$book=$config['booklet']?trim($cells[$config['booklet']-1]??''):'';
  if(count($cells)<$config['answers']-1+$count)throw new DomainException('Optik şablon: '.($i+1).' numaralı satırda cevap alanları eksik.');
  $answers=array_slice($cells,$config['answers']-1,$count);$normalized[]=implode(';',array_merge([$number,$name],$config['booklet']?[$book]:[],$answers));
 }
 return testAnswers(implode("\n",$normalized),$count);
}
