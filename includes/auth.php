<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(array $roles = []): void
{
    $user = current_user();

    if (!$user) {
        header('Location: /Sistema_Escolar/auth/login.php');
        exit;
    }

    if ($roles !== [] && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        echo 'Acceso denegado.';
        exit;
    }
}

function redirect_by_role(string $role): void
{
    $routes = [
        'admin' => '/Sistema_Escolar/admin/dashboard.php',
        'alumno' => '/Sistema_Escolar/alumno/dashboard.php',
        'maestro' => '/Sistema_Escolar/maestro/dashboard.php',
    ];

    header('Location: ' . ($routes[$role] ?? '/Sistema_Escolar/index.php'));
    exit;
}
