<?php
require_once __DIR__ . '/database.php';

session_start();

header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    echo json_encode(['error' => 'Virheellinen pyyntötapa.']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        http_response_code(401);
        echo json_encode(['error' => 'Kirjaudu sisään muokataksesi ostoskoria.']);
        exit;
    }

    echo json_encode([
        'loggedIn' => false,
        'books' => [],
        'count' => 0,
        'csrfToken' => $_SESSION['csrf_token'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    ensureUserTable($pdo);
    $userStmt = $pdo->prepare('SELECT id FROM kayttajat WHERE id = :id LIMIT 1');
    $userStmt->execute(['id' => (int) $_SESSION['user_id']]);
    if (!$userStmt->fetchColumn()) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            http_response_code(401);
            echo json_encode(['error' => 'Käyttäjätiliä ei löytynyt. Kirjaudu uudelleen sisään.']);
            exit;
        }

        echo json_encode([
            'loggedIn' => false,
            'books' => [],
            'count' => 0,
            'csrfToken' => $_SESSION['csrf_token'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    ensureReservationTable($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (
            !is_string($csrfToken)
            || empty($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)
        ) {
            http_response_code(403);
            echo json_encode(['error' => 'Pyyntöä ei voitu vahvistaa. Päivitä sivu ja yritä uudelleen.']);
            exit;
        }

        $action = $_POST['action'] ?? '';
        $submittedBookId = $_POST['book_id'] ?? null;
        $bookId = is_string($submittedBookId)
            ? filter_var($submittedBookId, FILTER_VALIDATE_INT)
            : false;

        if ($action !== 'remove' || $bookId === false || $bookId < 1) {
            http_response_code(400);
            echo json_encode(['error' => 'Virheellinen ostoskoripyyntö.']);
            exit;
        }

        $stmt = $pdo->prepare(
            "UPDATE varaukset SET status = 'peruttu'
             WHERE user_id = :user_id AND book_id = :book_id AND status = 'varattu'"
        );
        $stmt->execute([
            'user_id' => (int) $_SESSION['user_id'],
            'book_id' => $bookId,
        ]);
    }

    $stmt = $pdo->prepare(
        "SELECT book_id FROM varaukset
         WHERE user_id = :user_id AND status = 'varattu'
         ORDER BY created_at DESC"
    );
    $stmt->execute(['user_id' => (int) $_SESSION['user_id']]);
    $bookIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    $books = getBooks($pdo, $bookIds);
    echo json_encode([
        'loggedIn' => true,
        'books' => $books,
        'count' => count($books),
        'csrfToken' => $_SESSION['csrf_token'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
} catch (PDOException $error) {
    error_log('Ostoskorin lataus epäonnistui: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Ostoskorin lataus epäonnistui.']);
} catch (JsonException $error) {
    error_log('Ostoskorin JSON-muotoilu epäonnistui: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Ostoskorin lataus epäonnistui.']);
}
