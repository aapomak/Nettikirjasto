<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'loggedIn' => false,
        'bookIds' => [],
        'count' => 0,
    ]);
    exit;
}

$cart = $_SESSION['cart'] ?? [];
echo json_encode([
    'loggedIn' => true,
    'bookIds' => array_values($cart),
    'count' => count($cart),
], JSON_UNESCAPED_UNICODE);
