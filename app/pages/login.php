<?php
// /app/pages/login.php
require_once __DIR__ . '/../lib/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = trim($_POST['username'] ?? '');
  $p = $_POST['password'] ?? '';
  if ($u === '' || $p === '') {
    $error = 'Укажите логин и пароль';
  } else {
    $st = $PDO->prepare('SELECT * FROM users WHERE username = :u LIMIT 1');
    $st->execute([':u' => $u]);
    $row = $st->fetch();
    if ($row && password_verify($p, $row['pass_hash']) && $row['active']) {
      // сессия
      $_SESSION['uid']       = (int)$row['id'];
      $_SESSION['username']  = $row['username'];
      $_SESSION['full_name'] = $row['full_name'];
      $_SESSION['role']      = $row['role'];

      // обновим last_login / last_ip
      $PDO->prepare('UPDATE users SET last_login = NOW(), last_ip = :ip WHERE id = :id')
          ->execute([':ip' => ($_SERVER['REMOTE_ADDR'] ?? ''), ':id' => $row['id']]);

      audit($PDO, 'login', 'login', 'Успешный вход');

      header('Location: ?page=tasks'); // куда ведём по умолчанию
      exit;
    }
    $error = 'Неверные логин или пароль, либо пользователь не активен';
  }
}
?>
<div class="auth-wrap">
  <form method="post" class="card card--auth">
    <h2>Вход</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif; ?>
    <label>Логин</label>
    <input class="input" type="text" name="username" autofocus>
    <label>Пароль</label>
    <input class="input" type="password" name="password">
    <button class="btn btn-primary" type="submit">Войти</button>
  </form>
</div>
<style>
.auth-wrap{display:flex;justify-content:center;align-items:center;min-height:65vh}
.card--auth{width:360px;padding:20px}
.card--auth .input{width:100%;margin:6px 0 14px}
</style>