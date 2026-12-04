<?php
declare(strict_types=1);

function database(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) return $connection;
    $host = getenv('IMS_DB_HOST') ?: '127.0.0.1';
    $port = getenv('IMS_DB_PORT') ?: '3307';
    $name = getenv('IMS_DB_NAME') ?: 'internship_management';
    $username = getenv('IMS_DB_USER') ?: 'root';
    $password = getenv('IMS_DB_PASSWORD');
    if ($password === false) $password = '';
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);
    $connection = new PDO($dsn, $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    return $connection;
}
