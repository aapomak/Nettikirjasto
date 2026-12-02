<?php

function getAdminCredentials(): array
{
    return [
        'username' => getenv('ADMIN_USERNAME') ?: 'admin',
        'email' => getenv('ADMIN_EMAIL') ?: 'admin@gmail.com',
        'password' => getenv('ADMIN_PASSWORD') ?: 'admin1',
    ];
}

function isAdminLogin(string $username, string $email, string $password): bool
{
    $credentials = getAdminCredentials();

    return hash_equals($credentials['username'], $username)
        && hash_equals($credentials['email'], $email)
        && hash_equals($credentials['password'], $password);
}

function requireAdmin(): void
{
    if (empty($_SESSION['is_admin'])) {
        header('Location: kirjaudu.html');
        exit;
    }
}
