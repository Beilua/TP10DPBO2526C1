<?php

declare(strict_types=1);

// build database connection
function connectDatabase(): PDO
{
    // read database settings from environment
    $host = getenv('GUITAR_DB_HOST') ?: 'localhost';
    $port = getenv('GUITAR_DB_PORT') ?: '3306';
    $socket = getenv('GUITAR_DB_SOCKET');
    $user = getenv('GUITAR_DB_USER') ?: 'root';
    $password = getenv('GUITAR_DB_PASSWORD');

    // choose socket or host connection
    $server = $socket ? "unix_socket=$socket" : "host=$host;port=$port";
    // return configured pdo connection
    return new PDO("mysql:$server;dbname=db_guitar_loan_mvvm;charset=utf8mb4", $user, $password === false ? '' : $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_FOUND_ROWS => true,
    ]);
}
