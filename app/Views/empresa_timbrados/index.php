<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1><?= esc($titulo) ?></h1><p><?= esc($empresa['razon_social']) ?></p></div>
  <a href="<?= site_url('empresas/' . $empresa['id'] . '/timbrados/nuevo') ?>" class="btn btn-primary">
    <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 4v12M4 10h12"/></svg>
    Nuevo timbrado
  </a>
</div>

<?php if (empty($timbrados)): ?>
  <div class="card">
    <div class="empty-note">
      <b>Esta empresa todavía no tiene timbrados de venta configurados</b>
      Sin esto, al cargar una venta el timbrado y el número de comprobante se siguen tipeando a mano.
    </div>
  </div>
<?php else: ?>
  <div class="card">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Tipo</th><th>Timbrado</th><th>Est. - Punto</th><th>Rango</th><th>Próximo</th><th>Disponibles</th><th>Vigencia</th></tr></thead>
        <tbody>
          <?php foreach ($timbrados as $t): ?>
            <tr onclick="location.href='<?= site_url('empresas/' . $empresa['id'] . '/timbrados/' . $t['id'] . '/editar') ?>'">
              <td><?= esc($t['tipo_comprobante']) ?></td>
              <td class="num"><?= esc($t['timbrado']) ?></td>
              <td class="num"><?= esc($t['establecimiento']) ?>-<?= esc($t['punto_expedicion']) ?></td>
              <td class="num"><?= number_format((float) $t['numero_desde'], 0, ',', '.') ?> – <?= number_format((float) $t['numero_hasta'], 0, ',', '.') ?></td>
              <td class="num"><?= number_format((float) $t['proximo_numero'], 0, ',', '.') ?></td>
              <td><?= $t['disponibles'] > 0 ? '<span class="badge badge-ok">' . number_format($t['disponibles'], 0, ',', '.') . '</span>' : '<span class="badge badge-danger">Agotado</span>' ?></td>
              <td>
                <?php if ($t['fecha_fin_vigencia'] && $t['fecha_fin_vigencia'] < date('Y-m-d')): ?>
                  <span class="badge badge-danger">Vencido</span>
                <?php else: ?>
                  <?= esc($t['fecha_inicio_vigencia'] ?? '—') ?> a <?= esc($t['fecha_fin_vigencia'] ?? '—') ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
