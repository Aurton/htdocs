<?php
require_once __DIR__ . '/../lib/auth.php';
if (!is_admin()) { http_response_code(403); exit; }

$q = $PDO->query('SELECT id, username, full_name, department, role, active, last_login, last_ip, created_at
                  FROM users ORDER BY id');
$rows = $q->fetchAll();

foreach ($rows as &$r) {
  $r['last_login_fmt'] = fmt_dt($r['last_login']);
}
unset($r);

header('Content-Type: application/json; charset=UTF-8');
echo json_encode(['items' => $rows], JSON_UNESCAPED_UNICODE);