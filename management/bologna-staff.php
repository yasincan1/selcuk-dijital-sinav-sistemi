<?php
declare(strict_types=1);
require_once __DIR__.'/bologna-outcomes.php';
require_once __DIR__.'/bologna-fields.php';
function bolognaStaffNames(string $html):array {
 $dom=new DOMDocument();$previous=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.$html);libxml_clear_errors();libxml_use_internal_errors($previous);$xp=new DOMXPath($dom);$names=[];
 foreach($xp->query('//tr') as $tr){$cells=$xp->query('./td',$tr);if($cells->length<2)continue;$label=preg_replace('/\s+/u',' ',trim($cells->item(0)->textContent));if($label!=='Öğretim Elemanı')continue;
  $node=$cells->item(1);foreach($xp->query('.//br',$node) as $br)$br->parentNode->replaceChild($dom->createTextNode("\n"),$br);
  foreach(preg_split('/[\r\n;]+/u',$node->textContent) as $line){$name=preg_replace('/\s+/u',' ',trim($line));if($name!==''&&mb_strlen($name)<=150&&!in_array(mb_strtolower($name,'UTF-8'),['-','yok','belirtilmemiş'],true))$names[$name]=$name;}
 }return array_values($names);
}
function bolognaFetchStaff(array $rows,string $program):array {
 if(!preg_match('/^[a-z0-9_-]+$/D',$program))throw new DomainException('Bologna program adresi geçersiz.');
 set_time_limit(45);
 foreach(array_chunk(array_keys($rows),8) as $batch){$multi=curl_multi_init();$handles=[];
  foreach($batch as $i){$rows[$i]['instructors']=[];$rows[$i]['staff_status']='unavailable';$rows[$i]['outcome_status']='unavailable';$rows[$i]['outcomes']=[];$ref=$rows[$i]['reference'];if(!ctype_digit((string)$ref))continue;$url='https://bologna.selcuk.edu.tr/Home/IDersAyrinti?'.http_build_query(['id'=>$ref,'lang'=>'tr','programId'=>$program]);$rows[$i]['outcome_source']=$url;$ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15,CURLOPT_CONNECTTIMEOUT=>7,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_CAINFO=>dirname(__DIR__).'/config/cacert.pem']);curl_multi_add_handle($multi,$ch);$handles[$i]=$ch;}
  do{$status=curl_multi_exec($multi,$running);if($running)curl_multi_select($multi,1);}while($running&&$status===CURLM_OK);
  foreach($handles as $i=>$ch){$html=curl_multi_getcontent($ch);if(curl_getinfo($ch,CURLINFO_HTTP_CODE)===200&&$html){$rows[$i]=array_merge($rows[$i],bolognaOutcomeParse($html),bolognaDetailFields($html));$rows[$i]['outcome_hash']=hash('sha256',$html);$rows[$i]['instructors']=bolognaStaffNames($html);$rows[$i]['staff_status']=$rows[$i]['instructors']?'found':'empty';}curl_multi_remove_handle($multi,$ch);curl_close($ch);}curl_multi_close($multi);
 }return $rows;
}
