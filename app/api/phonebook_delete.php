<?php
header('Content-Type: application/json; charset=UTF-8');

$base = __DIR__ . '/../../storage/phonebooks';
$idxFile = $base . '/index.json';

$id = isset($_POST['id']) ? basename($_POST['id']) : '';
if ($id === '' || !preg_match('/^pb_\d{8}_\d{6}$/', $id)) {
    http_response_code(400); echo json_encode(['ok'=>false,'error'=>'bad id']); exit;
}

$dir = $base . '/' . $id;
if (!is_dir($dir)) { echo json_encode(['ok'=>true]); exit; }

function rrmdir($p){
    if (!is_dir($p)) return;
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($p, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $f) $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    rmdir($p);
}

rrmdir($dir);

// обновляем index.json
$index = file_exists($idxFile) ? json_decode(file_get_contents($idxFile), true) : ['items'=>[]];
$index['items'] = array_values(array_filter($index['items'], function($x) use ($id){ return $x['id'] !== $id; }));
file_put_contents($idxFile, json_encode($index, JSON_UNESCAPED_UNICODE));

echo json_encode(['ok'=>true]);