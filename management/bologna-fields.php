<?php
declare(strict_types=1);
function bolognaDetailFields(string $html):array{
 $dom=new DOMDocument();$prev=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.$html);libxml_clear_errors();libxml_use_internal_errors($prev);$xp=new DOMXPath($dom);$out=['credit'=>null,'theory_hours'=>null,'practice_hours'=>null];
 foreach($xp->query('//table') as $table){$headers=$xp->query('./thead/tr',$table);foreach($headers as $tr){$cells=$xp->query('./td|./th',$tr);$data=$xp->query('./tbody/tr[1]/td',$table);if($cells->length!==$data->length)continue;
 foreach($cells as $i=>$cell){$label=preg_replace('/\s+/u',' ',trim($cell->textContent));$value=trim($data->item($i)->textContent);
 if($label==='Teorik Saati / Uygulama Saati'&&preg_match('/^(\d+(?:[.,]\d+)?)\s*\/\s*(\d+(?:[.,]\d+)?)$/D',$value,$m)){$out['theory_hours']=(float)str_replace(',','.',$m[1]);$out['practice_hours']=(float)str_replace(',','.',$m[2]);}
 if(in_array($label,['Kredi','Yerel Kredi','Dersin Kredisi'],true)&&preg_match('/^\d+(?:[.,]\d+)?$/D',$value))$out['credit']=(float)str_replace(',','.',$value);
 }}}
 return $out;
}
function bolognaValidateFields(array $row):array{
 $code=trim((string)($row['code']??''));$name=trim((string)($row['name']??''));$semester=filter_var($row['semester']??null,FILTER_VALIDATE_INT);
 if(!preg_match('/^[0-9A-Za-z_-]{1,30}$/D',$code)||!$name||mb_strlen($name)>190||$semester===false||$semester<1||$semester>16)throw new DomainException('Kod, ad veya yarıyıl geçersiz.');
 $out=['code'=>$code,'name'=>$name,'semester'=>$semester];foreach(['ects','credit'] as $field){$value=$row[$field]??null;if($field==='credit'&&($value===null||$value==='')){$out[$field]=null;continue;}$v=filter_var(str_replace(',','.',(string)$value),FILTER_VALIDATE_FLOAT);if($v===false||!is_finite($v)||$v<0||$v>100||($field==='ects'&&$v==0)||abs($v*100-round($v*100))>.000001)throw new DomainException('AKTS/kredi 0–100 arasında, en fazla iki ondalık olmalı; AKTS sıfır olamaz.');$out[$field]=$v;}return $out;
}
