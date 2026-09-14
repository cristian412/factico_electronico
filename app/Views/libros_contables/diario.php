<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1>Libro Diario</h1><p><?= esc($empresa['razon_social']) ?></p></div>
</div>

<?php if (empty($asientos)): ?>
  <div class="card"><div class="empty-note"><b>Todavía no hay asientos</b>Se generan automáticamente al cargar comprobantes contabilizados.</div></div>
<?php else: ?>
  <div class="stack-col">
    <?php foreach ($asientos as $asiento): ?>
      <div class="card">
        <div class="card-head">
          <h3>Asiento Nº <?= esc($asiento['numero']) ?> <span class="tag" style="margin-left:6px"><?= esc(date('d/m/Y', strtotime($asiento['fecha']))) ?></span></h3>
        </div>
        <p style="padding:14px 18px 0;margin:0;font-size:13.5px;color:var(--ink-700)"><?= esc($asiento['concepto']) ?></p>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Cuenta</th><th class="num">Debe</th><th class="num">Haber</th></tr></thead>
            <tbody>
              <?php foreach ($asiento['detalles'] as $linea): $cuenta = $cuentas[$linea['cuenta_id']] ?? null; ?>
                <tr>
                  <td class="strong"><span class="num" style="color:var(--ink-400)"><?= esc($cuenta['codigo'] ?? '?') ?></span> <?= esc($cuenta['nombre'] ?? '?') ?></td>
                  <td class="num"><?= $linea['debe'] > 0 ? number_format((float) $linea['debe'], 0, ',', '.') : '—' ?></td>
                  <td class="num"><?= $linea['haber'] > 0 ? number_format((float) $linea['haber'], 0, ',', '.') : '—' ?></td>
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
