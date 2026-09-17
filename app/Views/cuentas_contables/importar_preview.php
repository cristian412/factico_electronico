<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1>Vista previa de la importación</h1><p><?= esc($empresa['razon_social']) ?> — <?= esc($archivoNombre) ?></p></div>
</div>
<p style="margin:-10px 0 16px"><a href="<?= site_url('empresas/' . $empresa['id'] . '/cuentas/importar') ?>" style="font-size:13px;font-weight:600;color:var(--ink-500);text-decoration:none">← Elegir otro archivo</a></p>

<div class="kpi-row">
  <div class="kpi"><div class="eyebrow">Filas leídas</div><div class="value"><?= (int) $analisis['total'] ?></div></div>
  <div class="kpi"><div class="eyebrow">Listas para importar</div><div class="value" style="color:var(--ok-600)"><?= (int) $analisis['ok'] ?></div></div>
  <div class="kpi"><div class="eyebrow">Con advertencia</div><div class="value" style="color:var(--warn-600)"><?= (int) $analisis['advertencias'] ?></div></div>
  <div class="kpi"><div class="eyebrow">Con error</div><div class="value" style="color:var(--danger-600)"><?= (int) $analisis['errores'] ?></div></div>
</div>

<?php if ($analisis['errores'] > 0): ?>
  <div class="alert alert-error">Hay <?= (int) $analisis['errores'] ?> fila(s) con error — corregilas en el archivo original y volvé a subirlo. No se puede importar hasta que no queden errores.</div>
<?php endif; ?>

<?php if ($analisis['empresa_tiene_cuentas']): ?>
  <div class="alert" style="background:var(--warn-soft);color:var(--warn-600)">Esta empresa ya tiene un plan de cuentas cargado. Para continuar tenés que elegir "Reemplazar" abajo — las cuentas actuales se van a dar de baja y se cargan las de este archivo.</div>
<?php endif; ?>

<div class="card" style="margin-bottom:18px">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Línea</th><th>Código</th><th>Nombre</th><th>Naturaleza</th><th>Asignable</th><th>Estado</th></tr></thead>
      <tbody>
        <?php foreach ($analisis['filas'] as $fila): ?>
          <tr>
            <td class="num"><?= (int) $fila['linea'] ?></td>
            <td class="num"><?= esc($fila['codigo']) ?></td>
            <td style="padding-left:<?= 18 + max(0, (int) $fila['nivel'] - 1) * 16 ?>px" class="<?= $fila['asignable'] ? '' : 'strong' ?>">
              <?= esc($fila['nombre']) ?>
              <?php foreach ($fila['mensajes'] as $mensaje): ?>
                <div style="font-size:11.5px;color:<?= $fila['estado'] === 'error' ? 'var(--danger-600)' : 'var(--warn-600)' ?>;margin-top:3px"><?= esc($mensaje) ?></div>
              <?php endforeach; ?>
            </td>
            <td><?= $fila['naturaleza'] ? ($fila['naturaleza'] === 'deudora' ? 'Deudora' : 'Acreedora') : '—' ?></td>
            <td><?= $fila['asignable'] ? '<span class="badge badge-ok">Sí</span>' : '—' ?></td>
            <td>
              <?php if ($fila['estado'] === 'error'): ?>
                <span class="badge badge-danger">Error</span>
              <?php elseif ($fila['estado'] === 'advertencia'): ?>
                <span class="badge badge-warn">Advertencia</span>
              <?php else: ?>
                <span class="badge badge-ok">OK</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <form action="<?= site_url('empresas/' . $empresa['id'] . '/cuentas/importar/confirmar') ?>" method="post" style="padding:18px 22px">
    <?= csrf_field() ?>
    <?php if ($analisis['empresa_tiene_cuentas']): ?>
      <div class="field-checkbox" style="margin-bottom:14px">
        <input type="checkbox" id="reemplazar" name="reemplazar" value="1">
        <label for="reemplazar">Reemplazar el plan de cuentas actual de la empresa por este</label>
      </div>
    <?php endif; ?>
    <button type="submit" class="btn btn-primary" <?= $analisis['errores'] > 0 ? 'disabled' : '' ?>>
      Confirmar importación (<?= (int) ($analisis['ok'] + $analisis['advertencias']) ?> cuentas)
    </button>
  </form>
</div>

<?= $this->endSection() ?>
