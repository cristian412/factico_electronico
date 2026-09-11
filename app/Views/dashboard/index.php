<?= $this->include('layout/app_header', ['titulo' => 'Inicio']) ?>

<div class="card">
    <p class="auth-eyebrow">Estudio</p>
    <h2><?= esc($contador['razon_social']) ?></h2>
    <p style="color:var(--ink-soft);">
        Estado: <?= esc($contador['estado']) ?> ·
        Contador #<?= esc($contador['id']) ?>
    </p>
</div>

<p style="margin-top:24px;">
    <a href="<?= site_url('clientes') ?>" class="btn">Ver clientes</a>
</p>

<?= $this->include('layout/app_footer') ?>
