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

// текущий файл
$curr = json_decode(@file_get_contents($file), true);
if (!is_array($curr)) $curr = array('meta'=>array('title'=>'','tables'=>1));

// входная таблица (может прийти «голый объект» или {table:{...}})
$incoming = json_decode($json, true);
if (!$incoming) { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad json')); exit; }

// Нормализация входа
$table = null;
if (isset($incoming['table']) && isset($incoming['table']['rows'])) {
    $table = $incoming['table'];
} elseif (isset($incoming['rows']) && isset($incoming['columns'])) {
    $table = $incoming;
} else {
    http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'unexpected payload shape')); exit;
}

// Гарантируем поля
if (!isset($table['name']))      $table['name'] = 'Справочник';
if (!isset($table['columns']) || !is_array($table['columns'])) $table['columns'] = array();
if (!isset($table['colWidths']) || !is_array($table['colWidths'])) $table['colWidths'] = array();
if (!isset($table['rows']) || !is_array($table['rows'])) $table['rows'] = array();

// Собираем финальную структуру ИМЕННО в формате {meta, table:{...}}
$curr['table'] = $table;
$curr['meta']['tables'] = 1;

// Пишем с блокировкой
$ok = @file_put_contents($file, json_encode($curr, JSON_UNESCAPED_UNICODE), LOCK_EX);
if ($ok === false) { http_response_code(500); echo json_encode(array('ok'=>false,'error'=>'write failed')); exit; }

echo json_encode(array('ok'=>true));
