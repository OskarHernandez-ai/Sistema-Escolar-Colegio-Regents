<?php

require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect_by_role(current_user()['role']);
}

$pageTitle = 'Iniciar sesion';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="auth-layout">
    <div class="auth-card">
        <h1 class="page-title">Acceso al sistema</h1>
        <p class="muted">Ingresa con un usuario registrado en la base de datos.</p>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert">Credenciales invalidas, usuario inactivo o sin conexion a la base de datos.</div>
        <?php endif; ?>

        <form action="/Sistema_Escolar/auth/login_process.php" method="post">
            <div class="form-group">
                <label for="username">Usuario</label>
                <input id="username" name="username" type="text" required>
            </div>

            <div class="form-group">
                <label for="password">Contrasena</label>
                <input id="password" name="password" type="password" required>
            </div>

            <button class="btn" type="submit">Entrar</button>
        </form>

        <div class="card" style="margin-top: 1.5rem;">
            <h3>Acceso inicial</h3>
            <p class="muted">Usuario cargado en tu script SQL: admin / 123456</p>
            <p class="muted">Los accesos de alumno y maestro requieren registros en la tabla usuarios.</p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
