<?php
header('Content-Type: application/json; charset=UTF-8');
$base = __DIR__.'/../../storage/tasks';
if (!is_dir($base)) mkdir($base, 0777, true);
$id = isset($_POST['id']) ? basename($_POST['id']) : '';
$json = isset($_POST['json']) ? $_POST['json'] : '';
if (!$id || $json===''){ http_response_code(400); echo json_encode(array('ok'=>false)); exit; }
file_put_contents($base.'/'.$id.'.json', $json);
echo json_encode(array('ok'=>true));