<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($titulo ?? 'FACTICO') ?> · FACTICO</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body>
    <nav class="app-nav">
        <a href="<?= site_url('/') ?>" class="brand" style="text-decoration:none;color:inherit;">FACTICO</a>
        <div class="who">
            <a href="<?= site_url('empresas') ?>">Empresas</a>
            <a href="<?= site_url('comprobantes') ?>">Comprobantes</a>
            <a href="<?= site_url('documentos') ?>">Documentos</a>
            <a href="<?= site_url('preinscripciones-ruc') ?>">Preinscripciones RUC</a>
            <a href="<?= site_url('cobros') ?>">Cobros</a>
            <a href="<?= site_url('integraciones/telegram') ?>">Bot</a>
            <span><?= esc(session()->get('nombre')) ?> · <?= esc(session()->get('rol')) ?></span>
            <a href="<?= site_url('logout') ?>" class="btn">Salir</a>
        </div>
    </nav>

    <main class="app-main">
        <?= $this->include('partials/flash') ?>
