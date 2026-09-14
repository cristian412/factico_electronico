<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1><?= esc($titulo) ?></h1></div>
</div>

<?php if ($ruta === 'empresas' && ! empty($valores['id'])): ?>
  <p style="margin:-10px 0 16px"><a href="<?= site_url('empresas/' . $valores['id'] . '/cuentas') ?>" style="font-size:13px;font-weight:600;color:var(--ink-500);text-decoration:none">Ver plan de cuentas de esta empresa →</a></p>
<?php endif; ?>

<div class="form-card">
<?php if (! empty($archivo)): ?>
    <form action="<?= esc($accion) ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-panel">
          <div class="field-grid">
            <?= scaffold_campos($campos, $valores) ?>
            <div class="field span-2">
              <label for="campo_archivo">Archivo (PDF)</label>
              <input type="file" id="campo_archivo" name="archivo" accept="application/pdf">
              <?php if (! empty($valores['archivo'])): ?>
                <span class="hint"><a href="<?= site_url($ruta . '/' . $valores['id'] . '/archivo') ?>" target="_blank" style="color:var(--ink-500)">Ver el PDF actual</a> — subí uno nuevo para reemplazarlo.</span>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="form-actions">
          <a href="<?= site_url($ruta) ?>" class="btn btn-ghost">Cancelar</a>
          <button type="submit" class="btn btn-primary">Guardar</button>
        </div>
    </form>
<?php else: ?>
    <?= scaffold_form($campos, $valores, $accion) ?>
<?php endif; ?>
</div>

<?= $this->endSection() ?>
