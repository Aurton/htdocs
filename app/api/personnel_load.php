<?php
header('Content-Type: application/json; charset=UTF-8');
$path = __DIR__ . '/../../storage/files/personnel.json';
if (!file_exists($path)) {
    echo json_encode(array('columns'=>array('ФИО','Критерий 1','Критерий 2','Критерий 3'), 'rows'=>array()));
    exit;
}
$raw = file_get_contents($path);
if ($raw === false) { echo json_encode(array('columns'=>array(),'rows'=>array())); exit; }
echo $raw;