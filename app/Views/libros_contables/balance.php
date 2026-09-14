<?php $filasConMovimiento = array_values(array_filter($filas, static fn ($f) => $f['asignable'] && ($f['suma_debe'] > 0 || $f['suma_haber'] > 0))); ?>
<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1>Balance de sumas y saldos</h1><p><?= esc($empresa['razon_social']) ?></p></div>
  <?php if (! empty($filasConMovimiento)): $totalDebeChk = array_sum(array_column($filasConMovimiento, 'suma_debe')); $totalHaberChk = array_sum(array_column($filasConMovimiento, 'suma_haber')); ?>
    <span class="badge <?= $totalDebeChk === $totalHaberChk ? 'badge-ok' : 'badge-danger' ?>"><?= $totalDebeChk === $totalHaberChk ? '✓ cuadra' : '⚠ no cuadra' ?></span>
  <?php endif; ?>
</div>

<?php if (empty($filasConMovimiento)): ?>
  <div class="card"><div class="empty-note"><b>Todavía no hay movimientos</b>El balance se arma solo a medida que se generan asientos.</div></div>
<?php else: ?>
  <div class="card"><div class="table-wrap">
    <table>
      <thead><tr><th>Cuenta</th><th class="num">Debe</th><th class="num">Haber</th><th class="num">Saldo</th></tr></thead>
      <tbody>
        <?php $totalDebe = $totalHaber = 0; ?>
        <?php foreach ($filasConMovimiento as $f): $totalDebe += $f['suma_debe']; $totalHaber += $f['suma_haber']; ?>
          <tr>
            <td class="strong"><span class="num" style="color:var(--ink-400)"><?= esc($f['codigo']) ?></span> <?= esc($f['nombre']) ?></td>
            <td class="num"><?= number_format((float) $f['suma_debe'], 0, ',', '.') ?></td>
            <td class="num"><?= number_format((float) $f['suma_haber'], 0, ',', '.') ?></td>
            <td class="num strong"><?= number_format((float) $f['saldo'], 0, ',', '.') ?></td>
          </tr>
        <?php endforeach; ?>
        <tr style="background:var(--paper-50)">
          <td class="strong">Totales</td>
          <td class="num strong"><?= number_format((float) $totalDebe, 0, ',', '.') ?></td>
          <td class="num strong"><?= number_format((float) $totalHaber, 0, ',', '.') ?></td>
          <td><?= $totalDebe === $totalHaber ? '<span class="badge badge-ok">✓ cuadra</span>' : '<span class="badge badge-danger">⚠ no cuadra</span>' ?></td>
        </tr>
      </tbody>
    </table>
  </div></div>
<?php endif; ?>

<?= $this->endSection() ?>
