<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$inscriptions = [];
$loadError = null;

if ($pdo) {
    $stmt = $pdo->query("
        SELECT
            i.id_inscripcion,
            i.fecha_inscripcion,
            c.nombre AS ciclo_nombre,
            a.nombre AS alumno_nombre,
            a.apellido AS alumno_apellido,
            g.nombre AS grupo_nombre,
            m.nombre AS materia_nombre,
            gr.nombre AS grado_nombre,
            n.nombre AS nivel_nombre
        FROM inscripciones i
        INNER JOIN alumnos a ON a.id_alumno = i.id_alumno
        INNER JOIN grupos g ON g.id_grupo = i.id_grupo
        INNER JOIN ciclos c ON c.id_ciclo = i.id_ciclo
        LEFT JOIN materias m ON m.id_materia = g.id_materia
        LEFT JOIN grados gr ON gr.id_grado = g.id_grado
        LEFT JOIN niveles n ON n.id_nivel = gr.id_nivel
        ORDER BY i.id_inscripcion DESC
    ");
    $inscriptions = $stmt->fetchAll();
} else {
    $loadError = 'No se pudo cargar la lista porque no hay conexion con la base de datos.';
}

$pageTitle = 'Inscripciones';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="hero">
    <h1>Inscripciones</h1>
    <p class="muted">Asigna alumnos a grupos y materias por grado o de forma individual.</p>
    <div class="actions">
        <a class="btn" href="/Sistema_Escolar/admin/inscripciones/create.php">Nueva inscripcion</a>
    </div>
</section>

<section class="table-wrapper">
    <?php if (isset($_GET['created'])): ?>
        <div class="alert" style="background: #ecfdf3; color: #027a48; border-color: #abefc6; margin: 1rem;">
            Inscripciones guardadas correctamente.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['skipped'])): ?>
        <div class="alert" style="margin: 1rem; background: #fffaeb; color: #7a2e0b; border-color: #fedf89;">
            Se omitieron <?= (int) $_GET['skipped'] ?> inscripcion(es) porque ya existian.
        </div>
    <?php endif; ?>

    <?php if ($loadError): ?>
        <div class="alert" style="margin: 1rem;"><?= htmlspecialchars($loadError) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Alumno</th>
                <th>Grupo</th>
                <th>Materia</th>
                <th>Grado</th>
                <th>Ciclo</th>
                <th>Fecha</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($inscriptions === []): ?>
                <tr>
                    <td colspan="7">Todavia no hay inscripciones registradas.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($inscriptions as $inscription): ?>
                    <tr>
                        <td><?= $inscription['id_inscripcion'] ?></td>
                        <td><?= htmlspecialchars($inscription['alumno_nombre'] . ' ' . $inscription['alumno_apellido']) ?></td>
                        <td><?= htmlspecialchars($inscription['grupo_nombre']) ?></td>
                        <td><?= htmlspecialchars($inscription['materia_nombre'] ?? 'Sin materia') ?></td>
                        <td><?= htmlspecialchars(trim(($inscription['nivel_nombre'] ?? '') . ' ' . ($inscription['grado_nombre'] ?? ''))) ?></td>
                        <td><?= htmlspecialchars($inscription['ciclo_nombre']) ?></td>
                        <td><?= htmlspecialchars($inscription['fecha_inscripcion']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
