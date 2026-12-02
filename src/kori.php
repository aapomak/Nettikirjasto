<?php
require_once __DIR__ . '/database.php';

session_start();
ensureCsrfToken();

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

        if (!in_array($action, ['reserve', 'remove', 'checkout'], true)) {
            http_response_code(400);
            echo json_encode(['error' => 'Virheellinen ostoskoripyyntö.']);
            exit;
        }

        if ($action === 'reserve') {
            if ($bookId === false || $bookId < 1) {
                http_response_code(400);
                exit('Virheellinen kirja.');
            }

            $stmt = $pdo->prepare('SELECT Maara FROM Kirjat WHERE id = :id');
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
                'book_id' => $bookId,
            ]);
            header('Location: varatut.html');
            exit;
        } elseif ($action === 'remove') {
            if ($bookId === false || $bookId < 1) {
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
        } elseif ($action === 'checkout') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "SELECT r.book_id
                 FROM varaukset r
                 INNER JOIN Kirjat b ON b.id = r.book_id
                 WHERE r.user_id = :user_id AND r.status = 'varattu'
                 ORDER BY r.created_at DESC
                 FOR UPDATE"
            );
            $stmt->execute(['user_id' => (int) $_SESSION['user_id']]);
            $checkoutBookIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

            if ($checkoutBookIds !== []) {
                foreach ($checkoutBookIds as $checkoutBookId) {
                    $quantityStmt = $pdo->prepare(
                        'SELECT Maara FROM Kirjat WHERE id = :book_id FOR UPDATE'
                    );
                    $quantityStmt->execute(['book_id' => $checkoutBookId]);
                    $quantity = $quantityStmt->fetchColumn();

                    if ($quantity === false || (int) $quantity < 1) {
                        throw new RuntimeException('Osa kirjoista ei ole enää saatavilla.');
                    }

                    $decrementStmt = $pdo->prepare(
                        'UPDATE Kirjat SET Maara = Maara - 1 WHERE id = :book_id AND Maara > 0'
                    );
                    $decrementStmt->execute(['book_id' => $checkoutBookId]);
                }

                $placeholders = implode(',', array_fill(0, count($checkoutBookIds), '?'));
                $checkoutStmt = $pdo->prepare(
                    "UPDATE varaukset SET status = 'tilattu'
                     WHERE user_id = ? AND status = 'varattu' AND book_id IN ($placeholders)"
                );
                $checkoutStmt->execute(
                    array_merge([(int) $_SESSION['user_id']], $checkoutBookIds)
                );
            }
            $pdo->commit();
        }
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
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Ostoskorin lataus epäonnistui: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Ostoskorin lataus epäonnistui.']);
} catch (RuntimeException $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(409);
    echo json_encode(['error' => $error->getMessage()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (JsonException $error) {
    error_log('Ostoskorin JSON-muotoilu epäonnistui: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Ostoskorin lataus epäonnistui.']);
}
