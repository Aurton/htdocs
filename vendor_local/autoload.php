<?php
spl_autoload_register(function($class){
    // PhpSpreadsheet
    $prefix1 = 'PhpOffice\\PhpSpreadsheet\\';
    if (strncmp($class, $prefix1, strlen($prefix1)) === 0) {
        $relative = substr($class, strlen($prefix1));
        $file = __DIR__ . '/src/PhpSpreadsheet/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) { require $file; return; }
    }

    // PSR SimpleCache интерфейсы (если ещё не добавляли)
    $prefix2 = 'Psr\\SimpleCache\\';
    if (strncmp($class, $prefix2, strlen($prefix2)) === 0) {
        $file = __DIR__ . '/../psr/simple-cache/src/' . str_replace('\\', '/', substr($class, strlen($prefix2))) . '.php';
        if (is_file($file)) { require $file; return; }
    }

    // Composer\Pcre (полифилл)
    $prefix3 = 'Composer\\Pcre\\';
    if (strncmp($class, $prefix3, strlen($prefix3)) === 0) {
        $file = __DIR__ . '/../composer/pcre/src/' . str_replace('\\', '/', substr($class, strlen($prefix3))) . '.php';
        if (is_file($file)) { require $file; return; }
    }
});