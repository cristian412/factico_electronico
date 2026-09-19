<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Crear estudio · FACTICO</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/app.css') ?>">
</head>
<body>
    <div class="auth-page">
        <div class="auth-card" style="max-width:440px;">
            <div class="auth-brand">
                <svg class="mark" viewBox="0 0 28 28" fill="none"><rect width="28" height="28" rx="7" fill="#1f4d5c"/><path d="M8 20V8h5.2c2.4 0 3.9 1.2 3.9 3.2 0 1.4-.8 2.4-2 2.8 1.5.35 2.4 1.5 2.4 3 0 2.2-1.6 3-4.1 3H8Zm2.7-7h2.1c1 0 1.6-.5 1.6-1.4 0-.85-.6-1.3-1.6-1.3h-2.1V13Zm0 4.6h2.3c1.1 0 1.8-.5 1.8-1.5s-.7-1.4-1.8-1.4h-2.3v2.9Z" fill="#fff"/></svg>
                <span class="word">FACTICO</span>
            </div>
            <h1>Creá tu estudio</h1>
            <p class="auth-sub">Vos quedás como dueño; después sumás a tu equipo.</p>

            <?= $this->include('partials/flash') ?>

            <form action="<?= site_url('registro') ?>" method="post">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="razon_social">Nombre del estudio</label>
                    <input type="text" id="razon_social" name="razon_social" value="<?= esc(old('razon_social')) ?>" required>
                </div>
                <div class="field">
                    <label for="email_contacto">Email de contacto del estudio</label>
                    <input type="email" id="email_contacto" name="email_contacto" value="<?= esc(old('email_contacto')) ?>" required>
                </div>
                <div class="field">
                    <label for="email_contacto_confirmacion">Confirmá el email de contacto</label>
                    <input type="email" id="email_contacto_confirmacion" name="email_contacto_confirmacion" value="<?= esc(old('email_contacto_confirmacion')) ?>" required>
                </div>
                <div class="field">
                    <label for="plan_id">Plan</label>
                    <select id="plan_id" name="plan_id" required>
                        <?php foreach ($planes as $plan) : ?>
                            <option value="<?= esc($plan['id']) ?>" <?= old('plan_id') == $plan['id'] ? 'selected' : '' ?>>
                                <?= esc($plan['nombre']) ?> — hasta <?= esc($plan['limite_clientes']) ?> clientes
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <hr>

                <div class="field">
                    <label for="nombre">Tu nombre</label>
                    <input type="text" id="nombre" name="nombre" value="<?= esc(old('nombre')) ?>" required>
                </div>
                <div class="field">
                    <label for="email">Tu email (será tu usuario)</label>
                    <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>" required>
                </div>
                <div class="field">
                    <label for="email_confirmacion">Confirmá tu email</label>
                    <input type="email" id="email_confirmacion" name="email_confirmacion" value="<?= esc(old('email_confirmacion')) ?>" required>
                </div>
                <div class="field">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" minlength="8" required>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Crear estudio</button>
            </form>

            <p class="auth-foot">¿Ya tenés cuenta? <a href="<?= site_url('login') ?>">Ingresá</a>.</p>
        </div>
    </div>
</body>
</html>
