<?php
// PostgreSQL: BaseManagement / postgres /  / localhost:5432
$pdo = db();
function db() {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = 'pgsql:host=127.0.0.1;port=5432;dbname=basemanagement';
    $user = 'myapp_user';
    $pass = 'G147258369g';
    $opt = array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    );
    $pdo = new PDO($dsn, $user, $pass, $opt);
    return $pdo;
}
