<?php
declare(strict_types=1);
require_once __DIR__.'/test-functions.php';

function programOutcomeValidateLinks(array $links,array $courseIds,array $programIds):void
{
    $validCourse=array_fill_keys(array_map('intval',$courseIds),true);
    $validProgram=array_fill_keys(array_map('intval',$programIds),true);
    $seen=[];$totals=[];$primary=[];
    foreach($links as $link){
        $course=(int)($link['course_outcome_id']??0);$program=(int)($link['program_outcome_id']??0);
        $share=(int)($link['share_basis']??0);$type=(string)($link['relation_type']??'');
        if(!isset($validCourse[$course],$validProgram[$program])||$share<1||$share>10000||!in_array($type,['primary','secondary'],true)||isset($seen[$course][$program]))throw new DomainException('Ders–program çıktısı bağlantısı geçersiz.');
        $seen[$course][$program]=true;$totals[$course]=($totals[$course]??0)+$share;$primary[$course]=($primary[$course]??0)+($type==='primary'?1:0);
    }
    foreach($totals as $course=>$total)if($total!==10000||$primary[$course]!==1)throw new DomainException('Her eşleşen ders çıktısı için toplam pay %100 ve bir birincil program çıktısı olmalı.');
}

function programOutcomeBindingSnapshot(mysqli $db,int $examId,int $mapId):array
{
    $map=testQuery($db,'SELECT m.id,m.course_version_id,m.program_version_id,m.department_id FROM course_program_outcome_maps m JOIN exam_outcome_versions ev ON ev.version_id=m.course_version_id AND ev.exam_id=? WHERE m.id=?',[$examId,$mapId])->get_result()->fetch_assoc();
    if(!$map)throw new DomainException('Program eşleştirme sürümü, sınavın sabit ders çıktısı sürümüyle uyuşmuyor.');
    $course=testQuery($db,'SELECT id,code,description FROM learning_outcomes WHERE version_id=? ORDER BY id',[$map['course_version_id']])->get_result()->fetch_all(MYSQLI_ASSOC);
    $program=testQuery($db,'SELECT id,code,description FROM program_outcomes WHERE version_id=? ORDER BY id',[$map['program_version_id']])->get_result()->fetch_all(MYSQLI_ASSOC);
    $links=testQuery($db,'SELECT course_outcome_id,program_outcome_id,share_basis,relation_type FROM course_program_outcome_links WHERE map_id=? ORDER BY course_outcome_id,program_outcome_id',[$mapId])->get_result()->fetch_all(MYSQLI_ASSOC);
    if(!$course||!$program||!$links)throw new DomainException('Program çıktısı bağlantısı boş olamaz.');
    programOutcomeValidateLinks($links,array_column($course,'id'),array_column($program,'id'));
    return ['map_id'=>(int)$mapId,'department_id'=>(int)$map['department_id'],'course_version_id'=>(int)$map['course_version_id'],'program_version_id'=>(int)$map['program_version_id'],'course_outcomes'=>$course,'program_outcomes'=>$program,'links'=>$links];
}

function programOutcomeProjection(array $courseReport,array $snapshot,float $threshold=60):array
{
    if(!is_finite($threshold)||$threshold<0||$threshold>100)throw new DomainException('Başarı eşiği geçersiz.');
    $courseItems=$courseReport['items']??[];$programRows=$snapshot['program_outcomes']??[];$links=$snapshot['links']??[];
    programOutcomeValidateLinks($links,array_keys($courseItems),array_column($programRows,'id'));
    $items=[];foreach($programRows as $row)$items[(int)$row['id']]=['id'=>(int)$row['id'],'code'=>$row['code'],'description'=>$row['description'],'max'=>0.0,'course_outcomes'=>[],'rates'=>[]];
    $byCourse=[];foreach($links as $link){$cid=(int)$link['course_outcome_id'];$pid=(int)$link['program_outcome_id'];$share=(int)$link['share_basis']/10000;$byCourse[$cid][$pid]=$share;$items[$pid]['max']+=(float)$courseItems[$cid]['max']*$share;$items[$pid]['course_outcomes'][]=$courseItems[$cid]['code'];}
    foreach($items as &$item)$item['course_outcomes']=array_values(array_unique($item['course_outcomes']));unset($item);
    $students=[];foreach(($courseReport['students']??[]) as $student){$earned=array_fill_keys(array_keys($items),0.0);$available=array_fill_keys(array_keys($items),0.0);foreach($byCourse as $cid=>$programShares){$cell=$student['cells'][$cid]??null;if(!$cell)throw new DomainException('Öğrencinin ders çıktısı puanı eksik.');foreach($programShares as $pid=>$share){$earned[$pid]+=(float)($cell['earned']??0)*$share;$available[$pid]+=(float)$cell['max']*$share;}}$cells=[];foreach($items as $pid=>&$item){$rate=$available[$pid]>0?100*$earned[$pid]/$available[$pid]:null;if($rate!==null)$item['rates'][]=$rate;$cells[$pid]=['earned'=>$available[$pid]>0?$earned[$pid]:null,'max'=>$available[$pid],'rate'=>$rate,'status'=>$rate===null?'Ölçülmedi':($rate+1e-9>=$threshold?'Yeterli':'Eksik')];}unset($item);$students[]=['student_id'=>$student['student_id']??null,'cells'=>$cells];}
    foreach($items as &$item){$n=count($item['rates']);$item['mean']=$n?array_sum($item['rates'])/$n:null;$item['reached']=$n?count(array_filter($item['rates'],static fn($rate)=>$rate+1e-9>=$threshold)):0;$item['reached_rate']=$n?100*$item['reached']/$n:null;$item['status']=$item['max']<=0?'Ölçülmedi':($n===0?'Yetersiz veri':($item['mean']+1e-9>=$threshold?'Yeterli':'Eksik'));unset($item['rates']);}unset($item);
    $unmapped=0;foreach($courseItems as $cid=>$item)if(($item['max']??0)>0&&!isset($byCourse[(int)$cid]))$unmapped++;
    return ['items'=>$items,'students'=>$students,'n'=>count($students),'unmapped_course_outcomes'=>$unmapped,'threshold'=>$threshold];
}
