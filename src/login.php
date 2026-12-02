<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kirjaudu.html');
    exit;
}

$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $email === '' || $password === '') {
    header('Location: kirjaudu.html?virhe=1');
    exit;
}

try {
    if (isAdminLogin($username, $email, $password)) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = 0;
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        $_SESSION['is_admin'] = true;

        header('Location: admin.php');
        exit;
    }

    $pdo = getDatabaseConnection();

    $stmt = $pdo->prepare(
        'SELECT id, username, email, password
         FROM kayttajat
         WHERE username = :username AND email = :email
         LIMIT 1'
    );
    $stmt->execute([
        'username' => $username,
        'email' => $email,
    ]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['is_admin'] = false;

        header('Location: index.php');
        exit;
    }

    header('Location: kirjaudu.html?virhe=1');
    exit;
} catch (Throwable $error) {
    error_log('Kirjautumisvirhe: ' . $error->getMessage());
    header('Location: kirjaudu.html?virhe=2');
    exit;
}
