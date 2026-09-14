<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1>Configuración contable</h1><p><?= esc($empresa['razon_social']) ?></p></div>
</div>

<?php if (empty($opcionesCuenta)): ?>
  <div class="card">
    <div class="empty-note">
      <b>Esta empresa todavía no tiene cuentas asignables</b>
      Cargá primero su <a href="<?= site_url('empresas/' . $empresa['id'] . '/cuentas') ?>" style="color:var(--ink-700)">plan de cuentas</a> para poder configurar esto.
    </div>
  </div>
<?php else: ?>

  <div class="card" style="max-width:680px;margin-bottom:20px">
    <div class="card-head"><h3>Cuentas por defecto</h3></div>
    <form action="<?= site_url('empresas/' . $empresa['id'] . '/configuracion-contable') ?>" method="post">
      <?= csrf_field() ?>
      <div class="form-panel">
        <p class="hint" style="margin:-6px 0 14px">La mitad fija de cada asiento — a qué cuenta va la caja/banco, los proveedores, el IVA...</p>
        <div class="field-grid">
          <?= scaffold_campos($campos, $valores) ?>
        </div>
      </div>
      <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar</button></div>
    </form>
  </div>

  <div class="card" style="max-width:680px">
    <div class="card-head"><h3>Imputación por categoría</h3></div>
    <div style="padding:18px 22px 0">
      <p class="hint" style="margin:0 0 14px">Ej.: Compras → Servicios va a "Gastos de Administración", Compras → Mercaderías va a "Costo de Mercaderías". Dejá la categoría en blanco para fijar el default de ese libro.</p>
    </div>

    <?php if (! empty($imputaciones)): ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Libro</th><th>Categoría</th><th>Cuenta</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($imputaciones as $imp): ?>
              <tr>
                <td><span class="tag"><?= esc($tiposRegistro[$imp['tipo_registro']] ?? $imp['tipo_registro']) ?></span></td>
                <td><?= esc($imp['categoria_nombre']) ?></td>
                <td class="strong"><?= esc($imp['cuenta_nombre']) ?></td>
                <td>
                  <form action="<?= site_url('empresas/' . $empresa['id'] . '/configuracion-contable/imputaciones/' . $imp['id'] . '/eliminar') ?>" method="post" onsubmit="return confirm('¿Eliminar esta imputación?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm" style="color:var(--danger-600)">Eliminar</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <form action="<?= site_url('empresas/' . $empresa['id'] . '/configuracion-contable/imputaciones') ?>" method="post">
      <?= csrf_field() ?>
      <div class="form-panel">
        <div class="field-grid">
          <div class="field">
            <label for="campo_tipo_registro">Libro</label>
            <select id="campo_tipo_registro" name="tipo_registro" required>
              <?php foreach ($tiposRegistro as $valor => $label): ?>
                <option value="<?= esc($valor, 'attr') ?>"><?= esc($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="campo_categoria_id">Categoría (opcional)</label>
            <select id="campo_categoria_id" name="categoria_id">
              <option value="">— Default del libro —</option>
              <?php foreach ($opcionesCategoria as $valor => $label): ?>
                <option value="<?= esc((string) $valor, 'attr') ?>"><?= esc($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field span-2">
            <label for="campo_cuenta_id">Cuenta</label>
            <select id="campo_cuenta_id" name="cuenta_id" required>
              <option value="">Seleccioná...</option>
              <?php foreach ($opcionesCuenta as $valor => $label): ?>
                <option value="<?= esc((string) $valor, 'attr') ?>"><?= esc($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>
      <div class="form-actions"><button type="submit" class="btn btn-primary">Agregar imputación</button></div>
    </form>
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
