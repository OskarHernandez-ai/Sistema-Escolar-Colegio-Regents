<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$errors = [];

if (!$pdo) {
    $errors[] = 'No se pudo conectar con la base de datos.';
}

$levels = [];

if ($pdo) {
    $levelsStmt = $pdo->query("
        SELECT id_nivel, nombre
        FROM niveles
        ORDER BY nombre
    ");
    $levels = $levelsStmt->fetchAll();
}

$formData = [
    'nombre' => trim($_POST['nombre'] ?? ''),
    'id_nivel' => trim($_POST['id_nivel'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    foreach (['nombre', 'id_nivel'] as $field) {
        if ($formData[$field] === '') {
            $errors[] = 'Nombre y nivel son obligatorios.';
            break;
        }
    }

    if ($formData['id_nivel'] !== '' && !ctype_digit($formData['id_nivel'])) {
        $errors[] = 'Selecciona un nivel valido.';
    }

    if ($errors === []) {
        $stmt = $pdo->prepare("
            INSERT INTO grados (nombre, id_nivel)
            VALUES (:nombre, :id_nivel)
        ");
        $stmt->execute([
            'nombre' => $formData['nombre'],
            'id_nivel' => (int) $formData['id_nivel'],
        ]);

        header('Location: /Sistema_Escolar/admin/grados/index.php?created=1');
        exit;
    }
}

$pageTitle = 'Nuevo Grado';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="card" style="margin-top: 2rem;">
    <h1 class="page-title">Registrar grado</h1>
    <p class="muted">Crea un grado y vincúlalo con uno de los niveles disponibles.</p>

    <?php foreach ($errors as $error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>

    <?php if ($levels === []): ?>
        <div class="alert">Primero necesitas tener al menos un nivel registrado.</div>
    <?php endif; ?>

    <form method="post" action="/Sistema_Escolar/admin/grados/create.php">
        <div class="form-group">
            <label for="nombre">Nombre del grado</label>
            <input id="nombre" name="nombre" type="text" value="<?= htmlspecialchars($formData['nombre']) ?>" placeholder="1°, 2°, 3°" required>
        </div>

        <div class="form-group">
            <label for="id_nivel">Nivel</label>
            <select id="id_nivel" name="id_nivel" required>
                <option value="">Selecciona un nivel</option>
                <?php foreach ($levels as $level): ?>
                    <option value="<?= $level['id_nivel'] ?>" <?= $formData['id_nivel'] === (string) $level['id_nivel'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($level['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button class="btn" type="submit">Guardar grado</button>
    </form>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
