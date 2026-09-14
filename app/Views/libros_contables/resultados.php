<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1>Estado de resultados</h1><p><?= esc($empresa['razon_social']) ?></p></div>
</div>

<?php if (empty($ingresos) && empty($egresos)): ?>
  <div class="card"><div class="empty-note"><b>Todavía no hay movimientos</b>de ingresos o egresos para esta empresa.</div></div>
<?php else: ?>
  <div class="grid-2" style="grid-template-columns:1fr 1fr">
    <div class="card">
      <div class="card-head"><h3>Ingresos</h3></div>
      <div class="table-wrap">
        <table>
          <tbody>
            <?php foreach ($ingresos as $f): ?>
              <tr><td><span class="num" style="color:var(--ink-400)"><?= esc($f['codigo']) ?></span> <?= esc($f['nombre']) ?></td><td class="num strong"><?= number_format((float) $f['saldo'], 0, ',', '.') ?></td></tr>
            <?php endforeach; ?>
            <tr style="background:var(--paper-50)"><td class="strong">Total ingresos</td><td class="num strong"><?= number_format((float) $totalIngresos, 0, ',', '.') ?></td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3>Egresos</h3></div>
      <div class="table-wrap">
        <table>
          <tbody>
            <?php foreach ($egresos as $f): ?>
              <tr><td><span class="num" style="color:var(--ink-400)"><?= esc($f['codigo']) ?></span> <?= esc($f['nombre']) ?></td><td class="num strong"><?= number_format((float) $f['saldo'], 0, ',', '.') ?></td></tr>
            <?php endforeach; ?>
            <tr style="background:var(--paper-50)"><td class="strong">Total egresos</td><td class="num strong"><?= number_format((float) $totalEgresos, 0, ',', '.') ?></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="kpi" style="margin-top:16px;background:var(--accent-soft);border-color:var(--accent-soft-strong)">
    <div class="eyebrow"><?= $resultado >= 0 ? 'Utilidad del ejercicio' : 'Pérdida del ejercicio' ?></div>
    <div class="value num"><?= number_format((float) abs($resultado), 0, ',', '.') ?> Gs.</div>
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
