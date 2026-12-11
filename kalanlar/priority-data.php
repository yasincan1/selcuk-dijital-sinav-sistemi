<?php
declare(strict_types=1);

/** Keep the delivery list complete and preserve the source document's stage order. */
function deliveryPriorityData(array $canonical,array $status,array $requirements):array {
    $problems=[];$statusGroups=[];
    foreach($status['groups']??[] as $group){
        if(isset($statusGroups[$group['id']]))$problems[]='Yinelenen bölüm: '.$group['id'];
        $statusGroups[$group['id']]=$group;
    }
    $expectedCount=0;$seen=[];
    foreach($canonical as $group){
        $id=$group['id'];$expected=$group['tasks'];$actual=$statusGroups[$id]['tasks']??null;
        if($actual===null){$problems[]='Eksik bölüm: '.$id;continue;}
        if(count($actual)!==count($expected))$problems[]=$id.' görev sayısı farklı';
        foreach($expected as $index=>$title){
            $expectedCount++;$task=$actual[$index]??null;$taskId=$id.'-'.($index+1);
            if(!$task||!str_starts_with((string)($task['id']??''),$id.'-')||$task['title']!==$title){$problems[]='Eksik/değiştirilmiş görev: '.$taskId;continue;}
            $taskId=$task['id'];if(isset($seen[$taskId]))$problems[]='Yinelenen görev: '.$taskId;
            if(!in_array($task['status'],['done','partial','missing'],true)||!in_array($task['test'],['passed','partial','pending','not_ready'],true))$problems[]='Geçersiz durum: '.$taskId;
            $seen[$taskId]=true;
        }
    }
    foreach($statusGroups as $id=>$group){
        if(!in_array($id,array_column($canonical,'id'),true))$problems[]='Kaynakta olmayan bölüm: '.$id;
        foreach($group['tasks']??[] as $task)if(!isset($seen[$task['id']??'']))$problems[]='Kaynakta olmayan veya yinelenen görev: '.($task['id']??'?');
    }
    $stageRows=[];
    foreach($requirements['sections']??[] as $section)if($section['id']==='section7')foreach($section['blocks'] as $block)if($block['type']==='table')$stageRows=array_slice($block['rows'],1);
    if(count($stageRows)!==7)$problems[]='Yönergedeki geliştirme aşamaları eksik/değişmiş';
    $stageTasks=$statusGroups['group11']['tasks']??[];$stages=[];
    foreach($stageRows as $index=>$row){
        $task=$stageTasks[$index]??null;$priority=$row[2]??'';
        if(($row[0]??'')!==(string)($index+1)||!in_array($priority,['Kritik','Yüksek'],true)||!$task||!str_contains($task['title'],'['.$priority.']'))$problems[]='Geliştirme sırası uyuşmuyor: '.($index+1);
        $stages[]=['number'=>$index+1,'title'=>$row[1]??'','priority'=>$priority,'task'=>$task];
    }
    $open=0;$acceptance=0;
    foreach($statusGroups as $group)foreach($group['tasks']??[] as $task){
        if($task['status']!=='done'||$task['test']!=='passed')$open++;
        if($group['id']==='group12'&&$task['test']!=='passed')$acceptance++;
    }
    return ['problems'=>array_values(array_unique($problems)),'expected_count'=>$expectedCount,'actual_count'=>array_sum(array_map(static fn($g)=>count($g['tasks']??[]),$statusGroups)),'stages'=>$stages,'open_count'=>$open,'acceptance_count'=>$acceptance];
}
