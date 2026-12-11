<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/grading.php';
require_once __DIR__.'/test-functions.php';
function combinedCourseResult(array $row, ?array $rules=null):array {
 $base=['score'=>null,'letter'=>null,'point'=>null,'state'=>'Eksik not','missing'=>[],'source'=>null];
 if(!empty($row['exempt']))return array_merge($base,['state'=>'Muaf']);
 if(($row['letter_grade']??null)==='F')return array_merge($base,courseGrade(0,0,null,true),['state'=>'Devamsız başarısız']);
 $weights=componentWeights($rules);$grades=[];$used=[];
 foreach($weights as $key=>$weight){$v=$key==='final'?($row['resit']??$row['final']??null):($row[$key]??null);if($v!==null&&(!is_numeric($v)||!is_finite((float)$v)||$v<0||$v>100))throw new DomainException('Geçersiz onaylı sınav notu.');$grades[$key]=$v;if($weight>0){if($v===null)$base['missing'][]=$key==='final'?'Final / bütünleme':examTypes()[$key];else $used[]=$key==='final'&&($row['resit']??null)!==null?'Bütünleme':examTypes()[$key];}}
 if($base['missing'])return $base;
 $source=implode(' + ',$used);if($weights['final']>0&&!array_filter(array_intersect_key($weights,array_flip(['project','homework','practical','quiz']))))$source=isset($row['resit'])?'Bütünleme':'Final';
 $grade=courseGrade((float)($grades['midterm']??0),(float)($row['final']??0),isset($row['resit'])?(float)$row['resit']:null,false,$rules,$grades);
 return array_merge($base,$grade,['source'=>$source,'state'=>$grade['letter']==='DC'?'Şartlı geçer':($grade['letter']==='FF'?'Başarısız':'Yeterli')]);
}
function combinedSummary(array $rows):array {
 $s=['enrolled'=>count($rows),'complete'=>0,'missing'=>0,'exempt'=>0,'passed'=>0,'conditional'=>0,'failed'=>0,'absent'=>0,'mean'=>null,'min'=>null,'max'=>null,'pass_rate'=>null,'completion_rate'=>null,'letters'=>array_fill_keys(['AA','BA','BB','CB','CC','DC','FF','F'],0)];$scores=[];
 foreach($rows as $row){$g=$row['combined'];if($g['state']==='Muaf'){$s['exempt']++;continue;}if($g['score']===null){$s['missing']++;continue;}$s['complete']++;$scores[]=$g['score'];$s['letters'][$g['letter']]++;if($g['letter']==='DC')$s['conditional']++;elseif(in_array($g['letter'],['FF','F'],true)){$s['failed']++;if($g['letter']==='F')$s['absent']++;}else $s['passed']++;}
 if($scores){$s['mean']=array_sum($scores)/count($scores);$s['min']=min($scores);$s['max']=max($scores);$s['pass_rate']=100*$s['passed']/$s['complete'];}
 $den=$s['enrolled']-$s['exempt'];$s['completion_rate']=$den?100*$s['complete']/$den:null;return $s;
}
function combinedRows(mysqli $db,int $offering):array {
 $rows=testQuery($db,"SELECT s.id student_id,s.student_number,s.name,eg.exempt,eg.letter_grade,
 MAX(CASE WHEN e.exam_type='midterm' AND r.status='approved' THEN rt.total_points END) midterm,
 MAX(CASE WHEN e.exam_type='final' AND r.status='approved' THEN rt.total_points END) final,
 MAX(CASE WHEN e.exam_type='resit' AND r.status='approved' THEN rt.total_points END) resit,
 MAX(CASE WHEN e.exam_type='project' AND r.status='approved' THEN rt.total_points END) project,
 MAX(CASE WHEN e.exam_type='homework' AND r.status='approved' THEN rt.total_points END) homework,
 MAX(CASE WHEN e.exam_type='practical' AND r.status='approved' THEN rt.total_points END) practical,
 MAX(CASE WHEN e.exam_type='quiz' AND r.status='approved' THEN rt.total_points END) quiz,
 MAX(CASE WHEN r.id IS NOT NULL AND r.status<>'approved' THEN 1 ELSE 0 END) pending_publication
 FROM enrollments en JOIN students s ON s.id=en.student_id LEFT JOIN enrollment_grades eg ON eg.enrollment_id=en.id
 LEFT JOIN exams e ON e.offering_id=en.offering_id LEFT JOIN exam_results r ON r.exam_id=e.id AND r.student_id=s.id
 LEFT JOIN result_totals rt ON rt.id=r.id WHERE en.offering_id=?
 GROUP BY s.id,s.student_number,s.name,eg.exempt,eg.letter_grade ORDER BY s.student_number",[$offering])->get_result()->fetch_all(MYSQLI_ASSOC);
 $rules=offeringRules($db,$offering);foreach($rows as &$r)$r['combined']=combinedCourseResult($r,$rules);unset($r);return $rows;
}
