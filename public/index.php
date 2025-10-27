<?php
// Входная точка. Мини-роутер без .htaccess. Совместим с Edge 44.

// Конфиг приложения
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

// Таймзона и локаль
if (!empty($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}

$pages = array(
    'home'      => 'Главная',
    'personnel' => 'Персонал',
    'phonebook' => 'Телефонный справочник',
    'equipment' => 'Оборудование',
    'tasks'     => 'Задачи',
    'files'     => 'Файлы',
    'admin'     => 'Админ',
    'login'     => 'Вход' // служебная
);

// Определение текущей страницы (только латиница, защита от мусора)
$page = isset($_GET['page']) ? preg_replace('/[^a-z]/','', strtolower($_GET['page'])) : 'home';
if (!isset($pages[$page])) $page = 'home';

// Защита: только login доступен без авторизации
if ($page !== 'login') auth_require();

// Передаём переменные в header/footer через область видимости
$pageTitle = $pages[$page];
$__pageKey = $page; $__pagesMap = $pages; $__pageTitle = $pageTitle; $__appTitle = isset($config['app_title']) ? $config['app_title'] : 'Внутренняя ИС';

include __DIR__ . '/../includes/header.php';

// Контент страницы
$viewFile = __DIR__ . '/../app/pages/' . $page . '.php';
if (file_exists($viewFile)) {
    include $viewFile;
} else {
    echo '<div class="container"><h1>Страница не найдена</h1></div>';
}

include __DIR__ . '/../includes/footer.php';