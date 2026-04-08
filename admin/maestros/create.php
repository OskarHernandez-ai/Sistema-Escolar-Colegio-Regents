<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$errors = [];

if (!$pdo) {
    $errors[] = 'No se pudo conectar con la base de datos.';
}

$formData = [
    'username' => trim($_POST['username'] ?? ''),
    'password' => trim($_POST['password'] ?? ''),
    'nombre' => trim($_POST['nombre'] ?? ''),
    'correo' => trim($_POST['correo'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    foreach (['username', 'password', 'nombre', 'correo'] as $field) {
        if ($formData[$field] === '') {
            $errors[] = 'Todos los campos son obligatorios.';
            break;
        }
    }

    if ($formData['correo'] !== '' && !filter_var($formData['correo'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'El correo no tiene un formato valido.';
    }

    if ($errors === []) {
        $checkUserStmt = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE username = :username LIMIT 1');
        $checkUserStmt->execute(['username' => $formData['username']]);

        if ($checkUserStmt->fetch()) {
            $errors[] = 'El nombre de usuario ya existe.';
        }
    }

    if ($errors === []) {
        try {
            $pdo->beginTransaction();

            $userStmt = $pdo->prepare('
                INSERT INTO usuarios (username, password, id_rol, estado)
                VALUES (:username, :password, :id_rol, 1)
            ');
            $userStmt->execute([
                'username' => $formData['username'],
                'password' => md5($formData['password']),
                'id_rol' => 3,
            ]);

            $userId = (int) $pdo->lastInsertId();

            $teacherStmt = $pdo->prepare('
                INSERT INTO maestros (id_usuario, nombre, correo)
                VALUES (:id_usuario, :nombre, :correo)
            ');
            $teacherStmt->execute([
                'id_usuario' => $userId,
                'nombre' => $formData['nombre'],
                'correo' => $formData['correo'],
            ]);

            $pdo->commit();

            header('Location: /Sistema_Escolar/admin/maestros/index.php?created=1');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'No fue posible guardar el maestro. Verifica los datos e intenta de nuevo.';
        }
    }
}

$pageTitle = 'Nuevo Maestro';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="card" style="margin-top: 2rem;">
    <h1 class="page-title">Registrar maestro</h1>
    <p class="muted">Este formulario crea el usuario del maestro y su registro en el sistema.</p>

    <?php foreach ($errors as $error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>

    <form method="post" action="/Sistema_Escolar/admin/maestros/create.php">
        <div class="form-group">
            <label for="username">Usuario</label>
            <input id="username" name="username" type="text" value="<?= htmlspecialchars($formData['username']) ?>" placeholder="usuario.maestro" required>
        </div>

        <div class="form-group">
            <label for="password">Contrasena</label>
            <input id="password" name="password" type="password" placeholder="Contrasena inicial" required>
        </div>

        <div class="form-group">
            <label for="nombre">Nombre</label>
            <input id="nombre" name="nombre" type="text" value="<?= htmlspecialchars($formData['nombre']) ?>" placeholder="Nombre del maestro" required>
        </div>

        <div class="form-group">
            <label for="correo">Correo</label>
            <input id="correo" name="correo" type="email" value="<?= htmlspecialchars($formData['correo']) ?>" placeholder="maestro@colegio.com" required>
        </div>

        <button class="btn" type="submit">Guardar maestro</button>
    </form>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
