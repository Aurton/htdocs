<?php
header('Content-Type: application/json; charset=UTF-8');

$base = __DIR__ . '/../../storage/phonebooks';

$id   = isset($_POST['id'])   ? basename($_POST['id'])   : '';
$json = isset($_POST['json']) ? $_POST['json']            : '';

if ($id === '' || !preg_match('/^pb_\d{8}_\d{6}$/', $id)) {
    http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad id')); exit;
}
if ($json === '') {
    http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'empty payload')); exit;
}

$dir = $base . '/' . $id;
$file = $dir . '/data.json';
if (!is_dir($dir) || !file_exists($file)) {
    http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit;
}

// читаем текущий файл, заменяем table
$curr = json_decode(file_get_contents($file), true);
if (!$curr) $curr = array('meta'=>array('title'=>'','tables'=>1));
$table = json_decode($json, true);
if (!$table) { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad json')); exit; }

$curr['table']  = $table;
$curr['meta']['tables'] = 1;

file_put_contents($file, json_encode($curr, JSON_UNESCAPED_UNICODE));

echo json_encode(array('ok'=>true));
