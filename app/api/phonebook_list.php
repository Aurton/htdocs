<?php
header('Content-Type: application/json; charset=UTF-8');

$base = __DIR__ . '/../../storage/phonebooks';

$idx  = $base . '/index.json';

if (!is_dir($base)) { mkdir($base, 0777, true); }

if (!file_exists($idx)) { file_put_contents($idx, json_encode(array('items'=>array()))); }

$raw = file_get_contents($idx);

echo $raw ? $raw : json_encode(array('items'=>array()));