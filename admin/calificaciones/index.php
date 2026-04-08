<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$grades = [];
$loadError = null;

if ($pdo) {
    $stmt = $pdo->query("
        SELECT
            c.id_calificacion,
            c.calificacion,
            t.nombre AS trimestre,
            al.nombre AS alumno_nombre,
            al.apellido AS alumno_apellido,
            g.nombre AS grupo_nombre,
            m.nombre AS materia_nombre,
            ci.nombre AS ciclo_nombre
        FROM calificaciones c
        INNER JOIN inscripciones i ON i.id_inscripcion = c.id_inscripcion
        INNER JOIN alumnos al ON al.id_alumno = i.id_alumno
        INNER JOIN grupos g ON g.id_grupo = i.id_grupo
        INNER JOIN materias m ON m.id_materia = g.id_materia
        INNER JOIN trimestres t ON t.id_trimestre = c.id_trimestre
        INNER JOIN ciclos ci ON ci.id_ciclo = i.id_ciclo
        ORDER BY al.nombre, al.apellido, t.id_trimestre
    ");
    $grades = $stmt->fetchAll();
} else {
    $loadError = 'No se pudo cargar la lista porque no hay conexion con la base de datos.';
}

$pageTitle = 'Calificaciones';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="hero">
    <h1>Calificaciones</h1>
    <p class="muted">Vista general de calificaciones registradas en el sistema.</p>
</section>

<section class="table-wrapper">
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
                <th>Trimestre</th>
                <th>Ciclo</th>
                <th>Calificacion</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($grades === []): ?>
                <tr>
                    <td colspan="7">Todavia no hay calificaciones registradas.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($grades as $grade): ?>
                    <tr>
                        <td><?= $grade['id_calificacion'] ?></td>
                        <td><?= htmlspecialchars($grade['alumno_nombre'] . ' ' . $grade['alumno_apellido']) ?></td>
                        <td><?= htmlspecialchars($grade['grupo_nombre']) ?></td>
                        <td><?= htmlspecialchars($grade['materia_nombre']) ?></td>
                        <td><?= htmlspecialchars($grade['trimestre']) ?></td>
                        <td><?= htmlspecialchars($grade['ciclo_nombre']) ?></td>
                        <td><?= htmlspecialchars((string) $grade['calificacion']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
