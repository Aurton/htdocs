<?php
header('Content-Type: application/json; charset=UTF-8');
$base = __DIR__.'/../../storage/tasks';
if (!is_dir($base)) mkdir($base, 0777, true);
$idxf = $base.'/boards.json';
if (!file_exists($idxf)) file_put_contents($idxf, json_encode(array('items'=>array()), JSON_UNESCAPED_UNICODE));

$title = isset($_POST['title']) ? trim($_POST['title']) : 'Новая доска';
$id = 'b_'.date('Ymd_His').'_'.mt_rand(1000,9999);

$items = json_decode(file_get_contents($idxf), true); if(!$items) $items=array('items'=>array());
$items['items'][] = array('id'=>$id,'title'=>$title);
file_put_contents($idxf, json_encode($items, JSON_UNESCAPED_UNICODE));

$board = array('id'=>$id,'title'=>$title,'cards'=>array());
file_put_contents($base.'/'.$id.'.json', json_encode($board, JSON_UNESCAPED_UNICODE));

echo json_encode(array('ok'=>true,'id'=>$id), JSON_UNESCAPED_UNICODE);