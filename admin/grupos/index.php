<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$groups = [];
$loadError = null;

if ($pdo) {
    $groupsStmt = $pdo->query("
        SELECT
            g.id_grupo,
            g.nombre,
            gr.nombre AS grado_nombre,
            n.nombre AS nivel_nombre,
            m.nombre AS materia_nombre,
            ma.nombre AS maestro_nombre
        FROM grupos g
        LEFT JOIN grados gr ON gr.id_grado = g.id_grado
        LEFT JOIN niveles n ON n.id_nivel = gr.id_nivel
        LEFT JOIN materias m ON m.id_materia = g.id_materia
        LEFT JOIN maestros ma ON ma.id_maestro = g.id_maestro
        ORDER BY g.id_grupo DESC
    ");
    $groups = $groupsStmt->fetchAll();
} else {
    $loadError = 'No se pudo cargar la lista porque no hay conexion con la base de datos.';
}

$pageTitle = 'Grupos';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="hero">
    <h1>Grupos</h1>
    <p class="muted">Listado de grupos registrados en la base de datos.</p>
    <div class="actions">
        <a class="btn" href="/Sistema_Escolar/admin/grupos/create.php">Nuevo grupo</a>
    </div>
</section>

<section class="table-wrapper">
    <?php if (isset($_GET['created'])): ?>
        <div class="alert" style="background: #ecfdf3; color: #027a48; border-color: #abefc6; margin: 1rem;">
            Grupo creado correctamente.
        </div>
    <?php endif; ?>

    <?php if ($loadError): ?>
        <div class="alert" style="margin: 1rem;"><?= htmlspecialchars($loadError) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Grupo</th>
                <th>Grado</th>
                <th>Materia</th>
                <th>Maestro</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($groups === []): ?>
                <tr>
                    <td colspan="5">Todavia no hay grupos registrados.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($groups as $group): ?>
                    <tr>
                        <td><?= $group['id_grupo'] ?></td>
                        <td><?= htmlspecialchars($group['nombre']) ?></td>
                        <td><?= htmlspecialchars(trim(($group['nivel_nombre'] ?? '') . ' ' . ($group['grado_nombre'] ?? ''))) ?></td>
                        <td><?= htmlspecialchars($group['materia_nombre'] ?? 'Sin materia') ?></td>
                        <td><?= htmlspecialchars($group['maestro_nombre'] ?? 'Sin asignar') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
