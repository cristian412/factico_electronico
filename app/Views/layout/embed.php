<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($titulo ?? 'FACTICO') ?> · FACTICO</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/app.css') ?>">
</head>
<?php
// mismo color de resaltado que layout/shell.php (--accent/--accent-2,
// el propio de la empresa activa vía empresa_color()) — este layout no
// tenía el wrapper que lo define, así que el foco de los campos en el
// Super Formulario embebido (modal de Período Fiscal) caía al teal
// genérico de :root en vez del de la empresa (bug real reportado).
$accentColor  = isset($empresaActiva) ? empresa_color($empresaActiva) : '#1f4d5c';
$accentColor2 = isset($empresaActiva) ? empresa_color_secundario($empresaActiva) : $accentColor;
?>
<body class="embed" style="--accent: <?= esc($accentColor, 'attr') ?>; --accent-2: <?= esc($accentColor2, 'attr') ?>">
<?= $this->renderSection('content') ?>
<script src="<?= base_url('assets/js/app.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
