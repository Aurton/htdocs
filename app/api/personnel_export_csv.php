<?php
// Экспорт «Персонал» в CSV (UTF-8 с BOM, разделитель ';')

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="personnel.csv"');
header('Cache-Control: private, max-age=0, must-revalidate');

// Чистим все буферы (важно для корректной отдачи файла)
if (function_exists('ob_get_level')) { while (ob_get_level() > 0) { @ob_end_clean(); } }
@ini_set('zlib.output_compression', 'Off');

// Читаем данные: из POST (json) или из personnel.json (fallback)
$data = null;
if (!empty($_POST['json'])) {
    $data = json_decode($_POST['json'], true);
}
if (!$data) {
    $saved = __DIR__ . '/../../storage/files/personnel.json';
    if (is_file($saved)) $data = json_decode(file_get_contents($saved), true);
}
if (!$data || empty($data['columns'])) {
    echo "\xEF\xBB\xBF"; // BOM для Excel
    echo "Нет данных\n";
    exit;
}

$cols = $data['columns'];
$rows = isset($data['rows']) ? $data['rows'] : array();
$delim = ';';
$eol = "\r\n";

// Пишем в выходной поток
$out = fopen('php://output', 'w');
// BOM (Excel корректно распознаёт UTF-8)
fwrite($out, "\xEF\xBB\xBF");

// Функция записи строки с нужным разделителем
$put = function($arr) use ($out, $delim, $eol) {
    // Без fputcsv — чтобы точно контролировать ; и кавычки
    $escaped = array();
    foreach ($arr as $v) {
        $v = (string)$v;
        // Экранируем кавычки
        $v = str_replace('"', '""', $v);
        // Всегда оборачиваем в кавычки (надёжнее для Excel)
        $escaped[] = '"' . $v . '"';
    }
    fwrite($out, implode($delim, $escaped) . $eol);
};

// Заголовок
$put($cols);

// Данные
$colCount = count($cols);
foreach ($rows as $r) {
    if (isset($r['type']) && $r['type'] === 'dept') {
        // Отдел: имя в первый столбец, остальные пустые (как ожидает импорт)
        $row = array($r['name']);
        while (count($row) < $colCount) $row[] = '';
        $put($row);
    } else {
        $cells = isset($r['cells']) ? $r['cells'] : array();
        // Приводим к точному числу столбцов
        for ($i = count($cells); $i < $colCount; $i++) $cells[] = '';
        if (count($cells) > $colCount) $cells = array_slice($cells, 0, $colCount);
        $put($cells);
    }
}

fclose($out);
exit;