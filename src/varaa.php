<?php
require_once __DIR__ . '/database.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Varaus vaatii POST-pyynnön.');
}

if (!isset($_SESSION['user_id'])) {
    header('Location: kirjaudu.html');
    exit;
}

$submittedBookId = $_POST['book_id'] ?? null;
$bookId = is_string($submittedBookId)
    ? filter_var($submittedBookId, FILTER_VALIDATE_INT)
    : false;

if ($bookId === false || $bookId < 1) {
    http_response_code(400);
    exit('Virheellinen kirja.');
}

try {
    $stmt = getDatabaseConnection()->prepare(
        'SELECT Maara FROM Kirjat WHERE id = :id'
    );
    $stmt->execute(['id' => $bookId]);
    $book = $stmt->fetch();

    if (!$book) {
        http_response_code(404);
        exit('Kirjaa ei löytynyt.');
    }

    if ((int) $book['Maara'] < 1) {
        http_response_code(409);
        exit('Kirjaa ei ole saatavilla.');
    }
} catch (PDOException $error) {
    error_log('Kirjan varaaminen epäonnistui: ' . $error->getMessage());
    http_response_code(500);
    exit('Varauksen tallentaminen epäonnistui.');
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (!in_array((int) $bookId, $_SESSION['cart'], true)) {
    $_SESSION['cart'][] = (int) $bookId;
}

header('Location: varatut.html');
exit;

