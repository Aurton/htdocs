<?php
spl_autoload_register(function ($class) {
    $base = dirname(__DIR__); // .../vendor_local

    // PhpSpreadsheet
    $prefix = 'PhpOffice\\PhpSpreadsheet\\';
    if (strncmp($class, $prefix, strlen($prefix)) === 0) {
        $file = __DIR__ . '/src/PhpSpreadsheet/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) { require $file; return; }
    }

    // PSR SimpleCache
    $prefixPsr = 'Psr\\SimpleCache\\';
    if (strncmp($class, $prefixPsr, strlen($prefixPsr)) === 0) {
        $file = $base . '/psr/simple-cache/src/' . str_replace('\\', '/', substr($class, strlen($prefixPsr))) . '.php';
        if (is_file($file)) { require $file; return; }
    }

    // Composer\Pcre
    $prefixPcre = 'Composer\\Pcre\\';
    if (strncmp($class, $prefixPcre, strlen($prefixPcre)) === 0) {
        $file = $base . '/composer/pcre/src/' . str_replace('\\', '/', substr($class, strlen($prefixPcre))) . '.php';
        if (is_file($file)) { require $file; return; }
    }

    // ZipStream polyfill
$prefixZip = 'ZipStream\\';
if (strncmp($class, $prefixZip, strlen($prefixZip)) === 0) {
    $file = dirname(__DIR__) . '/zipstream_polyfill/src/' . str_replace('\\', '/', substr($class, strlen($prefixZip))) . '.php';
    if (is_file($file)) { require $file; return; }
    }
});