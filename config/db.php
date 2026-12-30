<?php

const DB_PATH = __DIR__ . '/../analytics.sqlite';

function dbConnect(string $db): PDO
{
    // SQLite would otherwise silently create an empty database
    if (!is_file($db)) {
        error("Database file not found: $db");
    }

    try {
        $pdo = new PDO("sqlite:$db");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        return $pdo;
    } catch (PDOException $exception) {
        error('Connection with database failed: ' . $exception->getMessage());
    }
}
