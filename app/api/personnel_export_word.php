<?php
$data = isset($_GET['data']) ? json_decode($_GET['data'], true) : null;
if (!$data) { die('Нет данных'); }
$cols = isset($data['columns']) ? $data['columns'] : array();
$rows = isset($data['rows']) ? $data['rows'] : array();
header('Content-Type: application/msword; charset=UTF-8');
header('Content-Disposition: attachment; filename="personnel.doc"');
echo "<html><head><meta charset='UTF-8'><style>table{border-collapse:collapse} td,th{border:1px solid #333;padding:4px}</style></head><body>";
echo '<table>'; echo '<tr>'; foreach ($cols as $c) { echo '<th>'.htmlspecialchars($c, ENT_QUOTES, 'UTF-8').'</th>'; } echo '</tr>';
foreach ($rows as $r) {
    if ($r['type'] === 'dept') {
        echo '<tr><td colspan="'.count($cols).'" style="font-weight:bold;text-align:center">'.htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8').'</td></tr>';
    } else {
        echo '<tr>';
        for ($i=0;$i<count($cols);$i++) {
            $v = isset($r['cells'][$i]) ? $r['cells'][$i] : '';
            echo '<td>'.htmlspecialchars($v, ENT_QUOTES, 'UTF-8').'</td>';
        }
        echo '</tr>';
    }
}
echo '</table></body></html>';