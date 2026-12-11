<?php
declare(strict_types=1);

function improvementTermOrder(string $academicYear,string $semester):int
{
    $start=(int)substr($academicYear,0,4);
    return $start*3+(['fall'=>0,'spring'=>1,'summer'=>2][$semester]??-1);
}

function improvementDelta($baseline,$observed):?float
{
    return $baseline===null||$observed===null?null:round((float)$observed-(float)$baseline,2);
}

function improvementAssessmentLabel(string $assessment):string
{
    return ['improved'=>'İyileşme gözlendi','unchanged'=>'Belirgin değişim yok','declined'=>'Gerileme gözlendi','inconclusive'=>'Henüz değerlendirilemedi'][$assessment]??'Bilinmiyor';
}

function improvementActionReportRows(array $actions):array
{
    $rows=[];
    foreach($actions as $action){
        $codes=json_decode((string)$action['outcome_codes_json'],true)?:[];
        $term=$action['academic_year']?$action['academic_year'].' '.(['fall'=>'Güz','spring'=>'Bahar','summer'=>'Yaz'][$action['semester']]??$action['semester']).' / '.$action['section']:'Henüz izlenmedi';
        $rows[]=[(int)$action['source_question_number']?'S'.$action['source_question_number']:'Genel',
            $action['action_text'],$action['baseline_rate']===null?'—':(float)$action['baseline_rate'],
            implode(', ',$codes)?:'—',$term,$action['observed_rate']===null?'—':(float)$action['observed_rate'],
            improvementDelta($action['baseline_rate'],$action['observed_rate'])??'—',
            $action['assessment']?improvementAssessmentLabel($action['assessment']).' · '.$action['evidence']:'—'];
    }
    return $rows;
}
