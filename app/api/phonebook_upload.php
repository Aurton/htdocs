<?php
/**
 * Загрузка DOCX-справочника и конвертация в единую таблицу JSON.
 * Формат сохранения: storage/phonebooks/<id>/{source.docx,data.json}
 * Ответ: { ok:true, id:..., title:..., tables:1 } | { ok:false, error:... }
 */
header('Content-Type: application/json; charset=UTF-8');
@ini_set('post_max_size', '32M');
@ini_set('upload_max_filesize', '32M');

$base    = __DIR__ . '/../../storage/phonebooks';
$idxFile = $base . '/index.json';
if (!is_dir($base)) { mkdir($base, 0777, true); }
if (!file_exists($idxFile)) {
    file_put_contents($idxFile, json_encode(array('items'=>array()), JSON_UNESCAPED_UNICODE));
}

/* ---------- валидация загрузки ---------- */
if (!isset($_FILES['file'])) {
    http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'Файл не получен')); exit;
}
$err = $_FILES['file']['error'];
if ($err !== UPLOAD_ERR_OK) {
    $map = array(
        UPLOAD_ERR_INI_SIZE   => 'Файл превышает upload_max_filesize',
        UPLOAD_ERR_FORM_SIZE  => 'Файл превышает MAX_FILE_SIZE',
        UPLOAD_ERR_PARTIAL    => 'Файл загружен частично',
        UPLOAD_ERR_NO_FILE    => 'Файл не выбран',
        UPLOAD_ERR_NO_TMP_DIR => 'Нет временной директории',
        UPLOAD_ERR_CANT_WRITE => 'Не удалось записать файл',
        UPLOAD_ERR_EXTENSION  => 'Расширение PHP остановило загрузку'
    );
    $msg = isset($map[$err]) ? $map[$err] : ('Код ошибки: '.$err);
    http_response_code(400); echo json_encode(array('ok'=>false,'error'=>$msg)); exit;
}
$f   = $_FILES['file'];
$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
if ($ext !== 'docx') {
    http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'Требуется DOCX')); exit;
}
if (!is_uploaded_file($f['tmp_name'])) {
    http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'Некорректный файл')); exit;
}

/* ---------- размещение файла ---------- */
$id  = 'pb_' . date('Ymd_His');
$dir = $base . '/' . $id;
mkdir($dir, 0777, true);

$dst = $dir . '/source.docx';
if (!move_uploaded_file($f['tmp_name'], $dst)) {
    http_response_code(500); echo json_encode(array('ok'=>false,'error'=>'Не удалось сохранить файл')); exit;
}

/* ---------- парсер DOCX → единая таблица ---------- */
/**
 * Возвращает единую таблицу:
 * array(
 *   'name' => 'Справочник',
 *   'columns' => array_fill(0, N, ''),
 *   'colWidths' => array_fill(0, N, 140),
 *   'rows' => [
 *      ['type'=>'dept','name'=>'Отдел ...'],
 *      ['type'=>'emp','cells'=>['ФИО','тел',...]]
 *   ]
 * )
 */
