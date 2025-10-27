<?php
require_once __DIR__ . '/../../includes/auth.php';

// если пришёл logout
if (isset($_GET['logout'])) { auth_logout(); }

// если уже вошёл — на главную
if (auth_user()) { header('Location: index.php?page=home'); exit; }

// обработка формы
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
    if ($username === '' || $password === '') {
        $err = 'Введите логин и пароль';
    } else if (auth_login($username, $password)) {
        header('Location: index.php?page=home');
        exit;
    } else {
        $err = 'Неверный логин или пароль';
    }
}
?>
<div class="container" style="max-width:420px;margin-top:40px;">
    <h1>Вход</h1>
    <?php if ($err): ?><div style="color:#b91c1c;margin:8px 0;"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <form method="post" action="index.php?page=login">
        <div style="margin-bottom:10px;">
            <label>Логин</label><br>
            <input type="text" name="username" style="width:100%;padding:8px;border:1px solid #cfd6e4;border-radius:6px;">
        </div>
        <div style="margin-bottom:10px;">
            <label>Пароль</label><br>
            <input type="password" name="password" style="width:100%;padding:8px;border:1px solid #cfd6e4;border-radius:6px;">
        </div>
        <button type="submit" class="btn btn-primary">Войти</button>
    </form>
</div>