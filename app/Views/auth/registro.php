<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Crear estudio · FACTICO</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body>
    <div class="auth-page">
        <div class="auth-card" style="max-width:440px;">
            <p class="auth-eyebrow">Factico Contable</p>
            <h1>Creá tu estudio</h1>
            <p class="auth-sub">Vos quedás como dueño; después sumás a tu equipo.</p>

            <?= $this->include('partials/flash') ?>

            <form action="<?= site_url('registro') ?>" method="post">
                <?= csrf_field() ?>

                <label for="razon_social">Nombre del estudio</label>
                <input type="text" id="razon_social" name="razon_social" value="<?= esc(old('razon_social')) ?>" required>

                <label for="email_contacto">Email de contacto del estudio</label>
                <input type="email" id="email_contacto" name="email_contacto" value="<?= esc(old('email_contacto')) ?>" required>

                <label for="plan_id">Plan</label>
                <select id="plan_id" name="plan_id" required>
                    <?php foreach ($planes as $plan) : ?>
                        <option value="<?= esc($plan['id']) ?>" <?= old('plan_id') == $plan['id'] ? 'selected' : '' ?>>
                            <?= esc($plan['nombre']) ?> — hasta <?= esc($plan['limite_clientes']) ?> clientes
                        </option>
                    <?php endforeach; ?>
                </select>

                <hr style="border:none;border-top:1px solid var(--line);margin:20px 0;">

                <label for="nombre">Tu nombre</label>
                <input type="text" id="nombre" name="nombre" value="<?= esc(old('nombre')) ?>" required>

                <label for="email">Tu email (será tu usuario)</label>
                <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>" required>

                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" minlength="8" required>

                <div style="margin-top:22px;">
                    <button type="submit" class="btn-full">Crear estudio</button>
                </div>
            </form>

            <p class="auth-foot">¿Ya tenés cuenta? <a href="<?= site_url('login') ?>">Ingresá</a>.</p>
        </div>
    </div>
</body>
</html>
