<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1>Libro Mayor</h1><p><?= esc($empresa['razon_social']) ?></p></div>
</div>

<?php if (empty($porCuenta)): ?>
  <div class="card"><div class="empty-note"><b>Todavía no hay movimientos</b>Van a aparecer acá a medida que se generen asientos.</div></div>
<?php else: ?>
  <div class="stack-col">
    <?php foreach ($porCuenta as $cuenta): ?>
      <div class="card">
        <div class="card-head">
          <h3><span class="num" style="color:var(--ink-400)"><?= esc($cuenta['codigo']) ?></span> <?= esc($cuenta['nombre']) ?></h3>
          <span class="badge badge-neutral">Saldo <span class="num strong"><?= number_format((float) $cuenta['saldo'], 0, ',', '.') ?> Gs.</span></span>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Fecha</th><th>Nº</th><th>Concepto</th><th class="num">Debe</th><th class="num">Haber</th><th class="num">Saldo</th></tr></thead>
            <tbody>
              <?php foreach ($cuenta['movimientos'] as $m): ?>
                <tr>
                  <td class="num"><?= esc(date('d/m/Y', strtotime($m['fecha']))) ?></td>
                  <td class="num"><?= esc($m['numero']) ?></td>
                  <td><?= esc($m['asiento_concepto']) ?></td>
                  <td class="num"><?= $m['debe'] > 0 ? number_format((float) $m['debe'], 0, ',', '.') : '—' ?></td>
                  <td class="num"><?= $m['haber'] > 0 ? number_format((float) $m['haber'], 0, ',', '.') : '—' ?></td>
                  <td class="num strong"><?= number_format((float) $m['saldo_acumulado'], 0, ',', '.') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
