<?php
require_once __DIR__ . '/../lib/auth.php';
audit($PDO,'logout','logout','Выход');
session_destroy();
header('Location: ?page=login');
