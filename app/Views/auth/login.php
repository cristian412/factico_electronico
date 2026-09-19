<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · FACTICO</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/app.css') ?>">
</head>
<body>
    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">
                <svg class="mark" viewBox="0 0 28 28" fill="none"><rect width="28" height="28" rx="7" fill="#1f4d5c"/><path d="M8 20V8h5.2c2.4 0 3.9 1.2 3.9 3.2 0 1.4-.8 2.4-2 2.8 1.5.35 2.4 1.5 2.4 3 0 2.2-1.6 3-4.1 3H8Zm2.7-7h2.1c1 0 1.6-.5 1.6-1.4 0-.85-.6-1.3-1.6-1.3h-2.1V13Zm0 4.6h2.3c1.1 0 1.8-.5 1.8-1.5s-.7-1.4-1.8-1.4h-2.3v2.9Z" fill="#fff"/></svg>
                <span class="word">FACTICO</span>
            </div>
            <h1>Ingresar</h1>
            <p class="auth-sub">Accedé con tu cuenta de estudio.</p>

            <?= $this->include('partials/flash') ?>

            <form action="<?= site_url('login') ?>" method="post">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Ingresar</button>
            </form>

            <p class="auth-foot"><a href="<?= site_url('login/recuperar') ?>">¿Olvidaste tu contraseña?</a></p>
            <p class="auth-foot">¿Todavía no tenés estudio? <a href="<?= site_url('registro') ?>">Creá uno</a>.</p>
        </div>
    </div>
</body>
</html>
