<?php
header('Content-Type: application/json; charset=UTF-8');
$base = __DIR__.'/../../storage/tasks';
$id = isset($_GET['id']) ? basename($_GET['id']) : '';
$f = $base.'/'.$id.'.json';
if (!$id || !file_exists($f)) { echo json_encode(array('board'=>null)); exit; }
$raw = file_get_contents($f);
echo json_encode(array('board'=>json_decode($raw, true)), JSON_UNESCAPED_UNICODE);