<?php
require_once __DIR__ . '/database.php';

session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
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
$cart = array_values(array_filter(
    $cart,
    static function ($id): bool {
        if (!is_int($id) && !is_string($id)) {
            return false;
        }

        $validId = filter_var($id, FILTER_VALIDATE_INT);
        return $validId !== false && $validId > 0;
    }
));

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
