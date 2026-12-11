<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';
function recordApplicationError(string $type,string $safeMessage):void{
 static $busy=false;if($busy)return;$busy=true;
 try{$db=database();$actor=isset($_SESSION['account_id'])?(int)$_SESSION['account_id']:null;$fac=null;if($actor){$sc=$db->prepare('SELECT IF(COUNT(DISTINCT faculty_id)=1,MIN(faculty_id),NULL) fid FROM account_faculty_scope WHERE account_id=?');$sc->bind_param('i',$actor);$sc->execute();$fac=$sc->get_result()->fetch_assoc()['fid'];}$path=mb_substr(explode('?',$_SERVER['REQUEST_URI']??'CLI')[0],0,255);$s=$db->prepare('INSERT INTO application_errors(actor_id,error_type,request_path,message,faculty_id) VALUES (?,?,?,?,?)');$s->bind_param('isssi',$actor,$type,$path,$safeMessage,$fac);$s->execute();$db->close();}catch(Throwable $ignored){}finally{$busy=false;}
}
function appErrorLog(string $message):void{error_log($message);recordApplicationError('handled_error','İşlem teknik bir hata nedeniyle tamamlanamadı. Ayrıntı sunucu günlüğündedir.');}
set_error_handler(function(int $type,string $message,string $file,int $line):bool{if(error_reporting()&$type)recordApplicationError('php_'.$type,basename($file).':'.$line.' konumunda PHP hatası.');return false;});
register_shutdown_function(function():void{$e=error_get_last();if($e&&in_array($e['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR],true))recordApplicationError('fatal',basename($e['file']).':'.$e['line'].' konumunda işlem durdu.');});
