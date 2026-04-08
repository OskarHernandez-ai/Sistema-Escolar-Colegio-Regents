<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$teachers = [];
$loadError = null;

if ($pdo) {
    $teachersStmt = $pdo->query("
        SELECT
            m.id_maestro,
            m.nombre,
            m.correo,
            u.username
        FROM maestros m
        INNER JOIN usuarios u ON u.id_usuario = m.id_usuario
        ORDER BY m.id_maestro DESC
    ");
    $teachers = $teachersStmt->fetchAll();
} else {
    $loadError = 'No se pudo cargar la lista porque no hay conexion con la base de datos.';
}

$pageTitle = 'Maestros';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="hero">
    <h1>Maestros</h1>
    <p class="muted">Listado de maestros registrados en la base de datos.</p>
    <div class="actions">
        <a class="btn" href="/Sistema_Escolar/admin/maestros/create.php">Nuevo maestro</a>
    </div>
</section>

<section class="table-wrapper">
    <?php if (isset($_GET['created'])): ?>
        <div class="alert" style="background: #ecfdf3; color: #027a48; border-color: #abefc6; margin: 1rem;">
            Maestro creado correctamente.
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
                <th>Correo</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($teachers === []): ?>
                <tr>
                    <td colspan="4">Todavia no hay maestros registrados.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($teachers as $teacher): ?>
                    <tr>
                        <td><?= $teacher['id_maestro'] ?></td>
                        <td><?= htmlspecialchars($teacher['username']) ?></td>
                        <td><?= htmlspecialchars($teacher['nombre']) ?></td>
                        <td><?= htmlspecialchars($teacher['correo']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