function parseDocxToSingleTable($docxPath) {
    $zip = new ZipArchive();
    if ($zip->open($docxPath) !== true) return array(
        'name'=>'Справочник','columns'=>array(),'colWidths'=>array(),'rows'=>array()
    );
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    if ($xml === false || $xml === '') return array(
        'name'=>'Справочник','columns'=>array(),'colWidths'=>array(),'rows'=>array()
    );

    $dom = new DOMDocument();
    $dom->loadXML($xml);
    $xp = new DOMXPath($dom);
    $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

    $tables = array();     // по одной записи на исходную таблицу Word
    $globalMax = 0;

    foreach ($xp->query('//w:tbl') as $tblNode) {
        $rowsRaw = array();    // ['cells'=>[['text','span']], 'sum'=>N, 'expanded'=>[]]
        $tMax = 0;

        foreach ($xp->query('.//w:tr', $tblNode) as $tr) {
            $cells = array();
            $expanded = array();
            $sum = 0;

            foreach ($xp->query('.//w:tc', $tr) as $tc) {
                // Текст: конкатенация <w:t>
                $text = '';
                foreach ($xp->query('.//w:t', $tc) as $tn) { $text .= $tn->textContent; }
                $text = trim(preg_replace('/\s+/', ' ', $text));

                // gridSpan
                $span = 1;
                $spanNode = $xp->query('.//w:gridSpan', $tc)->item(0);
                if ($spanNode && $spanNode->hasAttribute('w:val')) {
                    $span = max(1, (int)$spanNode->getAttribute('w:val'));
                }

                $cells[] = array('text'=>$text, 'span'=>$span);
                $sum += $span;

                // разворот в плоский вид
                $expanded[] = $text;
                for ($k=1; $k<$span; $k++) $expanded[] = '';
            }

            // пропускаем полностью пустые строки
            $allEmpty = true;
            foreach ($cells as $c) { if (trim($c['text']) !== '') { $allEmpty = false; break; } }
            if ($allEmpty) continue;

            if ($sum > $tMax) $tMax = $sum;
            $rowsRaw[] = array('cells'=>$cells, 'sum'=>$sum, 'expanded'=>$expanded);
        }

        if ($tMax <= 0 || empty($rowsRaw)) continue;

        $globalMax = max($globalMax, $tMax);

        // Преобразуем сырые строки в логические (dept/emp)
        $logical = array();
        foreach ($rowsRaw as $rr) {
            // строка отдела: одна ячейка, непустая, объединена на всю ширину
            $nonEmpty = 0; $name = '';
            foreach ($rr['cells'] as $c) { if (trim($c['text']) !== '') { $nonEmpty++; $name = $c['text']; } }
            if ($nonEmpty === 1 && count($rr['cells']) === 1 && $rr['sum'] >= $tMax) {
                $logical[] = array('type'=>'dept','name'=>trim($name));
                continue;
            }

            // обычная строка
            $cells = array_slice(array_pad($rr['expanded'], $tMax, ''), 0, $tMax);
            $logical[] = array('type'=>'emp','cells'=>$cells);
        }

        $tables[] = array('max'=>$tMax, 'rows'=>$logical);
    }

    if (empty($tables)) {
        return array('name'=>'Справочник','columns'=>array(),'colWidths'=>array(),'rows'=>array());
    }

    // Нормализуем до общей ширины globalMax и склеиваем в один список
    $finalRows = array();
    foreach ($tables as $t) {
        foreach ($t['rows'] as $r) {
            if ($r['type'] === 'dept') {
                $finalRows[] = $r;
            } else {
                $cells = array_slice(array_pad($r['cells'], $globalMax, ''), 0, $globalMax);
                $finalRows[] = array('type'=>'emp','cells'=>$cells);
            }
        }
    }

    if ($globalMax <= 0) $globalMax = 3;

    return array(
        'name'      => 'Справочник',
        'columns'   => array_fill(0, $globalMax, ''),   // шапок нет
        'colWidths' => array_fill(0, $globalMax, 140),
        'rows'      => $finalRows
    );
}

$table = parseDocxToSingleTable($dst);

/* ---------- сохранение JSON + index.json ---------- */
$title = pathinfo($f['name'], PATHINFO_FILENAME);
$data  = array('meta'=>array('title'=>$title,'tables'=>1), 'table'=>$table);
file_put_contents($dir . '/data.json', json_encode($data, JSON_UNESCAPED_UNICODE));

$index = json_decode(file_get_contents($idxFile), true);
if (!$index) $index = array('items'=>array());
$index['items'][] = array(
    'id' => $id,
    'title' => $title,
    'uploaded_at' => date('Y-m-d H:i:s'),
    'tables' => 1,
    'active' => true
);
file_put_contents($idxFile, json_encode($index, JSON_UNESCAPED_UNICODE));

echo json_encode(array('ok'=>true,'id'=>$id,'title'=>$title,'tables'=>1));
