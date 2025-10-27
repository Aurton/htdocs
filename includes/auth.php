<?php
// /app/lib/auth.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';

function current_user() {
  return [
    'id'        => $_SESSION['uid']        ?? null,
    'username'  => $_SESSION['username']   ?? null,
    'full_name' => $_SESSION['full_name']  ?? null,
    'role'      => $_SESSION['role']       ?? null,
  ];
}
function is_logged_in() { return !empty($_SESSION['uid']); }
function is_admin()     { return (($_SESSION['role'] ?? '') === 'admin'); }

function require_login() {
  if (!is_logged_in()) { header('Location: ?page=login'); exit; }
}

function audit(PDO $pdo, string $action, string $page, string $details=''): void {
  $stmt = $pdo->prepare(
    'INSERT INTO action_logs(user_id,user_name,action,page,details,ip,host)
     VALUES (?,?,?,?,?,?,?)'
  );
  $stmt->execute([
    $_SESSION['uid'] ?? null,
    $_SESSION['username'] ?? null,
    $action,
    $page,
    $details,
    $_SERVER['REMOTE_ADDR'] ?? '',
    gethostname()
  ]);
}

function fmt_dt($ts) { // DD-MM-YYYY HH:mm
  if (!$ts) return 'никогда';
  $t = strtotime($ts);
  return $t ? date('d-m-Y H:i', $t) : 'никогда';
}