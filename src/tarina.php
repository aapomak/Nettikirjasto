<?php
require_once __DIR__ . '/database.php';

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Tarinaa voidaan vain lukea.']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Kirjaudu sisään lukeaksesi tarinaa.']);
    exit;
}

$submittedBookId = $_GET['book_id'] ?? null;
$bookId = is_string($submittedBookId)
    ? filter_var($submittedBookId, FILTER_VALIDATE_INT)
    : false;

if ($bookId === false || $bookId < 1) {
    http_response_code(400);
    echo json_encode(['error' => 'Virheellinen kirjan tunniste.']);
    exit;
}

$pdo = getDatabaseConnection();
ensureReservationTable($pdo);
$reservation = $pdo->prepare(
    "SELECT id FROM varaukset
     WHERE user_id = :user_id AND book_id = :book_id AND status = 'varattu'
     LIMIT 1"
);
$reservation->execute([
    'user_id' => (int) $_SESSION['user_id'],
    'book_id' => (int) $bookId,
]);

if (!$reservation->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Kirja ei ole omissa kirjoissasi.']);
    exit;
}

echo json_encode([
    'story' => readBookStory($bookId),
    'saved' => true,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
