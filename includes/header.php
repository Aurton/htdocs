<?php
// Шапка и навигация. Без внешних библиотек, минимум HTML/CSS.
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($__appTitle . ' — ' . $__pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="assets/css/base.css">
</head>
<body data-page="<?php echo htmlspecialchars($__pageKey, ENT_QUOTES, 'UTF-8'); ?>">
<header class="site-header">
    <div class="wrap">
        <div class="brand"><?php echo htmlspecialchars($__appTitle, ENT_QUOTES, 'UTF-8'); ?></div>
        <nav class="nav">
            <ul>
                <?php foreach ($__pagesMap as $key => $title): if ($key==='login') continue; ?>
                    <li>
                        <a href="index.php?page=<?php echo $key; ?>" class="<?php echo ($key === $__pageKey) ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <div class="userbox">
            <?php $u = auth_user(); if ($u): ?>
                <span class="userbox__name"><?php echo htmlspecialchars($u['full_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                <a class="userbox__logout" href="index.php?page=login&logout=1">Выход</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="site-main">
    <div class="container">
        <script src="assets/js/jquery-2.2.4.min.js"></script>