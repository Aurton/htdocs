<?php
require_once __DIR__ . '/../lib/auth.php';
if (!is_admin()) { http_response_code(403); exit; }

$data = $_POST;
$id   = (int)($data['id'] ?? 0);
$pwd  = trim($data['password'] ?? '');

if ($id > 0) {
  // update
  if ($pwd !== '') {
    $st = $PDO->prepare('UPDATE users SET username=:u, full_name=:f, department=:d, role=:r, active=:a, pass_hash=:ph WHERE id=:id');
    $st->execute([
      ':u'=>$data['username'], ':f'=>$data['full_name'], ':d'=>$data['department'], ':r'=>$data['role'],
      ':a'=>!empty($data['active']), ':ph'=>password_hash($pwd, PASSWORD_DEFAULT), ':id'=>$id
    ]);
  } else {
    $st = $PDO->prepare('UPDATE users SET username=:u, full_name=:f, department=:d, role=:r, active=:a WHERE id=:id');
    $st->execute([
      ':u'=>$data['username'], ':f'=>$data['full_name'], ':d'=>$data['department'], ':r'=>$data['role'],
      ':a'=>!empty($data['active']), ':id'=>$id
    ]);
  }
  audit($PDO,'user_update','admin','id='.$id);
  echo json_encode(['ok'=>true]); exit;
}

// create
$st = $PDO->prepare('INSERT INTO users(username, pass_hash, full_name, department, role, active)
                     VALUES(:u,:ph,:f,:d,:r,:a) RETURNING id');
$st->execute([
  ':u'=>$data['username'], ':ph'=>password_hash($pwd ?: bin2hex(random_bytes(4)), PASSWORD_DEFAULT),
  ':f'=>$data['full_name'], ':d'=>$data['department'], ':r'=>$data['role'], ':a'=>!empty($data['active'])
]);
$newId = (int)$st->fetchColumn();
audit($PDO,'user_create','admin','id='.$newId);
echo json_encode(['ok'=>true,'id'=>$newId]);