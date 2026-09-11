<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · FACTICO</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body>
    <div class="auth-page">
        <div class="auth-card">
            <p class="auth-eyebrow">Factico Contable</p>
            <h1>Ingresar</h1>
            <p class="auth-sub">Accedé con tu cuenta de estudio.</p>

            <?= $this->include('partials/flash') ?>

            <form action="<?= site_url('login') ?>" method="post">
                <?= csrf_field() ?>

                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>" required autofocus>

                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required>

                <div style="margin-top:22px;">
                    <button type="submit" class="btn-full">Ingresar</button>
                </div>
            </form>

            <p class="auth-foot">¿Todavía no tenés estudio? <a href="<?= site_url('registro') ?>">Creá uno</a>.</p>
        </div>
    </div>
</body>
</html>
