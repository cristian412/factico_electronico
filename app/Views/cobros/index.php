<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1><?= esc($titulo) ?></h1></div>
  <a href="<?= site_url($ruta . '/nuevo') ?>" class="btn btn-primary">
    <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 4v12M4 10h12"/></svg>
    Nuevo
  </a>
</div>

<div class="card">
  <?php if (empty($filas)): ?>
    <div class="empty-note"><b>Todavía no hay nada acá</b>Los cobros que cargues van a aparecer en esta lista.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tabla-scaffold">
        <thead>
          <tr>
            <?php foreach ($columnas as $label): ?>
              <th><?= esc($label) ?></th>
            <?php endforeach; ?>
            <th>Factura electrónica</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($filas as $fila): ?>
            <tr>
              <?php foreach (array_keys($columnas) as $campo): ?>
                <td><?= esc((string) ($fila[$campo] ?? '')) ?></td>
              <?php endforeach; ?>
              <td>
                <?php if (! empty($fila['factura_emitida_en'])): ?>
                  <span class="badge badge-ok" title="CDC: <?= esc($fila['cdc'] ?? '') ?>">Emitida</span>
                <?php else: ?>
                  <?php if (! empty($fila['factura_error'])): ?>
                    <span class="badge badge-danger" title="<?= esc($fila['factura_error']) ?>">Error</span>
                  <?php endif; ?>
                  <form method="post" action="<?= site_url($ruta . '/' . $fila['id'] . '/emitir-factura') ?>" style="display:inline" onsubmit="return confirm('Esto emite una Factura Electrónica REAL ante la DNIT. ¿Confirmar?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="empresa_id" value="<?= esc($_GET['empresa_id'] ?? '') ?>">
                    <button type="submit" class="btn btn-ghost btn-sm"><?= ! empty($fila['factura_error']) ? 'Reintentar' : 'Emitir factura' ?></button>
                  </form>
                <?php endif; ?>
              </td>
              <td><a class="btn btn-ghost btn-sm" href="<?= site_url($ruta . '/' . $fila['id'] . '/editar') ?>">Editar</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
