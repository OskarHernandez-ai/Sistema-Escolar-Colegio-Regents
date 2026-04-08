<?php

require_once __DIR__ . '/../includes/auth.php';
require_login(['admin']);

$pageTitle = 'Panel de Administrador';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero">
    <h1>Panel del Administrador</h1>
    <p class="muted">Administra los modulos principales del sistema escolar.</p>
    <div class="actions">
        <a class="btn" href="/Sistema_Escolar/admin/alumnos/index.php">Gestionar alumnos</a>
        <a class="btn" href="/Sistema_Escolar/admin/calificaciones/index.php">Ver calificaciones</a>
        <a class="btn" href="/Sistema_Escolar/admin/grados/index.php">Gestionar grados</a>
        <a class="btn" href="/Sistema_Escolar/admin/inscripciones/index.php">Gestionar inscripciones</a>
        <a class="btn" href="/Sistema_Escolar/admin/maestros/index.php">Gestionar maestros</a>
        <a class="btn" href="/Sistema_Escolar/admin/grupos/index.php">Gestionar grupos</a>
        <a class="btn" href="/Sistema_Escolar/admin/usuarios/index.php">Gestionar usuarios</a>
    </div>
</section>

<section class="grid">
    <article class="card">
        <h3>Alumnos</h3>
        <p>Alta, edicion y eliminacion de estudiantes.</p>
    </article>
    <article class="card">
        <h3>Usuarios</h3>
        <p>Listado general y alta manual de usuarios del sistema.</p>
        <a href="/Sistema_Escolar/admin/usuarios/index.php">Ir al modulo</a>
    </article>
    <article class="card">
        <h3>Calificaciones</h3>
        <p>Consulta general de las calificaciones registradas.</p>
        <a href="/Sistema_Escolar/admin/calificaciones/index.php">Ir al modulo</a>
    </article>
    <article class="card">
        <h3>Inscripciones</h3>
        <p>Asigna alumnos a materias por grado completo o individualmente.</p>
        <a href="/Sistema_Escolar/admin/inscripciones/index.php">Ir al modulo</a>
    </article>
    <article class="card">
        <h3>Grados</h3>
        <p>Alta de grados vinculados a los niveles escolares.</p>
        <a href="/Sistema_Escolar/admin/grados/index.php">Ir al modulo</a>
    </article>
    <article class="card">
        <h3>Maestros</h3>
        <p>Alta de maestros con usuario de acceso al sistema.</p>
        <a href="/Sistema_Escolar/admin/maestros/index.php">Ir al modulo</a>
    </article>
    <article class="card">
        <h3>Materias</h3>
        <p>Base preparada para administrar catalogo y asignaciones.</p>
    </article>
    <article class="card">
        <h3>Grupos</h3>
        <p>Alta de grupos con grado, materia y maestro.</p>
        <a href="/Sistema_Escolar/admin/grupos/index.php">Ir al modulo</a>
    </article>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
