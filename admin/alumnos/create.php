<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$errors = [];

if (!$pdo) {
    $errors[] = 'No se pudo conectar con la base de datos.';
}

$grades = [];

if ($pdo) {
    $gradesStmt = $pdo->query("
        SELECT
            g.id_grado,
            g.nombre AS grado_nombre,
            n.nombre AS nivel_nombre
        FROM grados g
        INNER JOIN niveles n ON n.id_nivel = g.id_nivel
        ORDER BY n.nombre, g.nombre
    ");
    $grades = $gradesStmt->fetchAll();
}

$formData = [
    'username' => trim($_POST['username'] ?? ''),
    'password' => trim($_POST['password'] ?? ''),
    'nombre' => trim($_POST['nombre'] ?? ''),
    'apellido' => trim($_POST['apellido'] ?? ''),
    'fecha_nacimiento' => trim($_POST['fecha_nacimiento'] ?? ''),
    'correo' => trim($_POST['correo'] ?? ''),
    'id_grado' => trim($_POST['id_grado'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    foreach (['username', 'password', 'nombre', 'apellido', 'fecha_nacimiento', 'correo', 'id_grado'] as $field) {
        if ($formData[$field] === '') {
            $errors[] = 'Todos los campos son obligatorios.';
            break;
        }
    }

    if ($formData['correo'] !== '' && !filter_var($formData['correo'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'El correo no tiene un formato valido.';
    }

    if ($formData['id_grado'] !== '' && !ctype_digit($formData['id_grado'])) {
        $errors[] = 'Selecciona un grado valido.';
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
                'id_rol' => 2,
            ]);

            $userId = (int) $pdo->lastInsertId();

            $studentStmt = $pdo->prepare('
                INSERT INTO alumnos (id_usuario, nombre, apellido, fecha_nacimiento, correo, id_grado)
                VALUES (:id_usuario, :nombre, :apellido, :fecha_nacimiento, :correo, :id_grado)
            ');
            $studentStmt->execute([
                'id_usuario' => $userId,
                'nombre' => $formData['nombre'],
                'apellido' => $formData['apellido'],
                'fecha_nacimiento' => $formData['fecha_nacimiento'],
                'correo' => $formData['correo'],
                'id_grado' => (int) $formData['id_grado'],
            ]);

            $pdo->commit();

            header('Location: /Sistema_Escolar/admin/alumnos/index.php?created=1');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'No fue posible guardar el alumno. Verifica los datos e intenta de nuevo.';
        }
    }
}

$pageTitle = 'Nuevo Alumno';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="card" style="margin-top: 2rem;">
    <h1 class="page-title">Registrar alumno</h1>
    <p class="muted">Este formulario crea el usuario del alumno y su registro academico.</p>

    <?php foreach ($errors as $error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>

    <form method="post" action="/Sistema_Escolar/admin/alumnos/create.php">
        <div class="form-group">
            <label for="username">Usuario</label>
            <input id="username" name="username" type="text" value="<?= htmlspecialchars($formData['username']) ?>" placeholder="usuario.alumno" required>
        </div>
        <div class="form-group">
            <label for="password">Contrasena</label>
            <input id="password" name="password" type="password" placeholder="Contrasena inicial" required>
        </div>
        <div class="form-group">
            <label for="nombre">Nombre</label>
            <input id="nombre" name="nombre" type="text" value="<?= htmlspecialchars($formData['nombre']) ?>" placeholder="Nombre del alumno" required>
        </div>
        <div class="form-group">
            <label for="apellido">Apellido</label>
            <input id="apellido" name="apellido" type="text" value="<?= htmlspecialchars($formData['apellido']) ?>" placeholder="Apellido del alumno" required>
        </div>
        <div class="form-group">
            <label for="fecha_nacimiento">Fecha de nacimiento</label>
            <input id="fecha_nacimiento" name="fecha_nacimiento" type="date" value="<?= htmlspecialchars($formData['fecha_nacimiento']) ?>" required>
        </div>
        <div class="form-group">
            <label for="correo">Correo</label>
            <input id="correo" name="correo" type="email" value="<?= htmlspecialchars($formData['correo']) ?>" placeholder="alumno@colegio.com" required>
        </div>
        <div class="form-group">
            <label for="id_grado">Grado</label>
            <select id="id_grado" name="id_grado" required>
                <option value="">Selecciona un grado</option>
                <?php foreach ($grades as $grade): ?>
                    <option value="<?= $grade['id_grado'] ?>" <?= $formData['id_grado'] === (string) $grade['id_grado'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($grade['nivel_nombre'] . ' - ' . $grade['grado_nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn" type="submit">Guardar</button>
    </form>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
