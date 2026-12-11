<?php
 declare(strict_types=1);
 require_once __DIR__.'/report-data.php';require_once __DIR__.'/word-writer.php';
 $title=$reportMeta['code'].' '.$reportMeta['name'].' | '.$reportMeta['academic_year'].' '.$semester.' | '.$type;
 $bytes=wordReport($meta,$sheets,$title,false,$reportKind==='improvement'?'Öğretmen Onaylı İyileştirme Raporu':null);header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');header('Content-Disposition: attachment; filename="bmu-'.($reportKind==='improvement'?'iyilestirme':'analiz').'-'.($analysisId?'rapor-'.$analysisId:'sinav-'.$examId).'.docx"');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');header('Content-Length: '.strlen($bytes));echo $bytes;exit;
