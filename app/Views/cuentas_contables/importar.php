<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1>Importar plan de cuentas</h1><p><?= esc($empresa['razon_social']) ?></p></div>
</div>
<p style="margin:-10px 0 16px"><a href="<?= site_url('empresas/' . $empresa['id'] . '/cuentas') ?>" style="font-size:13px;font-weight:600;color:var(--ink-500);text-decoration:none">← Volver al plan de cuentas</a></p>

<div class="grid-2">
  <div class="stack-col">
    <div class="card">
      <div class="card-head"><h3>Formato del archivo</h3></div>
      <div style="padding:18px 22px;font-size:13.5px;color:var(--ink-700);line-height:1.6">
        <p style="margin:0 0 12px">Subí un archivo <b>.csv</b> o <b>.xlsx</b> con estas columnas (en cualquier orden). La primera fila tiene que ser el encabezado.</p>
        <div class="table-wrap" style="margin-bottom:14px">
          <table>
            <thead><tr><th>Columna</th><th>Obligatoria</th><th>Qué va</th></tr></thead>
            <tbody>
              <tr><td class="strong">código</td><td><span class="badge badge-ok">Sí</span></td><td>Solo dígitos y puntos, ej. <code>01.01.01</code> o <code>11101</code>. Define el nivel/jerarquía: cuantos más segmentos, más profunda la cuenta.</td></tr>
              <tr><td class="strong">nombre</td><td><span class="badge badge-ok">Sí</span></td><td>Nombre de la cuenta, hasta 150 caracteres.</td></tr>
              <tr><td class="strong">naturaleza</td><td><span class="badge badge-ok">Sí</span></td><td><code>deudora</code> o <code>acreedora</code> (Activo/Gastos = deudora; Pasivo/Patrimonio/Ingresos = acreedora, salvo cuentas regularizadoras).</td></tr>
              <tr><td class="strong">asignable</td><td><span class="badge badge-neutral">No</span></td><td><code>SI</code>/<code>NO</code> — si una cuenta recibe imputaciones directas o es solo un grupo. Si no incluís esta columna, se calcula solo: es asignable toda cuenta de la que no cuelgue otra en el mismo archivo.</td></tr>
            </tbody>
          </table>
        </div>
        <p style="margin:0 0 8px">Antes de importar nada te mostramos un <b>precálculo</b>: cómo quedaría cada cuenta y si hay algo que corregir — no se toca el plan de cuentas de la empresa hasta que confirmes.</p>
        <a class="btn btn-ghost btn-sm" href="<?= site_url('empresas/' . $empresa['id'] . '/cuentas/importar/plantilla-csv') ?>">Descargar .csv de ejemplo</a>
      </div>
    </div>
  </div>

  <div class="stack-col">
    <div class="card">
      <div class="card-head"><h3>Subir archivo</h3></div>
      <form action="<?= site_url('empresas/' . $empresa['id'] . '/cuentas/importar') ?>" method="post" enctype="multipart/form-data" style="padding:20px 22px">
        <?= csrf_field() ?>
        <div class="field span-2" style="margin-bottom:16px">
          <label for="archivo">Archivo (.csv o .xlsx)</label>
          <input type="file" id="archivo" name="archivo" accept=".csv,.txt,.xlsx,.xls" required>
        </div>
        <button type="submit" class="btn btn-primary btn-full">Analizar archivo</button>
      </form>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
