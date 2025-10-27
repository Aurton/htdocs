<?php
// Portable-автозагрузчик для PHPWord (без Composer)
$autoloaderFile = __DIR__ . '/src/PhpWord/Autoloader.php';
if (!file_exists($autoloaderFile)) {
    die('PHPWord: не найден src/PhpWord/Autoloader.php');
}
require_once $autoloaderFile;
\PhpOffice\PhpWord\Autoloader::register();
