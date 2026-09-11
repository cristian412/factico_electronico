<?= $this->include('layout/app_header') ?>

<p class="auth-eyebrow">Plan de cuentas · <?= esc($cliente['razon_social']) ?></p>
<h1><?= esc($titulo) ?></h1>
<p style="margin-top:-8px;"><a href="<?= site_url('clientes/' . $cliente['id'] . '/cuentas') ?>">← Volver al plan de cuentas</a></p>

<div class="card" style="max-width:520px;">
    <?= scaffold_form($campos, $valores, $accion) ?>
</div>

<?= $this->include('layout/app_footer') ?>
