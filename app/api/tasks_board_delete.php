<?php
header('Content-Type: application/json; charset=UTF-8');
$base = __DIR__.'/../../storage/tasks';
$idxf = $base.'/boards.json';
$id = isset($_POST['id']) ? basename($_POST['id']) : '';

if (!$id) { echo json_encode(array('ok'=>false)); exit; }

if (file_exists($idxf)) {
  $j = json_decode(file_get_contents($idxf), true);
  if ($j && !empty($j['items'])) {
    $out = array('items'=>array());
    foreach ($j['items'] as $it) { if ($it['id'] !== $id) $out['items'][] = $it; }
    file_put_contents($idxf, json_encode($out, JSON_UNESCAPED_UNICODE));
  }
}
$f = $base.'/'.$id.'.json';
if (file_exists($f)) unlink($f);

echo json_encode(array('ok'=>true));