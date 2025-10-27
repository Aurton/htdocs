<?php
header('Content-Type: application/json; charset=UTF-8');
$base = __DIR__.'/../../storage/tasks';
$up = $base.'/files';
if (!is_dir($up)) mkdir($up, 0777, true);

if (!isset($_FILES['file'])) { http_response_code(400); echo json_encode(array('ok'=>false)); exit; }
$fn = $_FILES['file']['name'];
$tmp = $_FILES['file']['tmp_name'];
$dst = $up.'/'.date('Ymd_His').'_'.mt_rand(1000,9999).'_'.preg_replace('/[^A-Za-z0-9_.-]+/','_', $fn);
if (!is_uploaded_file($tmp)) { http_response_code(400); echo json_encode(array('ok'=>false)); exit; }
if (!move_uploaded_file($tmp, $dst)) { http_response_code(500); echo json_encode(array('ok'=>false)); exit; }

echo json_encode(array('ok'=>true,'name'=>$fn,'path'=>str_replace(__DIR__.'/../../','../',$dst)), JSON_UNESCAPED_UNICODE);