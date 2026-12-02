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

$cart = $_SESSION['cart'] ?? [];
if (!is_array($cart) || !in_array((int) $bookId, array_map('intval', $cart), true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Kirja ei ole ostoskorissasi.']);
    exit;
}

$storyDirectory = __DIR__ . '/tarinat';
$storyFile = $storyDirectory . '/' . (int) $bookId . '.txt';

$story = is_file($storyFile) ? file_get_contents($storyFile) : '';
echo json_encode([
    'story' => $story === false ? '' : $story,
    'saved' => true,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
