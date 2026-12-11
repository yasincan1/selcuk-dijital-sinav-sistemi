<?php
require_once __DIR__.'/common.php';
if ($isDean) { http_response_code(403); exit('Bölüm raporları yalnız bölüm başkanına açıktır.'); }
require_once __DIR__.'/report-functions.php';
$db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY|MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
$departments=array_values(array_filter($db->query('SELECT d.id,d.name,d.faculty_id,f.name faculty FROM departments d JOIN faculties f ON f.id=d.faculty_id ORDER BY f.name,d.name')->fetch_all(MYSQLI_ASSOC),fn($d)=>mayDepartment((int)$d['id'])));
$faculties=[];foreach($departments as $d)$faculties[$d['faculty_id']]=$d['faculty'];
$terms=$db->query("SELECT id,academic_year,semester FROM academic_terms ORDER BY academic_year DESC,FIELD(semester,'summer','spring','fall')")->fetch_all(MYSQLI_ASSOC);
$term=(int)($_GET['term']??($terms[0]['id']??0));$faculty=(int)($_GET['faculty']??0);$department=(int)($_GET['department']??0);
$selectedTerm=null;foreach($terms as $t)if((int)$t['id']===$term)$selectedTerm=$t;
if(($term&&!$selectedTerm)||($faculty&&!isset($faculties[$faculty]))||($department&&!in_array($department,array_map('intval',array_column($departments,'id')),true))){http_response_code(404);exit('Rapor kapsamı bulunamadı veya erişim yetkin yok.');}
if($department&&$faculty){foreach($departments as $d)if((int)$d['id']===$department&&(int)$d['faculty_id']!==$faculty){http_response_code(400);exit('Bölüm seçilen fakülteye ait değil.');}}
$offerings=$term?managementOfferings($db,$actor,$term,$faculty,$department):[];$allRows=[];
foreach($offerings as &$o){$o['rows']=combinedRows($db,(int)$o['id']);$o['summary']=combinedSummary($o['rows']);$allRows=array_merge($allRows,$o['rows']);}unset($o);
$summary=combinedSummary($allRows);$departmentGroups=managementGroups($offerings,'department');$facultyGroups=managementGroups($offerings,'faculty');$db->commit();header('Cache-Control: private, no-store');
