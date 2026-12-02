<?php

function getDatabaseConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=db;dbname=Nettikirjasto_Tietokanta;charset=utf8mb4',
            'user1',
            'pass',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $pdo->exec('SET NAMES utf8mb4');
    }

    return $pdo;
}

function getBooks(PDO $pdo, ?array $ids = null): array
{
    if ($ids !== null) {
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, Nimi AS title, Genre AS genre, Kirjailija AS author,
                    Maara AS quantity, Kuva AS image, Kuvaus AS description
             FROM Kirjat
             WHERE id IN ($placeholders)
             ORDER BY id"
        );
        $stmt->execute($ids);
    } else {
        $stmt = $pdo->query(
            'SELECT id, Nimi AS title, Genre AS genre, Kirjailija AS author,
                    Maara AS quantity, Kuva AS image, Kuvaus AS description
             FROM Kirjat
             ORDER BY id'
        );
    }

    return array_map(
        static function (array $book): array {
            $book['id'] = (int) $book['id'];
            $book['quantity'] = (int) $book['quantity'];
            return $book;
        },
        $stmt->fetchAll()
    );
}
