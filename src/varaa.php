<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: kirjaudu.html');
    exit;
}

$bookId = $_POST['book_id'] ?? '';
$bookIds = [
    'harakan-elama',
    'maentie',
    'suomen-historia',
    'matematiikan-kauhut',
    'geometricaalinen-syoksy',
    'st1-suur-ryosto',
    'smarketin-tapaturma',
    'tokmannin-kellari-hirio',
    'final-boss',
    'harakkojen-salaisuus',
    'niko-files',
    'suvun-kumivene',
    'harakan-elama-2',
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($bookId, $bookIds, true)) {
    http_response_code(400);
    exit('Virheellinen kirja.');
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (!in_array($bookId, $_SESSION['cart'], true)) {
    $_SESSION['cart'][] = $bookId;
}

header('Location: varatut.html');
exit;

