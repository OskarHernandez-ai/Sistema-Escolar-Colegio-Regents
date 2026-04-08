<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$errors = [];

if (!$pdo) {
    $errors[] = 'No se pudo conectar con la base de datos.';
}

$grades = [];
$subjects = [];
$teachers = [];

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

    $subjectsStmt = $pdo->query("
        SELECT id_materia, nombre
        FROM materias
        ORDER BY nombre
    ");
    $subjects = $subjectsStmt->fetchAll();

    $teachersStmt = $pdo->query("
        SELECT id_maestro, nombre
        FROM maestros
        ORDER BY nombre
    ");
    $teachers = $teachersStmt->fetchAll();
}

$formData = [
    'nombre' => trim($_POST['nombre'] ?? ''),
    'id_grado' => trim($_POST['id_grado'] ?? ''),
    'id_materia' => trim($_POST['id_materia'] ?? ''),
    'id_maestro' => trim($_POST['id_maestro'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    foreach (['nombre', 'id_grado', 'id_materia'] as $field) {
        if ($formData[$field] === '') {
            $errors[] = 'Nombre, grado y materia son obligatorios.';
            break;
        }
    }

    if ($formData['id_grado'] !== '' && !ctype_digit($formData['id_grado'])) {
        $errors[] = 'Selecciona un grado valido.';
    }

    if ($formData['id_materia'] !== '' && !ctype_digit($formData['id_materia'])) {
        $errors[] = 'Selecciona una materia valida.';
    }

    if ($formData['id_maestro'] !== '' && !ctype_digit($formData['id_maestro'])) {
        $errors[] = 'Selecciona un maestro valido.';
    }

    if ($errors === []) {
        $stmt = $pdo->prepare("
            INSERT INTO grupos (nombre, id_grado, id_materia, id_maestro, horario)
            VALUES (:nombre, :id_grado, :id_materia, :id_maestro, :horario)
        ");
        $stmt->execute([
            'nombre' => $formData['nombre'],
            'id_grado' => (int) $formData['id_grado'],
            'id_materia' => (int) $formData['id_materia'],
            'id_maestro' => $formData['id_maestro'] === '' ? null : (int) $formData['id_maestro'],
            'horario' => '',
        ]);

        header('Location: /Sistema_Escolar/admin/grupos/index.php?created=1');
        exit;
    }
}

$pageTitle = 'Nuevo Grupo';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="card" style="margin-top: 2rem;">
    <h1 class="page-title">Registrar grupo</h1>
    <p class="muted">Crea un grupo y asignale grado, materia y maestro.</p>

    <?php foreach ($errors as $error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>

    <?php if ($grades === [] || $subjects === []): ?>
        <div class="alert">
            Para crear grupos necesitas al menos un grado y una materia registrados.
        </div>
    <?php endif; ?>

    <form method="post" action="/Sistema_Escolar/admin/grupos/create.php">
        <div class="form-group">
            <label for="nombre">Nombre del grupo</label>
            <input id="nombre" name="nombre" type="text" value="<?= htmlspecialchars($formData['nombre']) ?>" placeholder="1A" required>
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

        <div class="form-group">
            <label for="id_materia">Materia</label>
            <select id="id_materia" name="id_materia" required>
                <option value="">Selecciona una materia</option>
                <?php foreach ($subjects as $subject): ?>
                    <option value="<?= $subject['id_materia'] ?>" <?= $formData['id_materia'] === (string) $subject['id_materia'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($subject['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="id_maestro">Maestro</label>
            <select id="id_maestro" name="id_maestro">
                <option value="">Sin asignar por ahora</option>
                <?php foreach ($teachers as $teacher): ?>
                    <option value="<?= $teacher['id_maestro'] ?>" <?= $formData['id_maestro'] === (string) $teacher['id_maestro'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($teacher['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button class="btn" type="submit">Guardar grupo</button>
    </form>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
