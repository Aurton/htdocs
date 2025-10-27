<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/auth.php';

// Определяем страницу
$page = $_GET['page'] ?? 'tasks';

// Что разрешено без входа
$public = ['login'];

// Защита
if (!in_array($page, $public, true)) {
  require_login(); // редиректит на ?page=login если не вошёл
}

// Шапка/меню (можешь стилем оформить по-своему)
$u = current_user();
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Внутренняя ИС</title>
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="topbar">
  <nav>
    <a href="?page=tasks">Задачи</a>
    <a href="?page=phonebook">Телефонный справочник</a>
    <?php if (is_admin()): ?><a href="?page=admin">Админ</a><?php endif; ?>
  </nav>
  <div class="userbox">
    <?= htmlspecialchars($u['full_name'] ?? '') ?>
    <?php if (is_logged_in()): ?>
      <a class="btn" href="?page=logout" style="margin-left:8px">Выйти</a>
    <?php endif; ?>
  </div>
</header>

<main class="page">
<?php
// Подключаем страницу
$file = __DIR__ . '/../app/pages/' . basename($page) . '.php';
if (is_file($file)) {
  include $file;
} else {
  http_response_code(404);
  echo '<div class="container"><h2>Страница не найдена</h2></div>';
}
?>
</main>
</body>
</html>