<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($username === '' || $password === '' || !$pdo) {
    header('Location: /Sistema_Escolar/auth/login.php?error=1');
    exit;
}

$sql = "
    SELECT
        u.id_usuario,
        u.username,
        u.password,
        u.estado,
        r.nombre_rol AS role,
        COALESCE(
            a.nombre,
            m.nombre,
            u.username
        ) AS display_name
    FROM usuarios u
    INNER JOIN roles r ON r.id_rol = u.id_rol
    LEFT JOIN alumnos a ON a.id_usuario = u.id_usuario
    LEFT JOIN maestros m ON m.id_usuario = u.id_usuario
    WHERE u.username = :username
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['username' => $username]);
$user = $stmt->fetch();

if (
    $user &&
    (int) $user['estado'] === 1 &&
    $user['password'] === md5($password)
) {
    $_SESSION['user'] = [
        'id_usuario' => (int) $user['id_usuario'],
        'username' => $user['username'],
        'name' => $user['display_name'],
        'role' => $user['role'],
    ];

    redirect_by_role($user['role']);
}

header('Location: /Sistema_Escolar/auth/login.php?error=1');
exit;
