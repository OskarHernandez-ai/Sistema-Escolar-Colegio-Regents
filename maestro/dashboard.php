<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

require_login(['maestro']);

$teacher = null;
$currentCycle = null;
$trimesters = [];
$groupTables = [];
$errors = [];
$successMessage = null;

if (!$pdo) {
    $errors[] = 'No se pudo conectar con la base de datos.';
} else {
    $teacherStmt = $pdo->prepare("
        SELECT id_maestro, nombre
        FROM maestros
        WHERE id_usuario = :id_usuario
        LIMIT 1
    ");
    $teacherStmt->execute([
        'id_usuario' => current_user()['id_usuario'],
    ]);
    $teacher = $teacherStmt->fetch();

    if (!$teacher) {
        $errors[] = 'Tu usuario no esta vinculado con un registro en la tabla maestros.';
    } else {
        $cycleStmt = $pdo->query("
            SELECT id_ciclo, nombre
            FROM ciclos
            ORDER BY id_ciclo DESC
            LIMIT 1
        ");
        $currentCycle = $cycleStmt->fetch();

        if (!$currentCycle) {
            $errors[] = 'No hay ciclos escolares registrados.';
        } else {
            $trimestersStmt = $pdo->prepare("
                SELECT id_trimestre, nombre
                FROM trimestres
                WHERE id_ciclo = :id_ciclo
                ORDER BY id_trimestre
            ");
            $trimestersStmt->execute([
                'id_ciclo' => $currentCycle['id_ciclo'],
            ]);
            $trimesters = $trimestersStmt->fetchAll();

            if ($trimesters === []) {
                $errors[] = 'No hay trimestres registrados para el ciclo actual.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && $teacher && $currentCycle && $trimesters !== []) {
    $postedGrades = $_POST['grades'] ?? [];
    $trimesterIds = array_map(static fn(array $trimester): int => (int) $trimester['id_trimestre'], $trimesters);

    try {
        $pdo->beginTransaction();

        foreach ($postedGrades as $inscriptionId => $trimesterGrades) {
            if (!ctype_digit((string) $inscriptionId) || !is_array($trimesterGrades)) {
                continue;
            }

            $inscriptionId = (int) $inscriptionId;

            foreach ($trimesterGrades as $trimesterId => $rawValue) {
                if (!ctype_digit((string) $trimesterId) || !in_array((int) $trimesterId, $trimesterIds, true)) {
                    continue;
                }

                $trimesterId = (int) $trimesterId;
                $value = trim((string) $rawValue);

                $existingStmt = $pdo->prepare("
                    SELECT id_calificacion
                    FROM calificaciones
                    WHERE id_inscripcion = :id_inscripcion
                      AND id_trimestre = :id_trimestre
                    ORDER BY id_calificacion
                    LIMIT 1
                ");
                $existingStmt->execute([
                    'id_inscripcion' => $inscriptionId,
                    'id_trimestre' => $trimesterId,
                ]);
                $existing = $existingStmt->fetch();

                if ($value === '') {
                    if ($existing) {
                        $deleteStmt = $pdo->prepare('DELETE FROM calificaciones WHERE id_calificacion = :id_calificacion');
                        $deleteStmt->execute([
                            'id_calificacion' => $existing['id_calificacion'],
                        ]);
                    }

                    continue;
                }

                if (!is_numeric($value)) {
                    continue;
                }

                $numericValue = round((float) $value, 2);

                if ($existing) {
                    $updateStmt = $pdo->prepare("
                        UPDATE calificaciones
                        SET calificacion = :calificacion
                        WHERE id_calificacion = :id_calificacion
                    ");
                    $updateStmt->execute([
                        'calificacion' => $numericValue,
                        'id_calificacion' => $existing['id_calificacion'],
                    ]);
                } else {
                    $insertStmt = $pdo->prepare("
                        INSERT INTO calificaciones (id_inscripcion, id_trimestre, calificacion)
                        VALUES (:id_inscripcion, :id_trimestre, :calificacion)
                    ");
                    $insertStmt->execute([
                        'id_inscripcion' => $inscriptionId,
                        'id_trimestre' => $trimesterId,
                        'calificacion' => $numericValue,
                    ]);
                }
            }
        }

        $pdo->commit();
        $successMessage = 'Calificaciones guardadas correctamente.';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $errors[] = 'No fue posible guardar las calificaciones. Intenta de nuevo.';
    }
}

if ($pdo && $teacher && $currentCycle && $trimesters !== []) {
    $groupsStmt = $pdo->prepare("
        SELECT
            g.id_grupo,
            g.nombre AS grupo_nombre,
            m.nombre AS materia_nombre
        FROM grupos g
        INNER JOIN materias m ON m.id_materia = g.id_materia
        WHERE g.id_maestro = :id_maestro
        ORDER BY g.nombre, m.nombre
    ");
    $groupsStmt->execute([
        'id_maestro' => $teacher['id_maestro'],
    ]);
    $groups = $groupsStmt->fetchAll();

    foreach ($groups as $group) {
        $studentsStmt = $pdo->prepare("
            SELECT
                i.id_inscripcion,
                a.id_alumno,
                a.nombre,
                a.apellido,
                t.id_trimestre,
                t.nombre AS trimestre_nombre,
                c.calificacion
            FROM inscripciones i
            INNER JOIN alumnos a ON a.id_alumno = i.id_alumno
            CROSS JOIN trimestres t
            LEFT JOIN calificaciones c
                ON c.id_inscripcion = i.id_inscripcion
               AND c.id_trimestre = t.id_trimestre
            WHERE i.id_grupo = :id_grupo
              AND i.id_ciclo = :id_ciclo
              AND t.id_ciclo = :id_ciclo
            ORDER BY a.apellido, a.nombre, t.id_trimestre
        ");
        $studentsStmt->execute([
            'id_grupo' => $group['id_grupo'],
            'id_ciclo' => $currentCycle['id_ciclo'],
        ]);
        $rows = $studentsStmt->fetchAll();

        $students = [];

        foreach ($rows as $row) {
            $inscriptionId = (int) $row['id_inscripcion'];

            if (!isset($students[$inscriptionId])) {
                $students[$inscriptionId] = [
                    'id_inscripcion' => $inscriptionId,
                    'full_name' => trim($row['nombre'] . ' ' . $row['apellido']),
                    'grades' => [],
                ];
            }

            $students[$inscriptionId]['grades'][(int) $row['id_trimestre']] = $row['calificacion'];
        }

        $groupTables[] = [
            'group_name' => $group['grupo_nombre'],
            'subject_name' => $group['materia_nombre'],
            'students' => array_values($students),
        ];
    }
}

$pageTitle = 'Panel del Maestro';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero">
    <h1>Panel del Maestro</h1>
    <p class="muted">
        Captura calificaciones por trimestre en una sola tabla.
        <?php if ($currentCycle): ?>
            Ciclo actual: <?= htmlspecialchars($currentCycle['nombre']) ?>.
        <?php endif; ?>
    </p>
</section>

<section class="grid">
    <article class="card">
        <h3>Mis grupos</h3>
        <p><?= $teacher ? 'Grupos asignados: ' . count($groupTables) : 'Vincula primero el maestro con su usuario.' ?></p>
    </article>
    <article class="card">
        <h3>Captura de calificaciones</h3>
        <p>Escribe las calificaciones por trimestre y guarda todos los cambios al final.</p>
    </article>
</section>

<?php foreach ($errors as $error): ?>
    <div class="alert" style="margin-top: 1.5rem;"><?= htmlspecialchars($error) ?></div>
<?php endforeach; ?>

<?php if ($successMessage): ?>
    <div class="alert" style="margin-top: 1.5rem; background: #ecfdf3; color: #027a48; border-color: #abefc6;">
        <?= htmlspecialchars($successMessage) ?>
    </div>
<?php endif; ?>

<?php if ($groupTables !== []): ?>
    <form method="post" action="/Sistema_Escolar/maestro/dashboard.php">
        <div class="section-stack">
            <?php foreach ($groupTables as $groupTable): ?>
                <section class="card">
                    <div class="table-header">
                        <div>
                            <h2 class="page-title" style="margin-bottom: 0.35rem;"><?= htmlspecialchars($groupTable['subject_name']) ?></h2>
                            <p class="muted" style="margin: 0;">Grupo: <?= htmlspecialchars($groupTable['group_name']) ?></p>
                        </div>
                    </div>

                    <div class="table-wrapper" style="box-shadow: none; border: 0; margin-top: 1rem;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Alumno</th>
                                    <?php foreach ($trimesters as $trimester): ?>
                                        <th><?= htmlspecialchars($trimester['nombre']) ?></th>
                                    <?php endforeach; ?>
                                    <th>Promedio</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($groupTable['students'] === []): ?>
                                    <tr>
                                        <td colspan="<?= count($trimesters) + 2 ?>">Este grupo todavia no tiene alumnos inscritos en el ciclo actual.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($groupTable['students'] as $student): ?>
                                        <?php
                                        $averageValues = array_filter(
                                            $student['grades'],
                                            static fn($value): bool => $value !== null && $value !== ''
                                        );
                                        $average = $averageValues === []
                                            ? ''
                                            : number_format(array_sum($averageValues) / count($averageValues), 2);
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($student['full_name']) ?></td>
                                            <?php foreach ($trimesters as $trimester): ?>
                                                <?php $gradeValue = $student['grades'][(int) $trimester['id_trimestre']] ?? ''; ?>
                                                <td>
                                                    <input
                                                        class="grade-input"
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        name="grades[<?= $student['id_inscripcion'] ?>][<?= $trimester['id_trimestre'] ?>]"
                                                        value="<?= htmlspecialchars($gradeValue === null ? '' : (string) $gradeValue) ?>"
                                                    >
                                                </td>
                                            <?php endforeach; ?>
                                            <td class="average-cell"><?= $average === '' ? '-' : htmlspecialchars($average) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>

        <div class="actions">
            <button class="btn" type="submit">Guardar calificaciones</button>
        </div>
    </form>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
