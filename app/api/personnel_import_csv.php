<?php
header('Content-Type: application/json; charset=UTF-8');

if (!isset($_FILES['file'])) { http_response_code(400); echo json_encode(['error'=>'Файл не получен']); exit; }
$tmp = $_FILES['file']['tmp_name'];
if (!is_uploaded_file($tmp)) { http_response_code(400); echo json_encode(['error'=>'Некорректный файл']); exit; }

$raw = file_get_contents($tmp);
if ($raw === false || $raw === '') { http_response_code(400); echo json_encode(['error'=>'Пустой файл']); exit; }

/* ---- нормализация кодировки и символов ---- */
$enc = function_exists('mb_detect_encoding') ? mb_detect_encoding($raw, 'UTF-8, Windows-1251, CP1251, ISO-8859-5', true) : 'UTF-8';
if ($enc && strtoupper($enc) !== 'UTF-8') {
    $raw = iconv($enc, 'UTF-8//IGNORE', $raw);
}
$raw = str_replace("\r\n", "\n", $raw);
$raw = str_replace("\r", "\n", $raw);

/* детектируем разделитель: чаще всего ; в RU-Excel */
$firstLine = strtok($raw, "\n");
$delim = (substr_count($firstLine, ';') >= substr_count($firstLine, ',')) ? ';' : ',';

/* функция “чистки” ячейки: убираем BOM, NBSP и обычные пробелы */
function norm_cell($s) {
    if ($s === null) return '';
    $s = (string)$s;
    // убрать BOM
    $s = str_replace("\xEF\xBB\xBF", '', $s);
    // заменить неразрывные пробелы на обычные
    $s = str_replace(array("\xC2\xA0", "\xE2\x80\xAF"), ' ', $s);
    // обычный trim
    $s = trim($s);
    return $s;
}

/* построчное чтение с сохранением пустых хвостов */
$lines = explode("\n", $raw);
$rows = [];
foreach ($lines as $line) {
    // игнорируем полностью пустые строки
    if ($line === '' || trim($line) === '') continue;
    $rows[] = str_getcsv($line, $delim, '"'); // сохранит пустые поля между разделителями
}
if (empty($rows)) { echo json_encode(['error'=>'Нет данных']); exit; }

/* шапка */
$cols = array_map('norm_cell', $rows[0]);
$colCount = count($cols);
if ($colCount === 0) { echo json_encode(['error'=>'Пустая шапка']); exit; }

/* данные */
$outRows = [];
for ($i = 1; $i < count($rows); $i++) {
    $r = $rows[$i];

    // выравниваем количество столбцов до шапки (добавляем пустые, обрезаем лишнее)
    if (count($r) < $colCount) {
        $r = array_merge($r, array_fill(0, $colCount - count($r), ''));
    } elseif (count($r) > $colCount) {
        $r = array_slice($r, 0, $colCount);
    }

    // нормализуем значения
    for ($k = 0; $k < $colCount; $k++) {
        $r[$k] = norm_cell(isset($r[$k]) ? $r[$k] : '');
    }

    // ПРАВИЛО ОТДЕЛА:
    //  - первый столбец НЕ пустой
    //  - все остальные столбцы ПУСТЫЕ (включая хвостовые, даже если Excel их не записал)
    $first = $r[0];
    $restEmpty = true;
    for ($k = 1; $k < $colCount; $k++) {
        if ($r[$k] !== '') { $restEmpty = false; break; }
    }

    if ($first !== '' && $restEmpty) {
        $outRows[] = ['type' => 'dept', 'name' => $first];
    } else {
        $outRows[] = ['type' => 'emp', 'cells' => array_values($r)];
    }
}

echo json_encode(['columns' => $cols, 'rows' => $outRows], JSON_UNESCAPED_UNICODE);
