<?php
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="phonebook.docx"');

require_once __DIR__ . '/../../vendor_local/phpword/autoload.php';
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;

// Читаем входные данные
$json = isset($_POST['json']) ? $_POST['json'] : '';
if ($json === '') {
    http_response_code(400);
    echo 'No data';
    exit;
}

$data = json_decode($json, true);
if (!$data) {
    http_response_code(400);
    echo 'Bad JSON';
    exit;
}

// Поддерживаем формат как {table:{...}} или голый {rows:[],columns:[]}
$table = (isset($data['table']) ? $data['table'] : $data);

$phpWord = new PhpWord();
$section = $phpWord->addSection();

// Стиль таблицы
$style = array(
    'borderSize' => 6,
    'borderColor' => '999999',
    'cellMargin' => 80
);
$phpWord->addTableStyle('PhonebookTable', $style);
$tableWord = $section->addTable('PhonebookTable');

// Построчно добавляем
foreach ($table['rows'] as $row) {
    if ($row['type'] === 'dept') {
        $tableWord->addRow();
        $cell = $tableWord->addCell(10000, array('gridSpan'=>count($table['columns'])));
        $cell->addText($row['name'], array('bold'=>true), array('align'=>'center'));
        continue;
    }
    $tableWord->addRow();
    foreach ($row['cells'] as $cellText) {
        $tableWord->addCell(2500)->addText($cellText);
    }
}

// Сохраняем в буфер
$tmpFile = tempnam(sys_get_temp_dir(), 'phb_') . '.docx';
$writer = IOFactory::createWriter($phpWord, 'Word2007');
$writer->save($tmpFile);

// Чистый вывод файла
readfile($tmpFile);
@unlink($tmpFile);
exit;
