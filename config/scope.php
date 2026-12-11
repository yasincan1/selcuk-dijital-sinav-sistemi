<?php
declare(strict_types=1);
function scopeIds(mysqli $db,int $actor,string $table,string $column):array{
 if(!in_array($table,['account_faculties','account_faculty_scope'],true)||!in_array($column,['faculty_id'],true))throw new LogicException('Invalid scope');$s=$db->prepare("SELECT $column FROM $table WHERE account_id=?");$s->bind_param('i',$actor);$s->execute();return array_map('intval',array_column($s->get_result()->fetch_all(MYSQLI_ASSOC),$column));
}
function deanMayFaculty(mysqli $db,int $actor,int $faculty):bool{return in_array($faculty,scopeIds($db,$actor,'account_faculties','faculty_id'),true);}
function accountMayFaculty(mysqli $db,int $account,int $faculty):bool{
 if($account<1||$faculty<1)return false;
 $s=$db->prepare('SELECT 1 FROM account_faculty_scope WHERE account_id=? AND faculty_id=? LIMIT 1');
 $s->bind_param('ii',$account,$faculty);$s->execute();return (bool)$s->get_result()->fetch_row();
}
function deanMayAccount(mysqli $db,int $actor,int $target):bool{
 $s=$db->prepare('SELECT role FROM user_accounts WHERE id=?');$s->bind_param('i',$target);$s->execute();$a=$s->get_result()->fetch_assoc();if(!$a)return false;if($a['role']==='dean')return $target===$actor;
 $allowed=scopeIds($db,$actor,'account_faculties','faculty_id');$scope=scopeIds($db,$target,'account_faculty_scope','faculty_id');return (bool)$scope&&!array_diff($scope,$allowed);
}
