<?php
// /app/config/db.php
$PDO = new PDO(
  'pgsql:host=localhost;port=5432;dbname=basemanagement',
  'postgres', '1597532',
  [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]
);