<?php
declare(strict_types=1);

function databaseName(): string
{
    $name = getenv('TRAVELINK_DB_NAME') ?: 'travelink_uas';
    if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]{0,63}$/D', $name)) {
        throw new RuntimeException('Nama database Travelink tidak valid.');
    }
    return $name;
}

function connect(bool $withDatabase = true): PDO
{
    $host = getenv('TRAVELINK_DB_HOST') ?: '127.0.0.1';
    $port = (int) (getenv('TRAVELINK_DB_PORT') ?: 3306);
    $database = $withDatabase ? ';dbname=' . databaseName() : '';
    return new PDO(
        "mysql:host=$host;port=$port$database;charset=utf8mb4",
        getenv('TRAVELINK_DB_USER') ?: 'root',
        getenv('TRAVELINK_DB_PASSWORD') ?: '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    );
}

function query(PDO $db, string $sql, array $values = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement;
}
