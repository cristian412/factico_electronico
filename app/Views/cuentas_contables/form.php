<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1><?= esc($titulo) ?></h1><p><?= esc($empresa['razon_social']) ?></p></div>
</div>
<p style="margin:-10px 0 16px"><a href="<?= site_url('empresas/' . $empresa['id'] . '/cuentas') ?>" style="font-size:13px;font-weight:600;color:var(--ink-500);text-decoration:none">← Volver al plan de cuentas</a></p>

<div class="form-card" style="max-width:560px">
  <?= scaffold_form($campos, $valores, $accion) ?>
</div>

<?= $this->endSection() ?>
