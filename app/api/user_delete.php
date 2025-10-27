<?php
require_once __DIR__ . '/../lib/auth.php';
if (!is_admin()) { http_response_code(403); exit; }

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) { echo json_encode(['ok'=>false]); exit; }

$PDO->prepare('DELETE FROM users WHERE id=:id')->execute([':id'=>$id]);
audit($PDO,'user_delete','admin','id='.$id);
echo json_encode(['ok'=>true]);