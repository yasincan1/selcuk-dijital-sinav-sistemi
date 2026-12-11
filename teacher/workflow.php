<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/exam-components.php';
function examSteps(string $active, int $offering=0, string $type='midterm', int $exam=0):void
{
    $steps=['select'=>'Ders ve sınav','settings'=>'Sınav ayarları','key'=>'Cevap anahtarı','files'=>'Dosyalar','analysis'=>'Analiz'];
    $links=['select'=>'./','settings'=>'./?course='.$offering.'&type='.urlencode($type),'key'=>'upload.php?exam='.$exam.'&step=key','files'=>'upload.php?exam='.$exam.'&step=files'];
    $activeIndex=array_search($active,array_keys($steps),true);
    echo '<nav class="exam-steps" aria-label="Sınav hazırlık adımları"><ol>';
    foreach($steps as $key=>$label){
        $index=array_search($key,array_keys($steps),true);$done=$index<$activeIndex;
        $class=$key===$active?'current':($done?'completed':'');
        echo '<li class="'.$class.'"'.($key===$active?' aria-current="step"':'').'>';
        $canLink=$done&&isset($links[$key])&&($key==='select'||($key==='settings'&&$offering>0)||$exam>0);
        if($canLink)echo '<a href="'.htmlspecialchars($links[$key],ENT_QUOTES,'UTF-8').'">';else echo '<span class="step-label">';
        echo '<span class="step-dot" aria-hidden="true">'.($done?'✓':'').'</span><span>'.$label.'</span>';
        echo $canLink?'</a>':'</span>';echo '</li>';
    }
    echo '</ol></nav>';
}
