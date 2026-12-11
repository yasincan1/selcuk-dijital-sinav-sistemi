<?php
declare(strict_types=1);

function offeringOutcomeDefinitions(mysqli $db, int $offering): ?array
{
    $stmt=$db->prepare("SELECT v.version_id,v.snapshot_json FROM exam_outcome_versions v JOIN exams e ON e.id=v.exam_id WHERE e.offering_id=? AND EXISTS(SELECT 1 FROM exam_results r WHERE r.exam_id=e.id AND r.status='approved') ORDER BY v.created_at DESC,v.exam_id DESC");
    $stmt->bind_param('i',$offering);$stmt->execute();$rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    if(!$rows)return null;
    $versions=array_values(array_unique(array_map('intval',array_column($rows,'version_id'))));
    $snapshot=json_decode($rows[0]['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
    return ['version'=>(int)$rows[0]['version_id'],'outcomes'=>$snapshot['outcomes']??[],'multiple_versions'=>count($versions)>1];
}

function outcomeDefinitionDiff(array $selected, array $previous): array
{
    $index=static function(array $rows):array{
        $map=[];foreach($rows as $row){$code=trim((string)($row['code']??''));if($code!=='')$map[$code]=trim((string)($row['description']??''));}return $map;
    };
    $now=$index($selected);$old=$index($previous);$added=[];$removed=[];$changed=[];
    foreach($now as $code=>$description){if(!array_key_exists($code,$old))$added[]=['code'=>$code,'new'=>$description];elseif($old[$code]!==$description)$changed[]=['code'=>$code,'old'=>$old[$code],'new'=>$description];}
    foreach($old as $code=>$description)if(!array_key_exists($code,$now))$removed[]=['code'=>$code,'old'=>$description];
    return ['added'=>$added,'removed'=>$removed,'changed'=>$changed];
}
