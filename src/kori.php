<?php
require_once __DIR__ . '/database.php';

session_start();

header('Content-Type: application/json; charset=utf-8');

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
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$cart = $_SESSION['cart'] ?? [];
if (!is_array($cart)) {
    $cart = [];
}
$cart = array_values(array_unique(array_map('intval', array_filter(
    $cart,
    static function ($id): bool {
        if (!is_int($id) && !is_string($id)) {
            return false;
        }

        $validId = filter_var($id, FILTER_VALIDATE_INT);
        return $validId !== false && $validId > 0;
    }
))));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

    $_SESSION['cart'] = array_values(array_filter(
        $cart,
        static fn (int $id): bool => $id !== $bookId
    ));
    $cart = $_SESSION['cart'];
}

try {
    $books = getBooks(getDatabaseConnection(), array_map('intval', $cart));
    echo json_encode([
        'loggedIn' => true,
        'books' => $books,
        'count' => count($books),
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
