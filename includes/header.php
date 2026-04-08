<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? 'Sistema Escolar';
$user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="/Sistema_Escolar/assets/css/styles.css">
</head>
<body>
    <header class="site-header">
        <div class="container nav">
            <a class="brand" href="/Sistema_Escolar/index.php">Sistema Escolar</a>
            <nav>
                <?php if ($user): ?>
                    <span class="nav-user"><?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['role']) ?>)</span>
                    <a href="/Sistema_Escolar/auth/logout.php">Cerrar sesion</a>
                <?php else: ?>
                    <a href="/Sistema_Escolar/auth/login.php">Iniciar sesion</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="container">
