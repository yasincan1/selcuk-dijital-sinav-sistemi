<?php
require_once __DIR__.'/common.php';
require_once dirname(__DIR__).'/teacher/test-functions.php';
require_once dirname(__DIR__).'/config/password-policy.php';
function localDepartment(int $id):void{global $db;if(!mayDepartment($id)||!mq($db,'SELECT id FROM departments WHERE id=?',[$id])->get_result()->num_rows)throw new DomainException('Bu bölüm için yetkin yok.');}
function localPassword(string $password,string $repeat):string{if($password!==$repeat)throw new DomainException('Şifreler eşleşmiyor.');return accountPasswordHash($password);}
function localReset(int $dept,int $id,string $hash,string $reason):void{
 global $db;localDepartment($dept);
 $a=mq($db,"SELECT id,role,password_hash FROM user_accounts WHERE id=? FOR UPDATE",[$id])->get_result()->fetch_assoc();
 if(!$a||$a['role']!=='teacher')throw new DomainException('Yalnız bölümün öğretmen hesapları yönetilebilir.');
 $scope=array_map('intval',array_column(mq($db,'SELECT department_id FROM account_department_scope WHERE account_id=?',[$id])->get_result()->fetch_all(MYSQLI_ASSOC),'department_id'));
 if(!in_array($dept,$scope,true))throw new DomainException('Hesap bu bölüme ait değil.');
 foreach($scope as $d)if(!mayDepartment($d))throw new DomainException('Bu hesap başka bölümlerde de yetkili; şifre bu bölümden sıfırlanamaz.');
 mq($db,'UPDATE user_accounts SET password_hash=?,must_change_password=1 WHERE id=?',[$hash,$id]);auditEvent($db,'reset_password','account',$id,['hash_fingerprint'=>hash('sha256',(string)$a['password_hash'])],['hash_fingerprint'=>hash('sha256',$hash),'must_change_password'=>1],$reason);
}
function localOffering(int $dept,int $id,bool $write=false):array{
 global $db;localDepartment($dept);$o=mq($db,'SELECT o.*,c.name,c.code,t.academic_year,t.semester,tm.status term_status FROM course_offerings o JOIN courses c ON c.id=o.course_id JOIN course_departments cd ON cd.course_id=c.id JOIN academic_terms t ON t.id=o.term_id JOIN offering_term_status tm ON tm.offering_id=o.id WHERE o.id=? AND cd.department_id=?'.($write?' FOR UPDATE':''),[$id,$dept])->get_result()->fetch_assoc();
 if(!$o)throw new DomainException('Ders bu bölümde bulunamadı.');if($write&&($o['status']!=='active'||$o['term_status']!=='open'))throw new DomainException('Kapalı/arşiv dönemde öğrenci listesi değiştirilemez.');return $o;
}
function localImport(int $dept,int $id,array $roster,string $reason):int{
 global $db;localOffering($dept,$id,true);$added=0;
 foreach($roster as $row){$student=mq($db,'SELECT id,name FROM students WHERE student_number=? FOR UPDATE',[$row['number']])->get_result()->fetch_assoc();
 if($student&&testName($student['name'])!==testName($row['name']))throw new DomainException('Öğrenci numarası mevcut adla uyuşmuyor: '.$row['number'].'. Listeyi düzelt; mevcut isim değiştirilmedi.');
 if(!$student){mq($db,'INSERT INTO students(student_number,name) VALUES (?,?)',[$row['number'],$row['name']]);$student=['id'=>$db->insert_id];}
 $s=mq($db,'INSERT IGNORE INTO enrollments(offering_id,student_id) VALUES (?,?)',[$id,$student['id']]);if($s->affected_rows){$added++;auditEvent($db,'enroll_student','enrollment',(int)$db->insert_id,null,['offering_id'=>$id,'student_id'=>$student['id']],$reason);}
 }return $added;
}
