<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div>
    <h1>Panel del estudio</h1>
    <p><?= esc(ucfirst(fecha_larga_es(new DateTime()))) ?> · <?= count($empresas) ?> empresa<?= count($empresas) === 1 ? '' : 's' ?> bajo gestión</p>
  </div>
  <a href="<?= site_url('empresas/nuevo') ?>" class="btn btn-primary">
    <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 4v12M4 10h12"/></svg>
    Nueva empresa
  </a>
</div>

<div class="kpi-row">
  <div class="kpi">
    <div class="eyebrow">Empresas activas</div>
    <div class="value"><?= $empresasActivas ?></div>
    <div class="delta">de <?= count($empresas) ?> en total</div>
    <div class="spark" data-spark='{"data":[<?= max(1, $empresasActivas - 3) ?>,<?= max(1, $empresasActivas - 2) ?>,<?= max(1, $empresasActivas - 2) ?>,<?= max(1, $empresasActivas - 1) ?>,<?= $empresasActivas ?>,<?= $empresasActivas ?>],"grad":"gradAccent"}'></div>
  </div>
  <div class="kpi">
    <div class="eyebrow">Vencimientos · 7 días</div>
    <div class="value"><?= $vencimientos7d ?></div>
    <div class="delta <?= $vencimientos7d > 0 ? 'warn' : 'ok' ?>"><?= $vencimientos7d > 0 ? 'requieren acción esta semana' : 'nada urgente' ?></div>
    <div class="spark" data-spark='{"data":[1,2,1,3,2,<?= max(1, $vencimientos7d) ?>],"grad":"gradWarn"}'></div>
  </div>
  <div class="kpi">
    <div class="eyebrow">Comprobantes · este mes</div>
    <div class="value"><?= $comprobantesMes ?></div>
    <div class="delta">cargados por bot y manual</div>
    <div class="spark" data-spark='{"data":[<?= max(1,(int)($comprobantesMes*0.4)) ?>,<?= max(1,(int)($comprobantesMes*0.55)) ?>,<?= max(1,(int)($comprobantesMes*0.7)) ?>,<?= max(1,(int)($comprobantesMes*0.85)) ?>,<?= max(1,$comprobantesMes) ?>],"grad":"gradAccent"}'></div>
  </div>
  <div class="kpi">
    <div class="eyebrow">Cobros · este mes</div>
    <div class="value num">Gs. <?= number_format($cobrosMes, 0, ',', '.') ?></div>
    <div class="delta">recibidos del total de empresas</div>
    <div class="spark" data-spark='{"data":[1,2,2,3,3,4],"grad":"gradAccent"}'></div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h3>Próximos vencimientos</h3><span class="tag">IVA · 14 días</span></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Empresa</th><th>Vence</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php if (empty($vencimientos)): ?>
          <tr><td colspan="4" class="empty-note">Ninguna empresa tiene un vencimiento de IVA en los próximos 14 días.</td></tr>
        <?php endif; ?>
        <?php foreach ($vencimientos as $v): ?>
          <tr>
            <td class="strong"><?= esc($v['empresa']['razon_social']) ?></td>
            <td class="num"><?= esc($v['fecha']->format('d/m/Y')) ?></td>
            <td>
              <?php if ($v['dias'] < 0): ?>
                <span class="badge badge-danger">vencido hace <?= abs($v['dias']) ?> día<?= abs($v['dias']) === 1 ? '' : 's' ?></span>
              <?php elseif ($v['dias'] <= 3): ?>
                <span class="badge badge-danger"><?= $v['dias'] === 0 ? 'vence hoy' : 'en ' . $v['dias'] . ' día' . ($v['dias'] === 1 ? '' : 's') ?></span>
              <?php else: ?>
                <span class="badge badge-warn">en <?= $v['dias'] ?> días</span>
              <?php endif; ?>
            </td>
            <td><a href="<?= site_url('empresas/' . $v['empresa']['id']) ?>" style="font-size:12px;font-weight:600;color:var(--ink-500);text-decoration:none">Ver →</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h3>Empresas</h3><a href="<?= site_url('empresas') ?>">Ver todas</a></div>
    <div>
      <?php if (empty($empresas)): ?>
        <div class="empty-note"><b>Todavía no cargaste ninguna empresa</b>Creá la primera para empezar a trabajar.</div>
      <?php endif; ?>
      <?php foreach (array_slice($empresas, 0, 6) as $e): $logoUrl = empresa_logo_url($e); $color = empresa_badge_css($e); ?>
        <a class="empresa-list-row" href="<?= site_url('empresas/' . $e['id']) ?>">
          <div class="mono-badge" style="width:34px;height:34px;font-size:13px;<?= $logoUrl ? 'background-image:url(' . esc($logoUrl, 'attr') . ')' : 'background:' . esc($color, 'attr') ?>">
            <?= $logoUrl ? '' : esc(empresa_iniciales($e['razon_social'])) ?>
          </div>
          <div class="meta"><b><?= esc($e['razon_social']) ?></b><small><?= esc($e['ruc'] ?: 'sin RUC') ?></small></div>
          <?php if ($e['estado'] === 'activo'): ?>
            <span class="badge badge-ok">Activa</span>
          <?php else: ?>
            <span class="badge badge-neutral">Inactiva</span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php if ($timbradosPorVencer): ?>
<div class="card" style="margin-top:20px">
  <div class="card-head"><h3>Timbrados por vencer</h3><span class="tag">Marangatú · 60 días</span></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Empresa</th><th>Timbrado</th><th>Vence</th><th>Estado</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($timbradosPorVencer as $tv): ?>
        <tr>
          <td class="strong"><?= esc($tv['empresa']['razon_social']) ?></td>
          <td class="num"><?= esc($tv['timbrado']['timbrado']) ?></td>
          <td class="num"><?= esc($tv['fecha']->format('d/m/Y')) ?></td>
          <td>
            <?php if ($tv['dias'] < 0): ?>
              <span class="badge badge-danger">vencido hace <?= abs($tv['dias']) ?> día<?= abs($tv['dias']) === 1 ? '' : 's' ?></span>
            <?php elseif ($tv['dias'] <= 15): ?>
              <span class="badge badge-danger"><?= $tv['dias'] === 0 ? 'vence hoy' : 'en ' . $tv['dias'] . ' día' . ($tv['dias'] === 1 ? '' : 's') ?></span>
            <?php else: ?>
              <span class="badge badge-warn">en <?= $tv['dias'] ?> días</span>
            <?php endif; ?>
          </td>
          <td><a href="<?= site_url('empresas/' . $tv['empresa']['id']) ?>" style="font-size:12px;font-weight:600;color:var(--ink-500);text-decoration:none">Ver →</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
