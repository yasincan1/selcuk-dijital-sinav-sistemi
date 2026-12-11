<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/bonus.php';
require_once dirname(__DIR__).'/config/exam-components.php';
function testQuery(mysqli $db,string $sql,array $values=[]):mysqli_stmt {
    $s=$db->prepare($sql);if($values)$s->bind_param(str_repeat('s',count($values)),...$values);$s->execute();return $s;
}
function testUpload(string $field):array {
    $file=$_FILES[$field]??null;
    if(!is_array($file)||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new DomainException('İki TXT dosyasını da seç. Dosya yükleme başarısız oldu.');
    if(!is_string($file['name'])||strtolower(pathinfo($file['name'],PATHINFO_EXTENSION))!=='txt')throw new DomainException('Dosyalar .txt uzantılı olmalı.');
    if($file['size']>2*1024*1024||!is_uploaded_file($file['tmp_name']))throw new DomainException('Her dosya en fazla 2 MB olabilir.');
    $text=file_get_contents($file['tmp_name']);
    if($text===false||!mb_check_encoding($text,'UTF-8')||str_contains($text,"\0"))throw new DomainException('Dosya UTF-8 kodlamasında olmalı.');
    return ['name'=>mb_substr(basename(str_replace('\\','/',$file['name'])),0,255),'text'=>$text];
}
function testLines(string $text):array {
    $text=preg_replace('/^\xEF\xBB\xBF/','',$text);
    $lines=preg_split('/\r\n|\n|\r/',$text);$rows=[];
    foreach($lines as $index=>$line){
        if(trim($line)==='')continue;
        $cells=array_map('trim',explode(';',$line));
        if(!$rows&&in_array(mb_strtolower($cells[0],'UTF-8'),['numara','öğrenci numarası','ogrenci_numarasi'],true))continue;
        $rows[]=['line'=>$index+1,'cells'=>$cells];
        if(count($rows)>2000)throw new DomainException('Dosyada en fazla 2000 öğrenci bulunabilir.');
    }
    if(!$rows)throw new DomainException('Dosya boş veya yalnızca başlık içeriyor.');
    return $rows;
}
function testRoster(string $text):array {
    $roster=[];
    foreach(testLines($text) as $row){
        $c=$row['cells'];
        if(count($c)!==2||!preg_match('/^[0-9]{1,30}$/D',$c[0])||$c[1]===''||mb_strlen($c[1])>150)throw new DomainException('Sınıf listesi satır '.$row['line'].': numara;isim bekleniyor.');
        if(isset($roster[$c[0]]))throw new DomainException('Sınıf listesinde tekrarlanan öğrenci numarası: '.$c[0]);
        $roster[$c[0]]=['number'=>$c[0],'name'=>$c[1]];
    }
    return $roster;
}
function testAnswers(string $text,int $count):array {
    $rows=[];
    foreach(testLines($text) as $row){
        $c=$row['cells'];
        if(!in_array(count($c),[$count+2,$count+3],true)||!preg_match('/^[0-9]{1,30}$/D',$c[0])||$c[1]===''||mb_strlen($c[1])>150)throw new DomainException('Cevap dosyası satır '.$row['line'].': numara;isim ve '.$count.' cevap sütunu bekleniyor.');
        if(count($c)===$count+3&&mb_strlen($c[2])>10)throw new DomainException('Kitapçık kodu en fazla 10 karakter olabilir.');
        $answers=[];
        foreach(array_slice($c,count($c)===$count+3?3:2) as $answer){
            $answer=strtoupper($answer);
            $answers[]=normalizeStudentAnswer($answer);
        }
        $rows[]=['line'=>$row['line'],'number'=>$c[0],'name'=>$c[1],'answers'=>$answers,'booklet'=>count($c)===$count+3?strtoupper($c[2]):null];
    }
    return $rows;
}
function acceptedChoices($input):string {
 if(is_string($input))$input=preg_split('/[\/|]/',strtoupper(trim($input)));
 if(!is_array($input)||!$input)throw new DomainException('Her soru için en az bir doğru şık seç.');
 foreach($input as $choice)if(!is_string($choice)||!in_array($choice,['A','B','C','D','E'],true))throw new DomainException('Doğru şıklar yalnızca A–E olabilir.');
 $input=array_values(array_unique($input));sort($input);return implode('|',$input);
}
function testCorrect(string $answer,string $expected):bool{return $answer!==''&&in_array($answer,explode('|',$expected),true);}
function validTestKey(array $key):bool{try{foreach($key as $entry){if(!is_string($entry))return false;acceptedChoices($entry);}return true;}catch(DomainException $e){return false;}}
function testKey(string $text,int $count):array {
 $answers=preg_split('/[;,\s]+/',strtoupper(trim($text)),-1,PREG_SPLIT_NO_EMPTY);
 if(count($answers)!==$count)throw new DomainException('Cevap anahtarında tam '.$count.' soru olmalı. Birden fazla doğru için A/C yazabilirsin.');
 return array_map('acceptedChoices',$answers);
}function testName(string $name):string {
    $name=str_replace(['İ','I'],['i','ı'],trim($name));
    return preg_replace('/\s+/u',' ',mb_strtolower($name,'UTF-8'));
}
function testSimilar(string $left,string $right):bool {
    $map=['ı'=>'i','ş'=>'s','ğ'=>'g','ü'=>'u','ö'=>'o','ç'=>'c'];
    $a=strtr(testName($left),$map);$b=strtr(testName($right),$map);
    return $a===$b||levenshtein($a,$b)<=max(1,(int)floor(max(strlen($a),strlen($b))*.15));
}
function testMatch(array $row,array $roster,array $enrolled,bool $duplicate):array {
    $number=$row['number'];$name=$row['name'];$candidate=$enrolled[$number]??null;
    if($duplicate)return ['status'=>'review','candidate'=>$candidate['id']??null,'matched'=>null,'reason'=>'Cevap dosyasında numara tekrar ediyor.'];
    if(isset($roster[$number])&&$candidate){
        if(testName($name)===testName($roster[$number]['name'])&&testName($name)===testName($candidate['name']))return ['status'=>'exact','candidate'=>$candidate['id'],'matched'=>$candidate['id'],'reason'=>'Numara ve isim sınıf listesi ve ders kaydıyla eşleşti.'];
        return ['status'=>'review','candidate'=>$candidate['id'],'matched'=>null,'reason'=>'Numara eşleşti; isim farklı. Hoca kontrolü gerekli.'];
    }
    $candidates=[];
    foreach($roster as $entry)if(isset($enrolled[$entry['number']])&&testSimilar($entry['name'],$name))$candidates[]=$enrolled[$entry['number']];
    if(count($candidates)===1)return ['status'=>'review','candidate'=>$candidates[0]['id'],'matched'=>null,'reason'=>'İsim benzer; numara veya sınıf kaydı farklı.'];
    if(count($candidates)>1)return ['status'=>'review','candidate'=>null,'matched'=>null,'reason'=>'Birden fazla benzer öğrenci bulundu.'];
    return ['status'=>'unmatched','candidate'=>null,'matched'=>null,'reason'=>'Sınıf listesi ve ders kaydında eşleşme bulunamadı.'];
}
function cancellationQuestions(array $cancelled,int $count,string $policy):array {
 if(!in_array($policy,['full','rescale'],true))throw new DomainException('Geçerli bir iptal yöntemi seç.');
 $result=[];foreach($cancelled as $q){if(filter_var($q,FILTER_VALIDATE_INT)===false||(int)$q<1||(int)$q>$count)throw new DomainException('İptal soru numarası geçersiz.');$result[]=(int)$q;}$result=array_values(array_unique($result));sort($result);
 if($policy==='rescale'&&count($result)===$count)throw new DomainException('Tüm sorular iptal edilirse kalan sorular 100’e ölçeklenemez.');return $result;
}
function testScore(array $answers,array $key,array $cancelled=[],string $policy='full'):array {
 $cancelled=cancellationQuestions($cancelled,count($key),$policy);$correct=0;$wrong=0;$blank=0;$double=0;$points=[];$denominator=$policy==='rescale'?count($key)-count($cancelled):count($key);
 foreach($key as $i=>$expected){if(in_array($i+1,$cancelled,true)){$points[]=$policy==='full'?100/count($key):0;continue;}if(isDoubleMark($answers[$i])){$double++;$points[]=0;continue;}if($answers[$i]==='')$blank++;elseif(testCorrect($answers[$i],$expected))$correct++;else $wrong++;$points[]=testCorrect($answers[$i],$expected)?100/$denominator:0;}
 return ['correct'=>$correct,'wrong'=>$wrong,'blank'=>$blank,'cancelled'=>count($cancelled),'double'=>$double,'points'=>$points,'score'=>round(array_sum($points),2)];
}
function bookletMap(string $text,int $count):array {
 $tokens=preg_split('/[;,\s]+/',trim($text),-1,PREG_SPLIT_NO_EMPTY);if(count($tokens)!==$count)throw new DomainException('Kitapçık eşleştirmesinde tam '.$count.' soru numarası olmalı.');$map=[];foreach($tokens as $token){if(!ctype_digit($token)||(int)$token<1||(int)$token>$count)throw new DomainException('Kitapçık soru numarası geçersiz.');$map[]=(int)$token;}if(count(array_unique($map))!==$count)throw new DomainException('Her ana soru kitapçıkta tam bir kez bulunmalı.');return $map;
}
function bookletKey(array $key,array $map):array{$normalized=[];foreach($map as $i=>$q)$normalized[$q-1]=$key[$i];ksort($normalized);return array_values($normalized);}
function analysisRowKey(array $analysis,array $row):?array {
 if(($row['booklet_status']??'valid')!=='valid')return null;
 $books=json_decode($analysis['booklets_json']??'{}',true);if(!$books)return json_decode($analysis['key_json'],true);
 if(($row['booklet_status']??'valid')!=='valid'||!isset($books[$row['booklet']??'']))return null;$b=$books[$row['booklet']];return bookletKey($b['answers'],$b['mapping']);
}
function bookletRow(array $answers,?string $booklet,array $books,array $defaultKey,array $cancelled=[],string $policy='full'):array {
 $active=(bool)$books;if(!$active)$books=['A'=>['answers'=>$defaultKey,'mapping'=>range(1,count($defaultKey))]];
 $code=$booklet??($active?'':'A');$state=$code===''?'missing':(isset($books[$code])?'valid':'unknown');
 if($state!=='valid')return ['booklet'=>$code,'state'=>$state,'answers'=>$answers,'key'=>null,'score'=>['correct'=>0,'wrong'=>0,'blank'=>0,'cancelled'=>count($cancelled),'double'=>0,'score'=>0]];
 $book=$books[$code];$normalized=[];foreach($book['mapping'] as $i=>$q)$normalized[$q-1]=$answers[$i];ksort($normalized);$normalized=array_values($normalized);$key=bookletKey($book['answers'],$book['mapping']);return ['booklet'=>$code,'state'=>'valid','answers'=>$normalized,'key'=>$key,'score'=>testScore($normalized,$key,$cancelled,$policy)];
}
function normalizeStudentAnswer(string $answer):string {
 $answer=strtoupper(trim($answer));if($answer===''||$answer==='-')return '';if($answer==='*')return '*';
 if(preg_match('/^[A-E]{1,5}$/D',$answer))return acceptedChoices(str_split($answer));
 if(preg_match('/^[A-E]([\/|+,][A-E]){1,4}$/D',$answer))return acceptedChoices(preg_split('/[\/|+,]/',$answer));
 throw new DomainException('Cevaplar A–E, boş/- veya çift işaret için A/C, AC, * biçiminde olmalı.');
}
function isDoubleMark(string $answer):bool{return $answer==='*'||str_contains($answer,'|');}
function doublePending(array $analysis,array $row):bool {
 if(($analysis['double_policy']??'zero')!=='review')return false;$key=analysisRowKey($analysis,$row);if(!$key)return false;
 return testScore(json_decode($row['answers_json'],true),$key,json_decode($analysis['cancelled_json']??'[]',true),$analysis['cancellation_policy']??'full')['double']>0;
}
function validStudentAnswers(array $answers):bool{try{foreach($answers as $answer){if(!is_string($answer)||normalizeStudentAnswer($answer)!==$answer)return false;}return true;}catch(DomainException $e){return false;}}