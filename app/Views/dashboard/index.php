<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FACTICO</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body>
    <nav class="app-nav">
        <span class="brand">FACTICO</span>
        <div class="who">
            <span><?= esc(session()->get('nombre')) ?> · <?= esc(session()->get('rol')) ?></span>
            <a href="<?= site_url('logout') ?>" class="btn">Salir</a>
        </div>
    </nav>

    <main class="app-main">
        <?= $this->include('partials/flash') ?>

        <div class="card">
            <p class="auth-eyebrow">Estudio</p>
            <h2><?= esc($contador['razon_social']) ?></h2>
            <p style="color:var(--ink-soft);">
                Estado: <?= esc($contador['estado']) ?> ·
                Contador #<?= esc($contador['id']) ?>
            </p>
        </div>

        <p style="margin-top:24px;color:var(--ink-faint);font-size:14px;">
            Fase 0 cerrada: alta de estudio, login/logout y aislamiento por tenant funcionando de punta a punta.
            La Fase 1 (Clientes fiscales) arma el contenido real de esta pantalla.
        </p>
    </main>
</body>
</html>
