<?php
declare(strict_types=1);

const DB_HOST = 'localhost';
const DB_NAME = 'gestione_scuderia';
const DB_USER = 'root';   // cambia in base al tuo ambiente
const DB_PASS = 'root';       // XAMPP: vuota; MAMP: 'root'

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    return $pdo;
}