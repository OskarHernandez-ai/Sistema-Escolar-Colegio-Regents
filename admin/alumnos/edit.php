<?php

require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);

$studentId = $_GET['id'] ?? '1';
$pageTitle = 'Editar Alumno';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="card" style="margin-top: 2rem;">
    <h1 class="page-title">Editar alumno</h1>
    <p class="muted">Edicion de demostracion para el alumno con ID <?= htmlspecialchars((string) $studentId) ?>.</p>

    <form>
        <div class="form-group">
            <label for="nombre">Nombre completo</label>
            <input id="nombre" type="text" value="Alumno Demo">
        </div>
        <div class="form-group">
            <label for="matricula">Matricula</label>
            <input id="matricula" type="text" value="A00<?= htmlspecialchars((string) $studentId) ?>">
        </div>
        <button class="btn" type="submit">Actualizar</button>
    </form>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
