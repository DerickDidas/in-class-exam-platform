<?php
$localConfig = __DIR__ . '/config.local.php';
$config = require is_file($localConfig) ? $localConfig : __DIR__ . '/config.php';
date_default_timezone_set($config['timezone'] ?? 'UTC');
try {
    $pdo = new PDO(
        'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4',
        $config['db_user'], $config['db_password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false, PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'"]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check backend/config.local.php and import database/schema.sql.');
}
