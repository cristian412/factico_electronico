<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1>Plan de cuentas</h1><p><?= esc($empresa['razon_social']) ?></p></div>
  <div style="display:flex;gap:8px">
    <a href="<?= site_url('empresas/' . $empresa['id'] . '/cuentas/importar') ?>" class="btn btn-ghost">Importar plan propio</a>
    <a href="<?= site_url('empresas/' . $empresa['id'] . '/cuentas/nuevo') ?>" class="btn btn-primary">
      <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 4v12M4 10h12"/></svg>
      Nueva cuenta
    </a>
    <?php if (! empty($cuentas)): ?>
      <form action="<?= site_url('empresas/' . $empresa['id'] . '/cuentas/vaciar') ?>" method="post" onsubmit="return confirm('¿Vaciar todo el plan de cuentas de <?= esc($empresa['razon_social'], 'js') ?>? Las cuentas actuales se dan de baja para poder cargar uno nuevo (plantilla o importación).');">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-ghost" style="color:var(--danger-600)">Vaciar plan de cuentas</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php if (empty($cuentas)): ?>
  <div class="card">
    <div class="empty-note">
      <b>Esta empresa todavía no tiene plan de cuentas</b>
      Cargá la plantilla base (Estados Financieros, formato DNIT) para no empezar de cero, o importá el plan de cuentas propio de la empresa si ya tiene uno.
    </div>
    <form action="<?= site_url('empresas/' . $empresa['id'] . '/cuentas/plantilla') ?>" method="post" style="padding:0 22px 14px;text-align:center">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-primary">Cargar plantilla inicial</button>
    </form>
    <p style="text-align:center;padding:0 22px 22px">
      <a href="<?= site_url('empresas/' . $empresa['id'] . '/cuentas/importar') ?>" style="font-size:13px;font-weight:600;color:var(--ink-500);text-decoration:none">o importá el plan de cuentas propio de la empresa →</a>
    </p>
  </div>
<?php else: ?>
  <div class="card">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Código</th><th>Nombre</th><th>Naturaleza</th><th>Asignable</th></tr></thead>
        <tbody>
          <?php foreach ($cuentas as $cuenta): ?>
            <tr onclick="location.href='<?= site_url('empresas/' . $empresa['id'] . '/cuentas/' . $cuenta['id'] . '/editar') ?>'">
              <td class="num"><?= esc($cuenta['codigo']) ?></td>
              <td style="padding-left:<?= 18 + (max(1, (int) $cuenta['nivel']) - 1) * 18 ?>px" class="<?= $cuenta['asignable'] ? '' : 'strong' ?>">
                <?= $cuenta['asignable'] ? esc($cuenta['nombre']) : '<span class="eyebrow">' . esc($cuenta['nombre']) . '</span>' ?>
              </td>
              <td><?= $cuenta['naturaleza'] === 'deudora' ? 'Deudora' : 'Acreedora' ?></td>
              <td><?= $cuenta['asignable'] ? '<span class="badge badge-ok">Sí</span>' : '—' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
