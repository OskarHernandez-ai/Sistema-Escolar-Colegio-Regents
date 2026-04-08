<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$grades = [];
$loadError = null;

if ($pdo) {
    $gradesStmt = $pdo->query("
        SELECT
            g.id_grado,
            g.nombre AS grado_nombre,
            n.nombre AS nivel_nombre
        FROM grados g
        INNER JOIN niveles n ON n.id_nivel = g.id_nivel
        ORDER BY n.nombre, g.nombre
    ");
    $grades = $gradesStmt->fetchAll();
} else {
    $loadError = 'No se pudo cargar la lista porque no hay conexion con la base de datos.';
}

$pageTitle = 'Grados';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="hero">
    <h1>Grados</h1>
    <p class="muted">Listado de grados registrados en la base de datos.</p>
    <div class="actions">
        <a class="btn" href="/Sistema_Escolar/admin/grados/create.php">Nuevo grado</a>
    </div>
</section>

<section class="table-wrapper">
    <?php if (isset($_GET['created'])): ?>
        <div class="alert" style="background: #ecfdf3; color: #027a48; border-color: #abefc6; margin: 1rem;">
            Grado creado correctamente.
        </div>
    <?php endif; ?>

    <?php if ($loadError): ?>
        <div class="alert" style="margin: 1rem;"><?= htmlspecialchars($loadError) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Grado</th>
                <th>Nivel</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($grades === []): ?>
                <tr>
                    <td colspan="3">Todavia no hay grados registrados.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($grades as $grade): ?>
                    <tr>
                        <td><?= $grade['id_grado'] ?></td>
                        <td><?= htmlspecialchars($grade['grado_nombre']) ?></td>
                        <td><?= htmlspecialchars($grade['nivel_nombre']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
