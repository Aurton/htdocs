<?php
header('Content-Type: application/json; charset=UTF-8');
$base = __DIR__.'/../../storage/tasks';
if (!is_dir($base)) mkdir($base, 0777, true);
$idx = $base.'/boards.json';
if (!file_exists($idx)) file_put_contents($idx, json_encode(array('items'=>array()), JSON_UNESCAPED_UNICODE));

$j = json_decode(file_get_contents($idx), true);
if (!$j) $j = array('items'=>array());
echo json_encode(array('items'=>$j['items']), JSON_UNESCAPED_UNICODE);