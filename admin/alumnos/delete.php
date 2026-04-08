<?php

require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);

$studentId = $_GET['id'] ?? '1';
$pageTitle = 'Eliminar Alumno';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="card" style="margin-top: 2rem;">
    <h1 class="page-title">Eliminar alumno</h1>
    <p>Este es un punto de confirmacion para eliminar el alumno con ID <?= htmlspecialchars((string) $studentId) ?>.</p>
    <p class="muted">Cuando conectemos la base de datos, aqui iria la confirmacion real.</p>
    <div class="actions">
        <a class="btn btn-danger" href="/Sistema_Escolar/admin/alumnos/index.php">Confirmar eliminacion</a>
        <a class="btn" href="/Sistema_Escolar/admin/alumnos/index.php">Cancelar</a>
    </div>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
