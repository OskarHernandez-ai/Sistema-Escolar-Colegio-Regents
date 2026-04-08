<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$errors = [];
$roles = [];

if (!$pdo) {
    $errors[] = 'No se pudo conectar con la base de datos.';
} else {
    $rolesStmt = $pdo->query("
        SELECT id_rol, nombre_rol
        FROM roles
        ORDER BY id_rol
    ");
    $roles = $rolesStmt->fetchAll();
}

$formData = [
    'username' => trim($_POST['username'] ?? ''),
    'password' => trim($_POST['password'] ?? ''),
    'id_rol' => trim($_POST['id_rol'] ?? ''),
    'estado' => trim($_POST['estado'] ?? '1'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    foreach (['username', 'password', 'id_rol', 'estado'] as $field) {
        if ($formData[$field] === '') {
            $errors[] = 'Todos los campos son obligatorios.';
            break;
        }
    }

    if ($formData['id_rol'] !== '' && !ctype_digit($formData['id_rol'])) {
        $errors[] = 'Selecciona un rol valido.';
    }

    if (!in_array($formData['estado'], ['0', '1'], true)) {
        $errors[] = 'Selecciona un estado valido.';
    }

    if ($errors === []) {
        $checkUserStmt = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE username = :username LIMIT 1');
        $checkUserStmt->execute(['username' => $formData['username']]);

        if ($checkUserStmt->fetch()) {
            $errors[] = 'El nombre de usuario ya existe.';
        }
    }

    if ($errors === []) {
        $stmt = $pdo->prepare("
            INSERT INTO usuarios (username, password, id_rol, estado)
            VALUES (:username, :password, :id_rol, :estado)
        ");
        $stmt->execute([
            'username' => $formData['username'],
            'password' => md5($formData['password']),
            'id_rol' => (int) $formData['id_rol'],
            'estado' => (int) $formData['estado'],
        ]);

        header('Location: /Sistema_Escolar/admin/usuarios/index.php?created=1');
        exit;
    }
}

$pageTitle = 'Nuevo Usuario';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="card" style="margin-top: 2rem;">
    <h1 class="page-title">Registrar usuario</h1>
    <p class="muted">Crea usuarios generales del sistema y asignales un rol.</p>

    <?php foreach ($errors as $error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>

    <div class="card" style="margin-bottom: 1rem; background: #fffaeb; border-color: #fedf89; box-shadow: none;">
        <p style="margin: 0; color: #7a2e0b;">
            Si el rol es alumno o maestro, lo ideal es crear esa cuenta desde sus modulos para que tambien se genere su registro en las tablas <strong>alumnos</strong> o <strong>maestros</strong>.
        </p>
    </div>

    <form method="post" action="/Sistema_Escolar/admin/usuarios/create.php">
        <div class="form-group">
            <label for="username">Usuario</label>
            <input id="username" name="username" type="text" value="<?= htmlspecialchars($formData['username']) ?>" placeholder="nuevo.usuario" required>
        </div>

        <div class="form-group">
            <label for="password">Contrasena</label>
            <input id="password" name="password" type="password" placeholder="Contrasena inicial" required>
        </div>

        <div class="form-group">
            <label for="id_rol">Rol</label>
            <select id="id_rol" name="id_rol" required>
                <option value="">Selecciona un rol</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= $role['id_rol'] ?>" <?= $formData['id_rol'] === (string) $role['id_rol'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($role['nombre_rol']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="estado">Estado</label>
            <select id="estado" name="estado" required>
                <option value="1" <?= $formData['estado'] === '1' ? 'selected' : '' ?>>Activo</option>
                <option value="0" <?= $formData['estado'] === '0' ? 'selected' : '' ?>>Inactivo</option>
            </select>
        </div>

        <button class="btn" type="submit">Guardar usuario</button>
    </form>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
