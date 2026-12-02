<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

session_start();
requireAdmin();

function adminEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function adminPostString(string $key): string
{
    $value = $_POST[$key] ?? null;
    if (!is_string($value)) {
        throw new InvalidArgumentException('Lomakkeessa on virheellinen arvo.');
    }

    return trim($value);
}

function adminTextLength(string $value): int
{
    $length = preg_match_all('/./us', $value);
    return $length === false ? strlen($value) : $length;
}

function adminPositiveId(string $key): int
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    if ($value === false || $value < 1) {
        throw new InvalidArgumentException('Virheellinen tunniste.');
    }

    return $value;
}

function saveBookStory(int $bookId, string $story): void
{
    $directory = __DIR__ . '/Tarinat';
    if (!is_dir($directory) && !mkdir($directory, 0775, true)) {
        throw new RuntimeException('Tarinakansion luonti epäonnistui.');
    }

    $temporaryFile = tempnam($directory, 'tarina-');
    if ($temporaryFile === false) {
        throw new RuntimeException('Tarinan tallennus epäonnistui.');
    }

    if (file_put_contents($temporaryFile, $story) === false) {
        unlink($temporaryFile);
        throw new RuntimeException('Tarinan tallennus epäonnistui.');
    }

    if (!rename($temporaryFile, $directory . '/' . $bookId . '.txt')) {
        unlink($temporaryFile);
        throw new RuntimeException('Tarinan tallennus epäonnistui.');
    }
}

function readBookStory(int $bookId): string
{
    $path = __DIR__ . '/Tarinat/' . $bookId . '.txt';
    if (!is_file($path)) {
        return '';
    }

    $story = file_get_contents($path);
    if ($story === false) {
        throw new RuntimeException('Kirjan tarinan lukeminen epäonnistui.');
    }

    return $story;
}

$message = '';
$errorMessage = '';
$messages = [
    'book-added' => 'Kirja lisättiin.',
    'book-updated' => 'Kirjan tiedot tallennettiin.',
    'book-deleted' => 'Kirja poistettiin.',
    'reservation-updated' => 'Varauksen tila päivitettiin.',
    'user-deleted' => 'Käyttäjä ja hänen varauksensa poistettiin.',
    'story-saved' => 'Kirjan tarina tallennettiin.',
];

