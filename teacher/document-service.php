<?php
declare(strict_types=1);
require_once __DIR__.'/test-functions.php';
require_once __DIR__.'/roster-reader.php';
function documentExam(mysqli $db,int $exam,int $actor,bool $lock=false):array{
 $e=testQuery($db,"SELECT e.*,o.status offering_status,tm.status term_status,c.name,c.code FROM exams e JOIN course_offerings o ON o.id=e.offering_id JOIN courses c ON c.id=o.course_id JOIN offering_term_status tm ON tm.offering_id=o.id WHERE e.id=? AND EXISTS(SELECT 1 FROM account_course_access a JOIN user_accounts u ON u.id=a.account_id WHERE a.offering_id=o.id AND a.account_id=? AND u.role='teacher')".($lock?' FOR UPDATE':''),[$exam,$actor])->get_result()->fetch_assoc();
 if(!$e)throw new DomainException('Sınav bulunamadı veya bu sınava erişim yetkin yok.');return $e;
}
function documentWritable(array $e):void{if($e['offering_status']!=='active'||$e['term_status']!=='open'||$e['status']==='published')throw new DomainException('Kapalı/arşiv dönemde veya yayımlanmış sınavda soru dosyası değiştirilemez.');}
function documentValidate(string $name,string $bytes):string{
 if(strlen($bytes)<8||strlen($bytes)>2097152)throw new DomainException('Dosya boş olmamalı ve en fazla 2 MB olmalı.');$ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
 if($ext==='pdf'){if(!preg_match('/^%PDF-(?:1\.[0-9]|2\.0)/',$bytes)||(new finfo(FILEINFO_MIME_TYPE))->buffer($bytes)!=='application/pdf')throw new DomainException('Geçerli bir PDF dosyası seç.');}
 elseif($ext==='docx'){$files=rosterZip($bytes);if(!isset($files['[Content_Types].xml'],$files['word/document.xml']))throw new DomainException('Dosya geçerli bir Word (.docx) belgesi değil.');$xml=rosterXml($files['[Content_Types].xml']);$x=new DOMXPath($xml);$x->registerNamespace('c','http://schemas.openxmlformats.org/package/2006/content-types');$nodes=$x->query('/c:Types/c:Override[@PartName="/word/document.xml"]');if($nodes->length!==1||$nodes->item(0)->getAttribute('ContentType')!=='application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml')throw new DomainException('Yalnız makrosuz Word (.docx) desteklenir.');foreach(array_keys($files) as $part)if(stripos($part,'vbaproject')!==false)throw new DomainException('Makrolu belge yüklenemez.');$doc=rosterXml($files['word/document.xml']);if($doc->documentElement->namespaceURI!=='http://schemas.openxmlformats.org/wordprocessingml/2006/main'||$doc->documentElement->localName!=='document')throw new DomainException('Word içeriği geçersiz.');}
 else throw new DomainException('PDF veya Word (.docx) seç. Eski .doc dosyasını .docx olarak kaydet.');return $ext;
}
function documentStorage():string{
 $root=getenv('BMU_PRIVATE_STORAGE')?:dirname(__DIR__,3).'/bmu-private';if(!is_dir($root)&&!mkdir($root,0700,true))throw new RuntimeException('Dosya klasörü oluşturulamadı.');$path=realpath($root);$web=realpath(dirname(__DIR__,2));if(!$path||!$web||str_starts_with(strtolower(str_replace('\\','/',$path)).'/',strtolower(str_replace('\\','/',$web)).'/'))throw new RuntimeException('Dosyalar web kökünün dışında saklanmalı.');return $path;
}
