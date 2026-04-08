<?php

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect_by_role(current_user()['role']);
}

$pageTitle = 'Inicio';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <h1>Bienvenido al Sistema Escolar</h1>
    <p class="muted">
        Base inicial para administrar alumnos, maestros y materias con acceso por roles.
    </p>
    <div class="actions">
        <a class="btn" href="/Sistema_Escolar/auth/login.php">Iniciar sesion</a>
    </div>
</section>

<section class="grid">
    <article class="card">
        <h3>Administracion</h3>
        <p>Gestion de alumnos, maestros, materias y panel principal.</p>
    </article>
    <article class="card">
        <h3>Area del Alumno</h3>
        <p>Consulta rapida del panel del estudiante y acceso personalizado.</p>
    </article>
    <article class="card">
        <h3>Area del Maestro</h3>
        <p>Espacio inicial para seguimiento academico y materias asignadas.</p>
    </article>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
