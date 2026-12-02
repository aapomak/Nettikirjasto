<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: rekisteröityminen.html');
    exit;
}

$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$passwordConfirm = $_POST['password_confirm'] ?? '';

if ($username === '' || $email === '' || $password === '' || $passwordConfirm === '') {
    header('Location: rekisteröityminen.html?virhe=1');
    exit;
}

if (strlen($username) < 3 || strlen($username) > 50) {
    header('Location: rekisteröityminen.html?virhe=1');
    exit;
}

if (strlen($email) > 255) {
    header('Location: rekisteröityminen.html?virhe=2');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: rekisteröityminen.html?virhe=2');
    exit;
}

if (strlen($password) < 8) {
    header('Location: rekisteröityminen.html?virhe=3');
    exit;
}

if (!hash_equals($password, $passwordConfirm)) {
    header('Location: rekisteröityminen.html?virhe=4');
    exit;
}

if (
    strcasecmp($username, getAdminCredentials()['username']) === 0
    || strcasecmp($email, getAdminCredentials()['email']) === 0
) {
    header('Location: rekisteröityminen.html?virhe=5');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    ensureUserTable($pdo);

    $stmt = $pdo->prepare(
        'SELECT id FROM kayttajat
         WHERE username = :username OR email = :email
         LIMIT 1'
    );
    $stmt->execute([
        'username' => $username,
        'email' => $email,
    ]);

    if ($stmt->fetch()) {
        header('Location: rekisteröityminen.html?virhe=5');
        exit;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO kayttajat (username, email, password)
         VALUES (:username, :email, :password)'
    );
    $stmt->execute([
        'username' => $username,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
    ]);

    header('Location: kirjaudu.html?onnistui=1');
    exit;
} catch (PDOException $error) {
    if ((int) $error->getCode() === 23000) {
        header('Location: rekisteröityminen.html?virhe=5');
        exit;
    }

    error_log('Rekisteröitymisvirhe: ' . $error->getMessage());
    header('Location: rekisteröityminen.html?virhe=6');
    exit;
}
