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

function ensureUserTable(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS kayttajat (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            username VARCHAR(50) NOT NULL,
            email VARCHAR(255) NOT NULL,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_username (username),
            UNIQUE KEY unique_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}

function ensureReservationTable(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS varaukset (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            book_id INT NOT NULL,
            status ENUM('varattu', 'tilattu', 'palautettu', 'peruttu') NOT NULL DEFAULT 'varattu',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_user_book (user_id, book_id),
            KEY reservation_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $pdo->exec(
        "ALTER TABLE varaukset
         MODIFY COLUMN status ENUM('varattu', 'tilattu', 'palautettu', 'peruttu') NOT NULL DEFAULT 'varattu'"
    );
}

function ensureCsrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function saveBookStory(int $bookId, string $story): void
{
    $directory = __DIR__ . '/Tarinat';
    if (!is_dir($directory) && !mkdir($directory, 0775, true)) {
        throw new RuntimeException('Tarinakansion luonti epäonnistui.');
    }

    $temporaryFile = tempnam($directory, 'tarina-');
    if ($temporaryFile === false) {
        throw new RuntimeException('Tarinan tallennus epäonnistui.');
    }

    if (file_put_contents($temporaryFile, $story) === false) {
        unlink($temporaryFile);
        throw new RuntimeException('Tarinan tallennus epäonnistui.');
    }

    if (!rename($temporaryFile, $directory . '/' . $bookId . '.txt')) {
        unlink($temporaryFile);
        throw new RuntimeException('Tarinan tallennus epäonnistui.');
    }
}

function readBookStory(int $bookId): string
{
    $path = __DIR__ . '/Tarinat/' . $bookId . '.txt';
    if (!is_file($path)) {
        return '';
    }

    $story = file_get_contents($path);
    if ($story === false) {
        throw new RuntimeException('Kirjan tarinan lukeminen epäonnistui.');
    }

    return $story;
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
