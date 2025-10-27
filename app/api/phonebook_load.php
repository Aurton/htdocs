<?php
header('Content-Type: application/json; charset=UTF-8');
$id = isset($_GET['id']) ? preg_replace('/[^a-zA-Z0-9_\-]/','',$_GET['id']) : '';
$path = __DIR__ . '/../../storage/phonebooks/' . $id . '/data.json';
if (!$id || !file_exists($path)) { echo json_encode(array('meta'=>array('title'=>'(пусто)','tables'=>0),'tables'=>array())); exit; }
$raw = file_get_contents($path);
echo $raw ? $raw : json_encode(array('meta'=>array(),'tables'=>array()));