try {
    $pdo = getDatabaseConnection();
    ensureUserTable($pdo);
    ensureReservationTable($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (
            !is_string($csrfToken)
            || empty($_SESSION['admin_csrf'])
            || !hash_equals($_SESSION['admin_csrf'], $csrfToken)
        ) {
            http_response_code(403);
            throw new RuntimeException('Lomakkeen suojaustarkistus epäonnistui. Päivitä sivu ja yritä uudelleen.');
        }

        $action = adminPostString('action');
        if ($action === 'create-book' || $action === 'update-book') {
            $title = adminPostString('title');
            $author = adminPostString('author');
            $genre = adminPostString('genre');
            $description = adminPostString('description');
            $image = adminPostString('image');
            $story = $_POST['story'] ?? '';
            $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
            $bookId = $action === 'update-book' ? adminPositiveId('book_id') : null;

            if (
                !is_string($story) || $title === '' || $author === ''
                || $genre === '' || $description === ''
                || adminTextLength($title) > 50 || adminTextLength($author) > 50
                || adminTextLength($genre) > 50 || adminTextLength($image) > 255
                || adminTextLength($description) > 10000
                || adminTextLength($story) > 100000
                || $quantity === false || $quantity < 0
            ) {
                throw new InvalidArgumentException('Tarkista pakolliset kentät, enimmäispituudet ja kappalemäärä.');
            }

            if ($action === 'create-book') {
                $stmt = $pdo->prepare(
                    'INSERT INTO Kirjat (Nimi, Genre, Kirjailija, Maara, Kuva, Kuvaus)
                     VALUES (:title, :genre, :author, :quantity, :image, :description)'
                );
                $stmt->execute([
                    'title' => $title,
                    'genre' => $genre,
                    'author' => $author,
                    'quantity' => $quantity,
                    'image' => $image === '' ? null : $image,
                    'description' => $description,
                ]);
                if ($story !== '') {
                    saveBookStory((int) $pdo->lastInsertId(), $story);
                }
                $success = 'book-added';
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE Kirjat SET Nimi = :title, Genre = :genre, Kirjailija = :author,
                        Maara = :quantity, Kuva = :image, Kuvaus = :description
                     WHERE id = :id'
                );
                $stmt->execute([
                    'title' => $title,
                    'genre' => $genre,
                    'author' => $author,
                    'quantity' => $quantity,
                    'image' => $image === '' ? null : $image,
                    'description' => $description,
                    'id' => $bookId,
                ]);
                if (isset($_POST['story'])) {
                    saveBookStory($bookId, $story);
                }
                $success = 'book-updated';
            }
        } elseif ($action === 'delete-book') {
            $bookId = adminPositiveId('book_id');
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('DELETE FROM varaukset WHERE book_id = :book_id');
            $stmt->execute(['book_id' => $bookId]);
            $stmt = $pdo->prepare('DELETE FROM Kirjat WHERE id = :book_id');
            $stmt->execute(['book_id' => $bookId]);
            $pdo->commit();
            $storyPath = __DIR__ . '/Tarinat/' . $bookId . '.txt';
            if (is_file($storyPath) && !unlink($storyPath)) {
                error_log('Kirjan tarinatiedoston poisto epäonnistui: ' . $storyPath);
            }
            $success = 'book-deleted';
        } elseif ($action === 'update-reservation') {
            $reservationId = adminPositiveId('reservation_id');
            $status = adminPostString('status');
            if (!in_array($status, ['varattu', 'tilattu', 'palautettu', 'peruttu'], true)) {
                throw new InvalidArgumentException('Virheellinen varauksen tila.');
            }
            $stmt = $pdo->prepare('UPDATE varaukset SET status = :status WHERE id = :id');
            $stmt->execute(['status' => $status, 'id' => $reservationId]);
            $success = 'reservation-updated';
        } elseif ($action === 'delete-user') {
            $userId = adminPositiveId('user_id');
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('DELETE FROM varaukset WHERE user_id = :user_id');
            $stmt->execute(['user_id' => $userId]);
            $stmt = $pdo->prepare('DELETE FROM kayttajat WHERE id = :user_id');
            $stmt->execute(['user_id' => $userId]);
            $pdo->commit();
            $success = 'user-deleted';
        } elseif ($action === 'save-story') {
            $bookId = adminPositiveId('book_id');
            $story = adminPostString('story');
            if (adminTextLength($story) > 100000) {
                throw new InvalidArgumentException('Tarina voi olla enintään 100 000 merkkiä.');
            }
            $stmt = $pdo->prepare('SELECT id FROM Kirjat WHERE id = :id');
            $stmt->execute(['id' => $bookId]);
            if (!$stmt->fetch()) {
                throw new InvalidArgumentException('Kirjaa ei löytynyt.');
            }
            saveBookStory($bookId, $story);
            $success = 'story-saved';
        } else {
            throw new InvalidArgumentException('Tuntematon hallintatoiminto.');
        }

        header('Location: admin.php?message=' . rawurlencode($success));
        exit;
    }

    if (!isset($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    $csrfToken = $_SESSION['admin_csrf'];
    $books = $pdo->query(
        'SELECT id, Nimi AS title, Genre AS genre, Kirjailija AS author,
                Maara AS quantity, Kuva AS image, Kuvaus AS description
         FROM Kirjat ORDER BY id'
    )->fetchAll();
    foreach ($books as &$book) {
        $book['story'] = readBookStory((int) $book['id']);
    }
    unset($book);
    $reservations = $pdo->query(
        'SELECT r.id, r.status, r.created_at, u.username, u.email,
                b.Nimi AS book_title
         FROM varaukset r
         LEFT JOIN kayttajat u ON u.id = r.user_id
         LEFT JOIN Kirjat b ON b.id = r.book_id
         ORDER BY r.created_at DESC, r.id DESC'
    )->fetchAll();
    $users = $pdo->query(
        'SELECT id, username, email, created_at FROM kayttajat ORDER BY id DESC'
    )->fetchAll();

    $messageKey = $_GET['message'] ?? '';
    if (is_string($messageKey) && isset($messages[$messageKey])) {
        $message = $messages[$messageKey];
    }
} catch (PDOException $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin-paneelin tietokantavirhe: ' . $error->getMessage());
    http_response_code(500);
    $errorMessage = 'Tietokantatoiminto epäonnistui.';
} catch (InvalidArgumentException | RuntimeException $error) {
    $errorMessage = $error->getMessage();
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin-paneelin virhe: ' . $error->getMessage());
    http_response_code(500);
    $errorMessage = 'Tietojen käsittely epäonnistui. Tarkista palvelimen loki.';
}

if (!isset($books, $reservations, $users, $csrfToken)) {
    $books = $books ?? [];
    $reservations = $reservations ?? [];
    $users = $users ?? [];
    $csrfToken = $_SESSION['admin_csrf'] ?? '';
}

$reservationStatusLabels = [
    'varattu' => 'Varattu',
    'tilattu' => 'Tilattu',
    'palautettu' => 'Palautettu',
    'peruttu' => 'Peruttu',
];
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin-paneeli – Posionmäen kirjasto</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="topline">
        <div class="container topline-inner">
            <span>Kirjaston hallinta</span>
            <span><a href="index.php">Näytä sivusto</a> · <a href="logout.php">Kirjaudu ulos</a></span>
        </div>
    </div>
    <main class="admin-page">
        <div class="container">
            <header class="admin-heading">
                <div>
                    <p class="eyebrow">Posionmäen kirjasto</p>
                    <h1>Admin-paneeli</h1>
                    <p>Hallitse kirjoja, varauksia ja käyttäjätilejä.</p>
                </div>
                <nav aria-label="Admin-paneelin osiot">
                    <a href="#books">Kirjat (<?= count($books) ?>)</a>
                    <a href="#reservations">Varaukset (<?= count($reservations) ?>)</a>
                    <a href="#users">Käyttäjät (<?= count($users) ?>)</a>
                </nav>
            </header>

            <?php if ($message !== ''): ?>
                <p class="admin-message success" role="status"><?= adminEscape($message) ?></p>
            <?php endif; ?>
            <?php if ($errorMessage !== ''): ?>
                <p class="admin-message error" role="alert"><?= adminEscape($errorMessage) ?></p>
            <?php endif; ?>

            <section class="admin-section" id="books">
                <h2>Lisää kirja</h2>
                <form class="admin-form admin-book-form" method="post">
                    <input type="hidden" name="csrf_token" value="<?= adminEscape($csrfToken) ?>">
                    <input type="hidden" name="action" value="create-book">
                    <label>Kirjan nimi<input name="title" maxlength="50" required></label>
                    <label>Kirjailija<input name="author" maxlength="50" required></label>
                    <label>Aihealue<input name="genre" maxlength="50" required></label>
                    <label>Kappalemäärä<input name="quantity" type="number" min="0" value="1" required></label>
                    <label class="admin-wide">Kansikuvan polku tai URL (valinnainen)<input name="image" maxlength="255" placeholder="kuvat/kansi.jpg"></label>
                    <label class="admin-wide">Kuvaus<textarea name="description" rows="3" maxlength="10000" required></textarea></label>
                    <label class="admin-wide">Kirjan tarina (valinnainen)<textarea name="story" rows="4" maxlength="100000"></textarea></label>
                    <button class="admin-button" type="submit">Lisää kirja</button>
                </form>

                <h2>Kirjat ja aineistot</h2>
                <?php if ($books === []): ?>
                    <p>Kirjoja ei vielä ole.</p>
                <?php endif; ?>
                <div class="admin-record-list">
                    <?php foreach ($books as $book): ?>
                        <?php $bookId = (int) $book['id']; ?>
                        <details class="admin-record">
                            <summary>
                                <span><strong><?= adminEscape($book['title']) ?></strong> · <?= adminEscape($book['author']) ?></span>
                                <span><?= (int) $book['quantity'] ?> kpl</span>
                            </summary>
                            <form class="admin-form" method="post">
                                <input type="hidden" name="csrf_token" value="<?= adminEscape($csrfToken) ?>">
                                <input type="hidden" name="action" value="update-book">
                                <input type="hidden" name="book_id" value="<?= $bookId ?>">
                                <label>Kirjan nimi<input name="title" maxlength="50" value="<?= adminEscape($book['title']) ?>" required></label>
                                <label>Kirjailija<input name="author" maxlength="50" value="<?= adminEscape($book['author']) ?>" required></label>
                                <label>Aihealue<input name="genre" maxlength="50" value="<?= adminEscape($book['genre']) ?>" required></label>
                                <label>Kappalemäärä<input name="quantity" type="number" min="0" value="<?= (int) $book['quantity'] ?>" required></label>
                                <label class="admin-wide">Kansikuvan polku tai URL<input name="image" maxlength="255" value="<?= adminEscape($book['image'] ?? '') ?>"></label>
                                <label class="admin-wide">Kuvaus<textarea name="description" rows="3" maxlength="10000" required><?= adminEscape($book['description']) ?></textarea></label>
                                <label class="admin-wide">Kirjan tarina<textarea name="story" rows="5" maxlength="100000"><?= adminEscape($book['story']) ?></textarea></label>
                                <div class="admin-actions admin-wide">
                                    <button class="admin-button" type="submit">Tallenna muutokset</button>
                                </div>
                            </form>
                            <form class="admin-delete-form" method="post" onsubmit="return confirm('Poistetaanko kirja ja siihen liittyvät varaukset?')">
                                <input type="hidden" name="csrf_token" value="<?= adminEscape($csrfToken) ?>">
                                <input type="hidden" name="action" value="delete-book">
                                <input type="hidden" name="book_id" value="<?= $bookId ?>">
                                <button class="admin-button danger" type="submit">Poista kirja</button>
                            </form>
                        </details>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="admin-section" id="reservations">
                <h2>Varaukset</h2>
                <?php if ($reservations === []): ?>
                    <p>Varauksia ei vielä ole.</p>
                <?php else: ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Kirja</th><th>Käyttäjä</th><th>Sähköposti</th><th>Luotu</th><th>Tila</th><th>Tallenna</th></tr></thead>
                            <tbody>
                            <?php foreach ($reservations as $reservation): ?>
                                <tr>
                                    <td><?= adminEscape($reservation['book_title'] ?? 'Poistettu kirja') ?></td>
                                    <td><?= adminEscape($reservation['username'] ?? 'Poistettu käyttäjä') ?></td>
                                    <td><?= adminEscape($reservation['email'] ?? '—') ?></td>
                                    <td><?= adminEscape($reservation['created_at']) ?></td>
                                    <td colspan="2">
                                        <form class="admin-inline-form" method="post">
                                            <input type="hidden" name="csrf_token" value="<?= adminEscape($csrfToken) ?>">
                                            <input type="hidden" name="action" value="update-reservation">
                                            <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">
                                            <select name="status" aria-label="Varauksen tila">
                                                <?php foreach ($reservationStatusLabels as $value => $label): ?>
                                                    <option value="<?= adminEscape($value) ?>" <?= $reservation['status'] === $value ? 'selected' : '' ?>><?= adminEscape($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="admin-button" type="submit">Päivitä</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <section class="admin-section" id="users">
                <h2>Käyttäjät</h2>
                <?php if ($users === []): ?>
                    <p>Rekisteröityneitä käyttäjiä ei vielä ole.</p>
                <?php else: ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Käyttäjänimi</th><th>Sähköposti</th><th>Luotu</th><th>Toiminnot</th></tr></thead>
                            <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= adminEscape($user['username']) ?></td>
                                    <td><?= adminEscape($user['email']) ?></td>
                                    <td><?= adminEscape($user['created_at']) ?></td>
                                    <td>
                                        <form method="post" onsubmit="return confirm('Poistetaanko käyttäjä ja hänen varauksensa?')">
                                            <input type="hidden" name="csrf_token" value="<?= adminEscape($csrfToken) ?>">
                                            <input type="hidden" name="action" value="delete-user">
                                            <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                            <button class="admin-button danger" type="submit">Poista käyttäjä</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
</body>
</html>
