<?php
declare(strict_types=1);

function improvementReportRows(array $suggestions, array $reviews, bool $approvedOnly=false): array
{
    $byQuestion=[];
    foreach($reviews as $review)$byQuestion[(int)$review['question_number']]=$review;
    $rows=[];
    foreach($suggestions as $suggestion){
        $number=(int)$suggestion['question'];$review=$byQuestion[$number]??null;
        if($approvedOnly&&$review===null)continue;
        $saved=$review?json_decode((string)($review['suggestion_json']??''),true):null;
        $source=is_array($saved)&&isset($saved['question'])?$saved:$suggestion;
        $codes=array_column($source['outcomes']??[],'code');
        $rows[]=['S'.$number,$source['rate'],implode(', ',$codes)?:'Eşleşmiş çıktı yok',
            $source['reason'],($source['action']??'').(isset($source['source'])?' ['.$source['source'].']':''),
            $review?(['accepted'=>'Kabul edildi','edited'=>'Düzenlendi'][$review['decision']]??'Öğretmen kararı'):'İnceleme bekliyor',
            $review['teacher_text']??'', $review['updated_at']??''];
        unset($byQuestion[$number]);
    }
    foreach($byQuestion as $number=>$review){
        $saved=json_decode((string)($review['suggestion_json']??''),true);
        $rows[]=$number===0?['Genel değerlendirme','','','', '', 'Öğretmen değerlendirmesi',$review['teacher_text'],$review['updated_at']]
            :['S'.$number,$saved['rate']??'',implode(', ',array_column($saved['outcomes']??[],'code')),$saved['reason']??'',$saved['action']??'',
              $review['decision']==='accepted'?'Kabul edildi':'Düzenlendi',$review['teacher_text'],$review['updated_at']];
    }
    return $rows;
}
