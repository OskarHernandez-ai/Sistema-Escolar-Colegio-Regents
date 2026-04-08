<?php

require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);

$pageTitle = 'Materias';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="hero">
    <h1>Modulo de Materias</h1>
    <p class="muted">Base lista para registrar y administrar materias.</p>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
