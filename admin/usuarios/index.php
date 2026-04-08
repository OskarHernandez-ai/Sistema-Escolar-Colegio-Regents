<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$users = [];
$loadError = null;

if ($pdo) {
    $stmt = $pdo->query("
        SELECT
            u.id_usuario,
            u.username,
            u.estado,
            r.nombre_rol,
            COALESCE(
                CONCAT(a.nombre, ' ', a.apellido),
                m.nombre,
                u.username
            ) AS nombre_mostrar
        FROM usuarios u
        INNER JOIN roles r ON r.id_rol = u.id_rol
        LEFT JOIN alumnos a ON a.id_usuario = u.id_usuario
        LEFT JOIN maestros m ON m.id_usuario = u.id_usuario
        ORDER BY u.id_usuario DESC
    ");
    $users = $stmt->fetchAll();
} else {
    $loadError = 'No se pudo cargar la lista porque no hay conexion con la base de datos.';
}

$pageTitle = 'Usuarios';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="hero">
    <h1>Usuarios</h1>
    <p class="muted">Listado general de usuarios del sistema.</p>
    <div class="actions">
        <a class="btn" href="/Sistema_Escolar/admin/usuarios/create.php">Nuevo usuario</a>
    </div>
</section>

<section class="table-wrapper">
    <?php if (isset($_GET['created'])): ?>
        <div class="alert" style="background: #ecfdf3; color: #027a48; border-color: #abefc6; margin: 1rem;">
            Usuario creado correctamente.
        </div>
    <?php endif; ?>

    <?php if ($loadError): ?>
        <div class="alert" style="margin: 1rem;"><?= htmlspecialchars($loadError) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Usuario</th>
                <th>Nombre</th>
                <th>Rol</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($users === []): ?>
                <tr>
                    <td colspan="5">Todavia no hay usuarios registrados.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= $user['id_usuario'] ?></td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars(trim((string) $user['nombre_mostrar'])) ?></td>
                        <td><?= htmlspecialchars($user['nombre_rol']) ?></td>
                        <td><?= (int) $user['estado'] === 1 ? 'Activo' : 'Inactivo' ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
