<?php
// Экспорт DOCX — подключаем PHPWord
$base = __DIR__ . '/../../vendor_local/phpword';
if (file_exists($base . '/autoload.php')) {
    require_once $base . '/autoload.php';
} elseif (file_exists($base . '/src/PhpWord/Autoloader.php')) {
    require_once $base . '/src/PhpWord/Autoloader.php';
    \PhpOffice\PhpWord\Autoloader::register();
} else {
    http_response_code(500);
    exit('PHPWord не найден в vendor_local/phpword');
}

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;

// Простая самопроверка (можно удалить)
if (!class_exists('PhpOffice\\PhpWord\\PhpWord')) {
    http_response_code(500);
    exit('Класс PhpOffice\\PhpWord\\PhpWord не найден (autoload не сработал)');
}

$data = null;
if (!empty($_POST['json'])) $data = json_decode($_POST['json'], true);
if (!$data) {
    $saved = __DIR__ . '/../../storage/files/personnel.json';
    if (is_file($saved)) $data = json_decode(file_get_contents($saved), true);
}
if (!$data || empty($data['columns'])) exit('Нет данных для экспорта');

$cols = $data['columns'];
$rows = isset($data['rows']) ? $data['rows'] : array();
$colCount = count($cols);

$phpWord = new PhpWord();
$section = $phpWord->addSection();

$tableStyle = array('borderSize'=>6, 'borderColor'=>'333333', 'cellMargin'=>80);
$firstRowStyle = array('bgColor'=>'EFF3F8');
$phpWord->addTableStyle('Table', $tableStyle, $firstRowStyle);
$table = $section->addTable('Table');

// Заголовок
$table->addRow();
for ($i=0; $i<$colCount; $i++) {
    $table->addCell(2000)->addText($cols[$i], array('bold'=>true));
}

// Данные
foreach ($rows as $r) {
    if (isset($r['type']) && $r['type'] === 'dept') {
        $table->addRow();
        $cell = $table->addCell(2000 * $colCount, array('gridSpan'=>$colCount, 'valign'=>'center'));
        $cell->addText(isset($r['name']) ? $r['name'] : '', array('bold'=>true));
    } else {
        $table->addRow();
        $cells = isset($r['cells']) ? $r['cells'] : array();
        for ($i=0; $i<$colCount; $i++) {
            $table->addCell(2000)->addText(isset($cells[$i]) ? $cells[$i] : '');
        }
    }
}

header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="personnel.docx"');
header('Cache-Control: max-age=0');

ob_clean();
flush();

$writer = IOFactory::createWriter($phpWord, 'Word2007');
$writer->save('php://output');
exit;