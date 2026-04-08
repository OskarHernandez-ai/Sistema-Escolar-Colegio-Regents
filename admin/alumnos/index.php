<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$students = [];
$loadError = null;
$orphanStudentUsers = 0;

if ($pdo) {
    $studentsStmt = $pdo->query("
        SELECT
            a.id_alumno,
            a.nombre,
            a.apellido,
            a.correo,
            u.username,
            g.nombre AS grado_nombre,
            n.nombre AS nivel_nombre
        FROM alumnos a
        INNER JOIN usuarios u ON u.id_usuario = a.id_usuario
        LEFT JOIN grados g ON g.id_grado = a.id_grado
        LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
        ORDER BY a.id_alumno DESC
    ");
    $students = $studentsStmt->fetchAll();

    $orphanStmt = $pdo->query("
        SELECT COUNT(*) AS total
        FROM usuarios u
        LEFT JOIN alumnos a ON a.id_usuario = u.id_usuario
        WHERE u.id_rol = 2
          AND a.id_alumno IS NULL
    ");
    $orphanStudentUsers = (int) ($orphanStmt->fetch()['total'] ?? 0);
} else {
    $loadError = 'No se pudo cargar la lista porque no hay conexion con la base de datos.';
}

$pageTitle = 'Alumnos';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="hero">
    <h1>Alumnos</h1>
    <p class="muted">Listado de alumnos registrados en la base de datos.</p>
    <div class="actions">
        <a class="btn" href="/Sistema_Escolar/admin/alumnos/create.php">Nuevo alumno</a>
    </div>
</section>

<section class="table-wrapper">
    <?php if (isset($_GET['created'])): ?>
        <div class="alert" style="background: #ecfdf3; color: #027a48; border-color: #abefc6; margin: 1rem;">
            Alumno creado correctamente.
        </div>
    <?php endif; ?>

    <?php if ($loadError): ?>
        <div class="alert" style="margin: 1rem;"><?= htmlspecialchars($loadError) ?></div>
    <?php endif; ?>

    <?php if ($orphanStudentUsers > 0): ?>
        <div class="alert" style="margin: 1rem; background: #fffaeb; color: #7a2e0b; border-color: #fedf89;">
            Hay <?= $orphanStudentUsers ?> usuario(s) con rol alumno en <strong>usuarios</strong>, pero sin registro en la tabla <strong>alumnos</strong>. Esos no aparecen aqui.
        </div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Usuario</th>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Grado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($students === []): ?>
                <tr>
                    <td colspan="5">Todavia no hay alumnos registrados.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?= $student['id_alumno'] ?></td>
                        <td><?= htmlspecialchars($student['username']) ?></td>
                        <td><?= htmlspecialchars($student['nombre'] . ' ' . $student['apellido']) ?></td>
                        <td><?= htmlspecialchars($student['correo']) ?></td>
                        <td><?= htmlspecialchars(trim(($student['nivel_nombre'] ?? '') . ' ' . ($student['grado_nombre'] ?? ''))) ?></td>
                        <td>
                            <a href="/Sistema_Escolar/admin/alumnos/edit.php?id=<?= $student['id_alumno'] ?>">Editar</a>
                            |
                            <a href="/Sistema_Escolar/admin/alumnos/delete.php?id=<?= $student['id_alumno'] ?>">Eliminar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
