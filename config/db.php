<?php
$dbHost = '127.0.0.1;port=4306';
$dbName = 'online_exam_system';
$dbUser = 'root';
$dbPass = '';

if (!defined('BASE_URL')) {
    define('BASE_URL', '/online-exam-system');
}

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed.');
}