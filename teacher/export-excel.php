<?php
 declare(strict_types=1);
 require_once __DIR__.'/report-data.php';require_once __DIR__.'/excel-writer.php';
 $bytes=excelWorkbook($sheets);header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');header('Content-Disposition: attachment; filename="bmu-'.($reportKind==='improvement'?'iyilestirme':'analiz').'-'.($analysisId?'rapor-'.$analysisId:'sinav-'.$examId).'.xlsx"');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');header('Content-Length: '.strlen($bytes));echo $bytes;exit;
