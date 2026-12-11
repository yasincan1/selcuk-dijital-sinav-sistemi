<?php
 declare(strict_types=1);
 function rosterZip(string $bytes):array{
  if(strlen($bytes)>2097152)throw new DomainException('Excel dosyası en fazla 2 MB olabilir.');
  $end=strrpos($bytes,"PK\x05\x06");if($end===false||strlen($bytes)-$end<22)throw new DomainException('Geçerli bir XLSX dosyası seç.');
  $e=unpack('vdisk/vstart/ventriesDisk/ventries/Vsize/Voffset/vcomment',substr($bytes,$end+4,18));
  if($e['disk']||$e['start']||$e['entries']>1000||$e['offset']+$e['size']>$end)throw new DomainException('Excel paketi desteklenmiyor veya çok büyük.');
  $offset=$e['offset'];$files=[];$expanded=0;
  for($i=0;$i<$e['entries'];$i++){
   if(substr($bytes,$offset,4)!=="PK\x01\x02")throw new DomainException('Excel paket dizini bozuk.');
   $h=unpack('vmade/vneeded/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vsize/vname/vextra/vcomment/vdisk/vinternal/Vexternal/Voffset',substr($bytes,$offset+4,42));$name=substr($bytes,$offset+46,$h['name']);$offset+=46+$h['name']+$h['extra']+$h['comment'];
   if(($h['flags']&1)||!in_array($h['method'],[0,8],true)||$h['size']>16777216||($expanded+=$h['size'])>33554432||isset($files[$name]))throw new DomainException('Şifreli veya aşırı büyük Excel paketi desteklenmiyor.');
   if(substr($bytes,$h['offset'],4)!=="PK\x03\x04")throw new DomainException('Excel dosyası bozuk.');
   $local=unpack('vname/vextra',substr($bytes,$h['offset']+26,4));$start=$h['offset']+30+$local['name']+$local['extra'];if($start+$h['compressed']>strlen($bytes))throw new DomainException('Eksik Excel içeriği.');
   $raw=substr($bytes,$start,$h['compressed']);$data=$h['method']===8?@gzinflate($raw,16777216):$raw;
   if($data===false||strlen($data)!==$h['size']||sprintf('%u',crc32($data))!==sprintf('%u',$h['crc']))throw new DomainException('Excel paket bütünlüğü doğrulanamadı.');$files[$name]=$data;
  }
  return $files;
 }
 function rosterXml(string $xml):DOMDocument{
  if(stripos($xml,'<!DOCTYPE')!==false||stripos($xml,'<!ENTITY')!==false)throw new DomainException('Excel XML içeriği güvenli değil.');
  $dom=new DOMDocument();$old=libxml_use_internal_errors(true);$ok=$dom->loadXML($xml,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($old);if(!$ok)throw new DomainException('Excel XML verisi okunamadı.');return $dom;
 }
 function rosterXPath(DOMDocument $dom):DOMXPath{$x=new DOMXPath($dom);$x->registerNamespace('s','http://schemas.openxmlformats.org/spreadsheetml/2006/main');return $x;}
 function rosterWorkbook(string $bytes):array{
  $files=rosterZip($bytes);if(!isset($files['xl/workbook.xml'],$files['xl/_rels/workbook.xml.rels']))throw new DomainException('XLSX çalışma kitabı bulunamadı.');
  $strings=[];if(isset($files['xl/sharedStrings.xml'])){$dom=rosterXml($files['xl/sharedStrings.xml']);$x=rosterXPath($dom);foreach($x->query('//s:si') as $si){$str='';foreach($x->query('.//s:t',$si) as $t)$str.=$t->textContent;$strings[]=$str;}}
  $formats=[];$styles=[];if(isset($files['xl/styles.xml'])){$x=rosterXPath(rosterXml($files['xl/styles.xml']));foreach($x->query('//s:numFmts/s:numFmt') as $f)$formats[$f->getAttribute('numFmtId')]=$f->getAttribute('formatCode');foreach($x->query('//s:cellXfs/s:xf') as $f)$styles[]=$formats[$f->getAttribute('numFmtId')]??'';}
  $relationships=[];$rels=rosterXml($files['xl/_rels/workbook.xml.rels']);foreach($rels->getElementsByTagName('Relationship') as $r){if($r->getAttribute('TargetMode')==='External')continue;$target=$r->getAttribute('Target');$path=str_starts_with($target,'/')?substr($target,1):'xl/'.$target;$parts=[];foreach(explode('/',$path) as $part){if($part==='..'){array_pop($parts);}elseif($part!=='.'&&$part!=='')$parts[]=$part;}$relationships[$r->getAttribute('Id')]=implode('/',$parts);}
  $workbook=rosterXml($files['xl/workbook.xml']);$x=rosterXPath($workbook);$sheets=[];
  foreach($x->query('//s:sheets/s:sheet') as $sheet){if(count($sheets)>=20)throw new DomainException('En fazla 20 sayfalı dosya kullan.');$rid=$sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships','id');$path=$relationships[$rid]??'';if(!isset($files[$path]))throw new DomainException('Excel sayfası bulunamadı.');$dx=rosterXPath(rosterXml($files[$path]));$rows=[];$maxcol=0;
   foreach($dx->query('//s:sheetData/s:row') as $row){$cells=[];$errors=[];foreach($dx->query('s:c',$row) as $cell){$ref=$cell->getAttribute('r');if(!preg_match('/^([A-Z]+)[0-9]+$/D',$ref,$m))throw new DomainException('Hücre adresi geçersiz.');$col=0;foreach(str_split($m[1]) as $letter)$col=$col*26+ord($letter)-64;$col--;if($col>=64)throw new DomainException('Sınıf listesi en fazla 64 sütun içerebilir.');$maxcol=max($maxcol,$col+1);$type=$cell->getAttribute('t');$value='';$v=$dx->query('s:v',$cell)->item(0)?->textContent??'';
    if($type==='s'){$value=$strings[(int)$v]??'';}elseif($type==='inlineStr'){foreach($dx->query('s:is//s:t',$cell) as $t)$value.=$t->textContent;}else $value=$v;
    if($dx->query('s:f',$cell)->length)$errors[$col]='Formül içeren hücre yerine sabit değer kullan.';
    if($type==='e'||$type==='b')$errors[$col]='Hatalı veya mantıksal hücre.';
    if(($type===''||$type==='n')&&$v!==''){
     if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v!=floor((float)$v)||strlen(sprintf('%.0f',(float)$v))>15)$errors[$col]='Numara uzun/ondalıklı. Hücreyi Excel’de metin olarak düzenle.';
     else{$value=sprintf('%.0f',(float)$v);$mask=$styles[(int)$cell->getAttribute('s')]??'';if(preg_match('/^0{1,30}$/D',$mask))$value=str_pad($value,strlen($mask),'0',STR_PAD_LEFT);}
    }
    if(mb_strlen($value)>1000)throw new DomainException('Çok uzun hücre içeriği.');$cells[$col]=trim($value);
   }
   if(!array_filter($cells,fn($v)=>$v!==''))continue;$rows[]=['line'=>(int)$row->getAttribute('r'),'cells'=>$cells,'errors'=>$errors];if(count($rows)>2001)throw new DomainException('Excel sayfasında en fazla 2000 öğrenci ve bir başlık satırı olabilir.');
   }$sheets[]=['name'=>$sheet->getAttribute('name'),'columns'=>$maxcol,'rows'=>$rows];
  }
  if(!$sheets)throw new DomainException('Çalışma kitabında sayfa yok.');return $sheets;
 }
 function rosterMapping(array $sheet,int $number,int $name,bool $header):array{
  if($number===$name||$number<0||$name<0||max($number,$name)>=$sheet['columns'])throw new DomainException('Numara ve ad-soyad için farklı sütunlar seç.');
  $roster=[];$errors=[];$rows=$header?array_slice($sheet['rows'],1):$sheet['rows'];
  foreach($rows as $row){$num=$row['cells'][$number]??'';$student=$row['cells'][$name]??'';$problem=$row['errors'][$number]??$row['errors'][$name]??null;
   if(!$problem&&(!preg_match('/^[0-9]{1,30}$/D',$num)||$student===''||mb_strlen($student)>150||str_contains($student,';')))$problem='Numara eksik/geçersiz veya ad-soyad eksik/çok uzun.';
   if(!$problem&&isset($roster[$num]))$problem='Tekrarlanan öğrenci numarası: '.$num;
   if($problem){$errors[]='Satır '.$row['line'].': '.$problem;continue;}$roster[$num]=['number'=>$num,'name'=>$student];
  }
  if(!$rows)$errors[]='Öğrenci satırı bulunamadı.';if(count($rows)>2000)$errors[]='En fazla 2000 öğrenci yüklenebilir.';
  return ['roster'=>$roster,'errors'=>$errors];
 }