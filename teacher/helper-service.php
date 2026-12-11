<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/scope.php';
require_once __DIR__.'/test-functions.php';

/** Caller owns the transaction; assignment and audit succeed or fail together. */
function updateCourseHelper(mysqli $db,int $offering,int $actor,int $target,string $action,string $reason):void {
    if(!in_array($action,['assign','remove'],true))throw new DomainException('Geçersiz yardımcı işlemi.');
    if(mb_strlen($reason)<5||mb_strlen($reason)>1000||$target===$actor||$target<1)throw new DomainException('Başka bir öğretim elemanı ve işlem gerekçesi seç.');
    $course=testQuery($db,"SELECT d.faculty_id FROM course_offerings o JOIN course_departments cd ON cd.course_id=o.course_id JOIN departments d ON d.id=cd.department_id JOIN user_accounts a ON a.teacher_id=o.teacher_id AND a.role='teacher' JOIN offering_term_status tm ON tm.offering_id=o.id WHERE o.id=? AND a.id=? AND o.status='active' AND tm.status='open' FOR UPDATE",[$offering,$actor])->get_result()->fetch_assoc();
    if(!$course)throw new DomainException('Yalnızca sorumlu olduğun açık dönem derslerine yardımcı atayabilirsin.');
    $account=testQuery($db,"SELECT a.id,t.directory_status FROM user_accounts a JOIN teachers t ON t.id=a.teacher_id WHERE a.id=? AND a.role='teacher'",[$target])->get_result()->fetch_assoc();
    if(!$account)throw new DomainException('Hesap bulunamadı.');
    if($action==='assign'&&$account['directory_status']!=='active')throw new DomainException('Yalnız etkin öğretim elemanı yardımcı atanabilir.');
    if($action==='assign'&&!accountMayFaculty($db,$target,(int)$course['faculty_id']))throw new DomainException('Öğretim elemanı dersin fakültesi kapsamında değil.');
    $old=testQuery($db,'SELECT * FROM course_staff WHERE offering_id=? AND account_id=? FOR UPDATE',[$offering,$target])->get_result()->fetch_assoc();
    if($old&&$old['staff_type']==='instructor')throw new DomainException('Diğer sorumlu öğretim elemanının yetkisini değiştiremezsin.');
    if($action==='remove'){
        if(!$old)throw new DomainException('Kaldırılacak yardımcı ataması bulunamadı.');
        testQuery($db,"DELETE FROM course_staff WHERE offering_id=? AND account_id=? AND staff_type='assistant'",[$offering,$target]);
    }else testQuery($db,"INSERT INTO course_staff(offering_id,account_id,staff_type,assigned_by) VALUES (?,?,'assistant',?) ON DUPLICATE KEY UPDATE assigned_by=VALUES(assigned_by)",[$offering,$target,$actor]);
    $after=testQuery($db,'SELECT * FROM course_staff WHERE offering_id=? AND account_id=?',[$offering,$target])->get_result()->fetch_assoc();
    testQuery($db,'INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,after_json,reason,faculty_id) VALUES (?,?,?,?,?,?,?,?)',[$actor,'assistant_'.$action,'offering',$offering,json_encode($old,JSON_UNESCAPED_UNICODE),json_encode($after,JSON_UNESCAPED_UNICODE),$reason,(int)$course['faculty_id']]);
}
