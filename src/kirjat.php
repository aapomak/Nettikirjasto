<?php
require_once __DIR__ . '/database.php';

session_start();
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-CSRF-Token: ' . $_SESSION['csrf_token']);

try {
    echo json_encode(
        getBooks(getDatabaseConnection()),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
} catch (PDOException $error) {
    error_log('Kirjojen latausvirhe: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Kirjojen lataus epäonnistui.']);
} catch (JsonException $error) {
    error_log('Kirjojen JSON-muotoilu epäonnistui: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Kirjojen lataus epäonnistui.']);
}
