<?= $this->include('layout/app_header') ?>

<div class="card">
    <p class="auth-eyebrow">Estudio</p>
    <h2><?= esc($contador['razon_social']) ?></h2>
    <p style="color:var(--ink-soft);">
        Estado: <?= esc($contador['estado']) ?> ·
        Contador #<?= esc($contador['id']) ?>
    </p>
</div>

<p style="margin-top:24px;">
    <a href="<?= site_url('empresas') ?>" class="btn">Ver empresas</a>
</p>

<?= $this->include('layout/app_footer') ?>
