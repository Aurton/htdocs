<?php
// app/api/personnel_export_xlsx.php
// Экспорт таблицы «Персонал» в .xlsx (PhpSpreadsheet 5.1.0, portable, без Composer)

$autoload = __DIR__ . '/../../vendor_local/phpspreadsheet/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    exit('Нет vendor_local/phpspreadsheet/autoload.php');
}
require_once $autoload;

// safety: если ZipStream не найден — подгружаем полифилл напрямую
if (!class_exists('ZipStream\\ZipStream')) {
    require_once __DIR__ . '/../../vendor_local/zipstream_polyfill/src/ZipStream/Option/Archive.php';
    require_once __DIR__ . '/../../vendor_local/zipstream_polyfill/src/ZipStream/ZipStream.php';
}


use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
// В 5.x есть Settings::setZipClass — попробуем явно выбрать ZipArchive (если метод существует)
if (class_exists('PhpOffice\\PhpSpreadsheet\\Settings')
    && method_exists('PhpOffice\\PhpSpreadsheet\\Settings', 'setZipClass')
) {
    \PhpOffice\PhpSpreadsheet\Settings::setZipClass(\PhpOffice\PhpSpreadsheet\Settings::ZIPARCHIVE);
}

// ————— Вспомогательные функции —————
function colLetter($n){
    $n = (int)$n; $s = '';
    while ($n >= 0) { $s = chr($n % 26 + 65).$s; $n = (int)($n/26) - 1; }
    return $s;
}
function readDataPayload(){
    // 1) Актуальные данные приходят из POST (js отправляет JSON в поле json)
    if (!empty($_POST['json'])) {
        $d = json_decode($_POST['json'], true);
        if (is_array($d)) return $d;
    }
    // 2) Fallback — сохранённый personnel.json
    $saved = __DIR__ . '/../../storage/files/personnel.json';
    if (is_file($saved)) {
        $d = json_decode(file_get_contents($saved), true);
        if (is_array($d)) return $d;
    }
    return null;
}

// ————— Получаем данные —————
$data = readDataPayload();

// ————— Генерация книги —————
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Персонал');

if (is_array($data) && !empty($data['columns'])) {
    $cols = $data['columns'];
    $rows = isset($data['rows']) ? $data['rows'] : array();

    // Шапка
    $r = 1;
    for ($i = 0; $i < count($cols); $i++) {
        $sheet->setCellValue(colLetter($i).$r, $cols[$i]);
    }
    $lastCol = colLetter(count($cols)-1);
    $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getFont()->setBold(true);
    $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("A{$r}:{$lastCol}{$r}")
          ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEFF3F8');
    $r++;

    // Данные
    foreach ($rows as $row) {
        if (isset($row['type']) && $row['type'] === 'dept') {
            $sheet->mergeCells("A{$r}:{$lastCol}{$r}");
            $sheet->setCellValue("A{$r}", isset($row['name']) ? $row['name'] : '');
            $sheet->getStyle("A{$r}")->getFont()->setBold(true);
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")
                  ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF9FAFC');
        } else {
            $cells = isset($row['cells']) ? $row['cells'] : array();
            for ($i = 0; $i < count($cols); $i++) {
                $sheet->setCellValue(colLetter($i).$r, isset($cells[$i]) ? $cells[$i] : '');
            }
        }
        $r++;
    }

    // Автоширина
    for ($i = 0; $i < count($cols); $i++) {
        $sheet->getColumnDimension(colLetter($i))->setAutoSize(true);
    }
} else {
    // Тестовый контент, если данных нет
    $sheet->setCellValue('A1', 'Тест');
    $sheet->setCellValue('B1', 'PhpSpreadsheet 5.1.0');
}

// ————— Сохраняем во временный файл и корректно отдаём —————
$tmp = tempnam(sys_get_temp_dir(), 'xlsx_');
$writer = new Xlsx($spreadsheet);
$writer->save($tmp);

// Чистим все буферы, выключаем компрессию (важно для валидного ZIP)
if (function_exists('ob_get_level')) { while (ob_get_level() > 0) { @ob_end_clean(); } }
@ini_set('zlib.output_compression', 'Off');

// Отдача файла
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="personnel.xlsx"');
header('Content-Length: ' . filesize($tmp));
header('Cache-Control: private, max-age=0, must-revalidate');

$fp = fopen($tmp, 'rb');
fpassthru($fp);
fclose($fp);
@unlink($tmp);
exit;