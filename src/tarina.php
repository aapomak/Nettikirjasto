<?php
require_once __DIR__ . '/database.php';

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    echo json_encode(['error' => 'Virheellinen pyyntötapa.']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Kirjaudu sisään lukeaksesi tai muokataksesi tarinaa.']);
    exit;
}

$submittedBookId = $_GET['book_id'] ?? ($_POST['book_id'] ?? null);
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
    echo json_encode(['error' => 'Kirja ei ole ostoskorissasi.']);
    exit;
}

$storyDirectory = __DIR__ . '/Tarinat';
$storyFile = $storyDirectory . '/' . (int) $bookId . '.txt';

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

    $story = $_POST['story'] ?? '';
    if (!is_string($story)) {
        http_response_code(400);
        echo json_encode(['error' => 'Virheellinen tarinateksi.']);
        exit;
    }

    $story = substr(str_replace("\r\n", "\n", $story), 0, 100000);

    if (!is_dir($storyDirectory) && !mkdir($storyDirectory, 0775, true)) {
        http_response_code(500);
        echo json_encode(['error' => 'Tarinakansion luonti epäonnistui.']);
        exit;
    }

    $temporaryFile = tempnam($storyDirectory, 'tarina-');
    if ($temporaryFile === false || file_put_contents($temporaryFile, $story) === false) {
        if ($temporaryFile !== false) {
            unlink($temporaryFile);
        }
        http_response_code(500);
        echo json_encode(['error' => 'Tarinan tallentaminen epäonnistui.']);
        exit;
    }

    if (!rename($temporaryFile, $storyFile)) {
        unlink($temporaryFile);
        http_response_code(500);
        echo json_encode(['error' => 'Tarinan tallentaminen epäonnistui.']);
        exit;
    }

    echo json_encode([
        'story' => $story,
        'saved' => true,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$story = is_file($storyFile) ? file_get_contents($storyFile) : '';
echo json_encode([
    'story' => $story === false ? '' : $story,
    'saved' => true,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
