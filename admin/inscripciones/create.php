<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_login(['admin']);

$errors = [];
$successMessage = null;
$currentCycle = null;
$groups = [];
$grades = [];
$students = [];

if (!$pdo) {
    $errors[] = 'No se pudo conectar con la base de datos.';
} else {
    $cycleStmt = $pdo->query("
        SELECT id_ciclo, nombre
        FROM ciclos
        ORDER BY id_ciclo DESC
        LIMIT 1
    ");
    $currentCycle = $cycleStmt->fetch();

    $groupsStmt = $pdo->query("
        SELECT
            g.id_grupo,
            g.id_grado,
            g.nombre AS grupo_nombre,
            m.nombre AS materia_nombre,
            gr.nombre AS grado_nombre,
            n.nombre AS nivel_nombre
        FROM grupos g
        LEFT JOIN materias m ON m.id_materia = g.id_materia
        LEFT JOIN grados gr ON gr.id_grado = g.id_grado
        LEFT JOIN niveles n ON n.id_nivel = gr.id_nivel
        ORDER BY g.nombre, m.nombre
    ");
    $groups = $groupsStmt->fetchAll();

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

    $studentsStmt = $pdo->query("
        SELECT
            a.id_alumno,
            a.id_grado,
            a.nombre,
            a.apellido,
            g.nombre AS grado_nombre,
            n.nombre AS nivel_nombre
        FROM alumnos a
        LEFT JOIN grados g ON g.id_grado = a.id_grado
        LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
        ORDER BY a.apellido, a.nombre
    ");
    $students = $studentsStmt->fetchAll();

    if (!$currentCycle) {
        $errors[] = 'No hay ciclos escolares registrados.';
    }
}

$formData = [
    'mode' => trim($_POST['mode'] ?? 'grade'),
    'id_grupo' => trim($_POST['id_grupo'] ?? ''),
    'id_grado' => trim($_POST['id_grado'] ?? ''),
    'id_alumno' => trim($_POST['id_alumno'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && $currentCycle) {
    if (!in_array($formData['mode'], ['grade', 'student'], true)) {
        $errors[] = 'Selecciona un modo de inscripcion valido.';
    }

    if ($formData['id_grupo'] === '' || !ctype_digit($formData['id_grupo'])) {
        $errors[] = 'Selecciona un grupo valido.';
    }

    $selectedGroup = null;
    foreach ($groups as $group) {
        if ((string) $group['id_grupo'] === $formData['id_grupo']) {
            $selectedGroup = $group;
            break;
        }
    }

    if (!$selectedGroup && $formData['id_grupo'] !== '') {
        $errors[] = 'El grupo seleccionado no existe.';
    }

    $targetStudents = [];

    if ($errors === []) {
        if ($formData['mode'] === 'grade') {
            if ($formData['id_grado'] === '' || !ctype_digit($formData['id_grado'])) {
                $errors[] = 'Selecciona un grado valido.';
            } elseif ((int) $selectedGroup['id_grado'] !== (int) $formData['id_grado']) {
                $errors[] = 'El grado seleccionado no coincide con el grado del grupo.';
            } else {
                foreach ($students as $student) {
                    if ((int) $student['id_grado'] === (int) $formData['id_grado']) {
                        $targetStudents[] = (int) $student['id_alumno'];
                    }
                }

                if ($targetStudents === []) {
                    $errors[] = 'No hay alumnos registrados en ese grado.';
                }
            }
        }

        if ($formData['mode'] === 'student') {
            if ($formData['id_alumno'] === '' || !ctype_digit($formData['id_alumno'])) {
                $errors[] = 'Selecciona un alumno valido.';
            } else {
                $selectedStudent = null;

                foreach ($students as $student) {
                    if ((string) $student['id_alumno'] === $formData['id_alumno']) {
                        $selectedStudent = $student;
                        break;
                    }
                }

                if (!$selectedStudent) {
                    $errors[] = 'El alumno seleccionado no existe.';
                } elseif ((int) $selectedStudent['id_grado'] !== (int) $selectedGroup['id_grado']) {
                    $errors[] = 'El alumno no pertenece al mismo grado que el grupo seleccionado.';
                } else {
                    $targetStudents[] = (int) $selectedStudent['id_alumno'];
                }
            }
        }
    }

    if ($errors === [] && $targetStudents !== []) {
        $inserted = 0;
        $skipped = 0;

        try {
            $pdo->beginTransaction();

            $existsStmt = $pdo->prepare("
                SELECT id_inscripcion
                FROM inscripciones
                WHERE id_alumno = :id_alumno
                  AND id_grupo = :id_grupo
                  AND id_ciclo = :id_ciclo
                LIMIT 1
            ");

            $insertStmt = $pdo->prepare("
                INSERT INTO inscripciones (id_alumno, id_grupo, id_ciclo, fecha_inscripcion)
                VALUES (:id_alumno, :id_grupo, :id_ciclo, :fecha_inscripcion)
            ");

            foreach ($targetStudents as $studentId) {
                $existsStmt->execute([
                    'id_alumno' => $studentId,
                    'id_grupo' => (int) $selectedGroup['id_grupo'],
                    'id_ciclo' => (int) $currentCycle['id_ciclo'],
                ]);

                if ($existsStmt->fetch()) {
                    $skipped++;
                    continue;
                }

                $insertStmt->execute([
                    'id_alumno' => $studentId,
                    'id_grupo' => (int) $selectedGroup['id_grupo'],
                    'id_ciclo' => (int) $currentCycle['id_ciclo'],
                    'fecha_inscripcion' => date('Y-m-d'),
                ]);
                $inserted++;
            }

            $pdo->commit();

            header('Location: /Sistema_Escolar/admin/inscripciones/index.php?created=' . $inserted . '&skipped=' . $skipped);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'No fue posible guardar las inscripciones. Intenta de nuevo.';
        }
    }
}

$pageTitle = 'Nueva Inscripcion';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="card" style="margin-top: 2rem;">
    <h1 class="page-title">Registrar inscripciones</h1>
    <p class="muted">
        Inscribe alumnos a la materia del grupo seleccionado.
        <?php if ($currentCycle): ?>
            Ciclo actual: <?= htmlspecialchars($currentCycle['nombre']) ?>.
        <?php endif; ?>
    </p>

    <?php foreach ($errors as $error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>

    <form method="post" action="/Sistema_Escolar/admin/inscripciones/create.php">
        <div class="form-group">
            <label for="mode">Modo de inscripcion</label>
            <select id="mode" name="mode" required>
                <option value="grade" <?= $formData['mode'] === 'grade' ? 'selected' : '' ?>>Por grado completo</option>
                <option value="student" <?= $formData['mode'] === 'student' ? 'selected' : '' ?>>Alumno individual</option>
            </select>
        </div>

        <div class="form-group">
            <label for="id_grupo">Grupo y materia</label>
            <select id="id_grupo" name="id_grupo" required>
                <option value="">Selecciona un grupo</option>
                <?php foreach ($groups as $group): ?>
                    <option value="<?= $group['id_grupo'] ?>" <?= $formData['id_grupo'] === (string) $group['id_grupo'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($group['grupo_nombre'] . ' | ' . ($group['materia_nombre'] ?? 'Sin materia') . ' | ' . trim(($group['nivel_nombre'] ?? '') . ' ' . ($group['grado_nombre'] ?? ''))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="id_grado">Grado para inscripcion masiva</label>
            <select id="id_grado" name="id_grado">
                <option value="">Selecciona un grado</option>
                <?php foreach ($grades as $grade): ?>
                    <option value="<?= $grade['id_grado'] ?>" <?= $formData['id_grado'] === (string) $grade['id_grado'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($grade['nivel_nombre'] . ' - ' . $grade['grado_nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="id_alumno">Alumno individual</label>
            <select id="id_alumno" name="id_alumno">
                <option value="">Selecciona un alumno</option>
                <?php foreach ($students as $student): ?>
                    <option value="<?= $student['id_alumno'] ?>" <?= $formData['id_alumno'] === (string) $student['id_alumno'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars(trim($student['nombre'] . ' ' . $student['apellido']) . ' | ' . trim(($student['nivel_nombre'] ?? '') . ' ' . ($student['grado_nombre'] ?? ''))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="card" style="margin-bottom: 1rem; background: #f8fafc; box-shadow: none;">
            <p style="margin: 0;" class="muted">
                Usa <strong>Por grado completo</strong> para inscribir a todos los alumnos de un grado al grupo seleccionado.
                Usa <strong>Alumno individual</strong> para inscribir solo a un alumno.
            </p>
        </div>

        <button class="btn" type="submit">Guardar inscripciones</button>
    </form>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
