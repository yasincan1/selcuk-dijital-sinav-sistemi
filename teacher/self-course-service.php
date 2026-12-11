<?php
declare(strict_types=1);

function selfCourseQuery(mysqli $db, string $sql, array $values = []): mysqli_stmt {
    $statement=$db->prepare($sql);
    if($values)$statement->bind_param(str_repeat('s',count($values)),...$values);
    $statement->execute();
    return $statement;
}

function selfCourseDepartments(mysqli $db,int $actor):array {
    return selfCourseQuery($db,"SELECT d.id,d.name,f.name faculty FROM departments d
        JOIN faculties f ON f.id=d.faculty_id
        JOIN account_faculties af ON af.faculty_id=f.id AND af.account_id=?
        ORDER BY f.name,d.name",[$actor])->get_result()->fetch_all(MYSQLI_ASSOC);
}

function selfCourseTerms(mysqli $db,int $actor):array {
    return selfCourseQuery($db,"SELECT DISTINCT t.id,t.academic_year,t.semester FROM academic_terms t
        JOIN term_management tm ON tm.term_id=t.id AND tm.status='open'
        JOIN faculty_terms ft ON ft.term_id=t.id AND ft.status='open'
        JOIN account_faculties af ON af.faculty_id=ft.faculty_id AND af.account_id=?
        ORDER BY t.academic_year DESC,FIELD(t.semester,'fall','spring','summer')",[$actor])->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Caller owns the transaction; course, offering and audit are saved together. */
function createSelfCourse(mysqli $db,int $actor,string $code,string $name,int $department,int $term):int {
    $code=mb_strtoupper(trim($code),'UTF-8');$name=trim($name);
    if(!preg_match('/^[A-Z0-9-]{3,30}$/D',$code))throw new DomainException('Ders kodu 3–30 harf, rakam veya kısa çizgi içermeli.');
    if(mb_strlen($name)<3||mb_strlen($name)>190)throw new DomainException('Ders adı 3–190 karakter olmalı.');
    $teacher=selfCourseQuery($db,"SELECT a.teacher_id,t.directory_status FROM user_accounts a
        JOIN teachers t ON t.id=a.teacher_id WHERE a.id=? AND a.role='teacher' FOR UPDATE",[$actor])->get_result()->fetch_assoc();
    if(!$teacher||$teacher['directory_status']!=='active')throw new DomainException('Yalnız etkin öğretmen hesabı ders oluşturabilir.');
    $scope=selfCourseQuery($db,"SELECT d.faculty_id FROM departments d
        JOIN account_faculties af ON af.faculty_id=d.faculty_id AND af.account_id=?
        JOIN faculty_terms ft ON ft.faculty_id=d.faculty_id AND ft.term_id=? AND ft.status='open'
        JOIN term_management tm ON tm.term_id=ft.term_id AND tm.status='open'
        WHERE d.id=? FOR UPDATE",[$actor,$term,$department])->get_result()->fetch_assoc();
    if(!$scope)throw new DomainException('Bölüm veya dönem açık değil ya da fakülte yetki kapsamının dışında.');
    if(selfCourseQuery($db,'SELECT 1 FROM courses WHERE code=?',[$code])->get_result()->num_rows)
        throw new DomainException('Bu ders kodu zaten kayıtlı. Var olan ders için bölüm başkanına başvur.');
    selfCourseQuery($db,'INSERT INTO courses(code,name) VALUES (?,?)',[$code,$name]);
    $course=(int)$db->insert_id;
    selfCourseQuery($db,'INSERT INTO course_departments(course_id,department_id) VALUES (?,?)',[$course,$department]);
    selfCourseQuery($db,"INSERT INTO course_offerings(course_id,term_id,teacher_id,section,status)
        VALUES (?,?,?,'A','active')",[$course,$term,(int)$teacher['teacher_id']]);
    $offering=(int)$db->insert_id;
    selfCourseQuery($db,"INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,after_json,reason,faculty_id)
        VALUES (?,'self_create_course','offering',?,NULL,?,?,?)",[
            $actor,$offering,json_encode(['course_id'=>$course,'code'=>$code,'name'=>$name,'department_id'=>$department,'term_id'=>$term],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
            'Öğretmen kendi dersini oluşturdu.',(int)$scope['faculty_id']
        ]);
    return $offering;
}
