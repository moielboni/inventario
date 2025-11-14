<?php
// src/db.php - conexión PDO reusable
$config = require __DIR__ . '/../config.php';
$dbCfg = $config['db'];

$dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $dbCfg['host'], $dbCfg['port'], $dbCfg['dbname']);

try {
    $pdo = new PDO($dsn, $dbCfg['user'], $dbCfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // En producción loguear en archivo y mostrar mensaje genérico
    http_response_code(500);
    echo 'Error de conexión a la base de datos.';
    exit;
}

return $pdo;
