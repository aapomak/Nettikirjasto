<?php
require_once __DIR__ . '/database.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Varaus vaatii POST-pyynnön.');
}

if (empty($_SESSION['user_id']) || !empty($_SESSION['is_admin'])) {
    header('Location: kirjaudu.html');
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (
    !is_string($csrfToken)
    || empty($_SESSION['csrf_token'])
    || !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    http_response_code(403);
    exit('Pyyntöä ei voitu vahvistaa. Päivitä sivu ja yritä uudelleen.');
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
    $pdo = getDatabaseConnection();
    ensureUserTable($pdo);
    $userStmt = $pdo->prepare('SELECT id FROM kayttajat WHERE id = :id LIMIT 1');
    $userStmt->execute(['id' => (int) $_SESSION['user_id']]);
    if (!$userStmt->fetchColumn()) {
        $_SESSION = [];
        header('Location: kirjaudu.html?virhe=1');
        exit;
    }

    ensureReservationTable($pdo);
    $stmt = $pdo->prepare(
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

    $stmt = $pdo->prepare(
        "INSERT INTO varaukset (user_id, book_id, status)
         VALUES (:user_id, :book_id, 'varattu')
         ON DUPLICATE KEY UPDATE status = 'varattu', created_at = CURRENT_TIMESTAMP"
    );
    $stmt->execute([
        'user_id' => (int) $_SESSION['user_id'],
        'book_id' => (int) $bookId,
    ]);
} catch (PDOException $error) {
    error_log('Kirjan varaaminen epäonnistui: ' . $error->getMessage());
    http_response_code(500);
    exit('Varauksen tallentaminen epäonnistui.');
}

header('Location: varatut.html');
exit;

