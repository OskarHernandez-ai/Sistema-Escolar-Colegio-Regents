<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

require_login(['alumno']);

$studentInfo = null;
$studentGrades = [];
$loadError = null;

if ($pdo) {
    $studentStmt = $pdo->prepare("
        SELECT
            a.id_alumno,
            a.nombre,
            a.apellido
        FROM alumnos a
        WHERE a.id_usuario = :id_usuario
        LIMIT 1
    ");
    $studentStmt->execute([
        'id_usuario' => current_user()['id_usuario'],
    ]);
    $studentInfo = $studentStmt->fetch();

    if ($studentInfo) {
        $gradesStmt = $pdo->prepare("
            SELECT
                c.calificacion,
                t.nombre AS trimestre,
                m.nombre AS materia_nombre,
                g.nombre AS grupo_nombre,
                ci.nombre AS ciclo_nombre
            FROM calificaciones c
            INNER JOIN inscripciones i ON i.id_inscripcion = c.id_inscripcion
            INNER JOIN grupos g ON g.id_grupo = i.id_grupo
            INNER JOIN materias m ON m.id_materia = g.id_materia
            INNER JOIN trimestres t ON t.id_trimestre = c.id_trimestre
            INNER JOIN ciclos ci ON ci.id_ciclo = i.id_ciclo
            WHERE i.id_alumno = :id_alumno
            ORDER BY t.id_trimestre, m.nombre
        ");
        $gradesStmt->execute([
            'id_alumno' => $studentInfo['id_alumno'],
        ]);
        $studentGrades = $gradesStmt->fetchAll();
    } else {
        $loadError = 'Tu usuario no esta vinculado con un registro en la tabla alumnos.';
    }
} else {
    $loadError = 'No se pudo conectar con la base de datos.';
}

$pageTitle = 'Panel del Alumno';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero">
    <h1>Panel del Alumno</h1>
    <p class="muted">Bienvenido a tu espacio academico.</p>
</section>

<section class="grid">
    <article class="card">
        <h3>Mis materias</h3>
        <p>Consulta el listado de materias y grupos que tienes inscritos.</p>
    </article>
    <article class="card">
        <h3>Calificaciones</h3>
        <p>Consulta tus resultados por materia y trimestre.</p>
    </article>
</section>

<section class="table-wrapper" style="margin-top: 1.5rem;">
    <?php if ($loadError): ?>
        <div class="alert" style="margin: 1rem;"><?= htmlspecialchars($loadError) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Materia</th>
                <th>Grupo</th>
                <th>Trimestre</th>
                <th>Ciclo</th>
                <th>Calificacion</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($studentGrades === []): ?>
                <tr>
                    <td colspan="5">Todavia no tienes calificaciones registradas.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($studentGrades as $grade): ?>
                    <tr>
                        <td><?= htmlspecialchars($grade['materia_nombre']) ?></td>
                        <td><?= htmlspecialchars($grade['grupo_nombre']) ?></td>
                        <td><?= htmlspecialchars($grade['trimestre']) ?></td>
                        <td><?= htmlspecialchars($grade['ciclo_nombre']) ?></td>
                        <td><?= htmlspecialchars((string) $grade['calificacion']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
