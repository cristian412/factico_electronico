<?php
$this->extend('layout/shell');

$fechaPeriodo = DateTime::createFromFormat('Y-m-d', $periodo . '-01');
$periodoAnterior = $fechaPeriodo ? (clone $fechaPeriodo)->modify('-1 month')->format('Y-m') : $periodo;
$periodoSiguiente = $fechaPeriodo ? (clone $fechaPeriodo)->modify('+1 month')->format('Y-m') : $periodo;
$urlPeriodo = static fn (string $p) => site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $p);
?>

<?= $this->section('content') ?>

<?php // .periodo-arriba (app.src.css): versión compacta para que el Resumen de IVA entre completo sin scroll. ?>
<div class="periodo-arriba">
<div class="page-head">
  <div>
    <h1><?= esc($titulo) ?></h1>
    <p>
      <?= esc($empresaActiva['razon_social']) ?>
      · RUC <?= esc($empresaActiva['ruc'] ?: 'sin cargar') ?><?= $empresaActiva['dv'] ? '-' . esc($empresaActiva['dv']) : '' ?>
      · <?= $empresaActiva['estado'] === 'activo' ? '<span class="badge badge-ok">Activa</span>' : '<span class="badge badge-neutral">Inactiva</span>' ?>
    </p>
  </div>
  <div style="display:flex;gap:8px;align-items:center">
    <a href="<?= esc($urlPeriodo($periodoAnterior)) ?>" class="btn btn-ghost" title="Mes anterior">←</a>
    <input type="month" value="<?= esc($periodo) ?>" onchange="location.href = this.value ? '<?= esc($urlPeriodo('__P__')) ?>'.replace('__P__', this.value) : location.href">
    <a href="<?= esc($urlPeriodo($periodoSiguiente)) ?>" class="btn btn-ghost" title="Mes siguiente">→</a>
    <button type="button" class="btn btn-ghost" id="btnAbrirPdf">Subir PDF</button>
    <button type="button" class="btn btn-ghost" id="btnAbrirImagenes">Subir imágenes</button>
    <button type="button" class="btn btn-primary" id="btnAbrirMarangatu">Importar Marangatú</button>
    <?php if ($periodoTerminado): ?>
      <button type="button" class="btn btn-ghost" id="btnAbrirComprobantesVirtuales" data-abrir-importacion title="Corre ahora, para esta empresa y este período, el bot mensual que baja de Marangatú los comprobantes virtuales de Compras y Ventas y los imputa"><?= ! $estadoImportacion ? 'Importación automática' : ($estadoImportacion['ok'] ? 'Importar de nuevo' : 'Reintentar importación') ?></button>
    <?php endif; ?>
    <?php if ($registroSetHabilitado): ?>
      <a href="<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/registro-set') ?>" class="btn btn-danger" title="Descarga el .zip con el Registro SET del período (solo comprobantes aprobados y no virtuales/electrónicos)">Descargar Registro SET</a>
    <?php else: ?>
      <button type="button" class="btn btn-danger" disabled title="Se habilita cuando no queda ningún comprobante pendiente de verificación en el período">Descargar Registro SET</button>
    <?php endif; ?>
  </div>
</div>

<?php if ($verificado): ?>
  <div class="alert alert-success">✅ No quedan más comprobantes pendientes de verificación en este período.</div>
<?php endif; ?>

<?php // ---------- Resultado de la última importación automática de Marangatú (cron o botón) ?>
<?php if ($jobComprobantesEnCurso): ?>
  <div class="alert" style="background:var(--warn-soft);color:var(--warn-600);display:flex;gap:12px;align-items:center;justify-content:space-between;margin-bottom:16px">
    <span>⏳ Hay una importación automática de Marangatú en curso para esta empresa.</span>
    <button type="button" class="btn btn-ghost btn-sm" data-abrir-importacion data-job="<?= esc($jobComprobantesEnCurso) ?>">Ver progreso</button>
  </div>
<?php elseif ($estadoImportacion): ?>
  <?php // Si salió bien se puede minimizar; con errores queda siempre abierto. ?>
  <?php $minimizable = $estadoImportacion['ok']; ?>
  <<?= $minimizable ? 'details open' : 'div' ?> id="avisoImportacion" class="alert <?= $minimizable ? 'alert-success' : 'alert-error' ?>" style="display:block;margin-bottom:16px" data-clave="<?= esc('aviso-importacion:' . $empresaActiva['id'] . ':' . $periodo) ?>" data-intento="<?= esc($estadoImportacion['fecha']) ?>">
    <<?= $minimizable ? 'summary style="cursor:pointer;display:flex;gap:12px;justify-content:space-between;list-style:none"' : 'div' ?>>
      <strong>
        <?= $minimizable ? '✅ La importación automática de Marangatú de este período fue satisfactoria' : '❌ La importación automática de Marangatú de este período tuvo errores' ?>
        <span style="font-weight:400">(último intento: <?= esc($estadoImportacion['fecha']) ?>)</span>
      </strong>
      <?php if ($minimizable): ?><span id="avisoImportacionAccion" style="white-space:nowrap;text-decoration:underline">Minimizar</span><?php endif; ?>
    </<?= $minimizable ? 'summary' : 'div' ?>>
    <ul style="margin:8px 0 0;padding-left:18px">
      <?php foreach ($estadoImportacion['pasos'] as $paso): ?>
        <li><?= $paso['ok'] ? '✅' : '❌' ?> <strong><?= esc($paso['etiqueta']) ?>:</strong> <?= esc($paso['detalle']) ?>
          <?php if ($paso['fecha'] !== $estadoImportacion['fecha']): ?><span style="opacity:.7">(<?= esc($paso['fecha']) ?>)</span><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
  </<?= $minimizable ? 'details' : 'div' ?>>
  <?php if ($minimizable): ?>
  <script>
    // Va acá y no al final de la página para que, si estaba minimizado, no
    // se vea abrirse y cerrarse. Se recuerda por intento: una importación
    // nueva vuelve a mostrarse abierta.
    (function () {
      const aviso  = document.getElementById('avisoImportacion');
      const accion = document.getElementById('avisoImportacionAccion');
      const { clave, intento } = aviso.dataset;
      const rotular = () => { accion.textContent = aviso.open ? 'Minimizar' : 'Ver detalle'; };
      try { aviso.open = localStorage.getItem(clave) !== intento; } catch (e) { /* sin almacenamiento: queda abierto */ }
      rotular();
      aviso.addEventListener('toggle', () => {
        rotular();
        try {
          if (aviso.open) localStorage.removeItem(clave); else localStorage.setItem(clave, intento);
        } catch (e) { /* no se recuerda, pero se minimiza igual */ }
      });
    })();
  </script>
  <?php endif; ?>
<?php elseif ($periodoTerminado): ?>
  <div class="alert" style="background:var(--paper-100);display:flex;gap:12px;align-items:center;justify-content:space-between;margin-bottom:16px">
    <span>ℹ️ Todavía no hay ninguna importación automática de Marangatú para este período.</span>
    <button type="button" class="btn btn-ghost btn-sm" data-abrir-importacion>Importar ahora</button>
  </div>
<?php endif; ?>

<div class="kpi-row">
  <div class="kpi">
    <div class="eyebrow">Total cargados</div>
    <div class="value"><?= $resumen['total'] ?></div>
  </div>
  <div class="kpi">
    <div class="eyebrow">Pendientes de verificación</div>
    <div class="value"><?= $resumen['pendientes'] ?></div>
    <div class="delta <?= $resumen['pendientes'] > 0 ? 'warn' : 'ok' ?>"><?= $resumen['pendientes'] > 0 ? 'requieren revisión' : 'al día' ?></div>
  </div>
  <div class="kpi">
    <div class="eyebrow">Aprobados</div>
    <div class="value"><?= $resumen['aprobados'] ?></div>
    <div class="delta">Gs. <?= number_format($resumen['importe_aprobado'], 0, ',', '.') ?></div>
  </div>
  <div class="kpi">
    <div class="eyebrow">Rechazados</div>
    <div class="value"><?= $resumen['rechazados'] ?></div>
  </div>
</div>

<div class="card" style="margin-bottom:20px">
  <div class="card-head"><h3>Resumen de IVA del período</h3><span class="tag">solo comprobantes aprobados</span></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Libro</th><th class="num">Gravado 10%</th><th class="num">Base Imponible</th><th class="num">IVA 10%</th><th class="num">Gravado 5%</th><th class="num">Base Imponible</th><th class="num">IVA 5%</th><th class="num">Exento</th></tr></thead>
      <tbody>
        <?php foreach (['ventas' => 'Ventas', 'compras' => 'Compras'] as $libro => $etiqueta): $r = $resumenIva[$libro]; ?>
          <tr>
            <td class="strong"><?= $etiqueta ?></td>
            <td class="num"><?= number_format($r['gravado_10'], 0, ',', '.') ?></td>
            <td class="num"><?= number_format($r['base_imponible_10'], 0, ',', '.') ?></td>
            <td class="num"><?= number_format($r['iva_10'], 0, ',', '.') ?></td>
            <td class="num"><?= number_format($r['gravado_5'], 0, ',', '.') ?></td>
            <td class="num"><?= number_format($r['base_imponible_5'], 0, ',', '.') ?></td>
            <td class="num"><?= number_format($r['iva_5'], 0, ',', '.') ?></td>
            <td class="num"><?= number_format($r['exento'], 0, ',', '.') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php $d = $resumenIva['diferencia']; ?>
        <tr style="border-top:2px solid var(--line)" title="Ventas menos Compras — positivo es IVA a pagar, negativo es saldo a favor">
          <td class="strong">Diferencia</td>
          <td class="num strong"><?= number_format($d['gravado_10'], 0, ',', '.') ?></td>
          <td class="num strong"><?= number_format($d['base_imponible_10'], 0, ',', '.') ?></td>
          <td class="num strong"><?= number_format($d['iva_10'], 0, ',', '.') ?></td>
          <td class="num strong"><?= number_format($d['gravado_5'], 0, ',', '.') ?></td>
          <td class="num strong"><?= number_format($d['base_imponible_5'], 0, ',', '.') ?></td>
          <td class="num strong"><?= number_format($d['iva_5'], 0, ',', '.') ?></td>
          <td class="num strong"><?= number_format($d['exento'], 0, ',', '.') ?></td>
        </tr>
        <?php
          // Lo que se descuenta del IVA del período, cada cosa en su fila. El total suma 10% + 5%
          // en el cartel de abajo; acá se resta en la columna de IVA 10%, como siempre.
          $descuentos = array_filter([
              ['Saldo a favor mes anterior', $resumenIva['saldo_favor_anterior'], 'Saldo a favor del contribuyente que quedó del período anterior — se descuenta del IVA de este período (casilla 46)'],
              ['Saldo de retenciones mes anterior', $resumenIva['saldo_financiero_anterior'], 'Retenciones de meses anteriores que superaron el impuesto — se descuentan de este período (casilla 51)'],
              ['Retenciones recibidas (' . $resumenIva['retenciones_cantidad'] . ')', $resumenIva['retenciones'], 'IVA que ya le retuvieron a la empresa este mes — se descuenta del IVA a pagar (casilla 52)'],
          ], static fn ($fila) => $fila[1] > 0);
        ?>
        <?php foreach ($descuentos as [$etiqueta, $monto, $ayuda]): ?>
          <tr title="<?= esc($ayuda) ?>">
            <td class="strong"><?= esc($etiqueta) ?></td>
            <td class="num">—</td>
            <td class="num">—</td>
            <td class="num strong" style="color:var(--success-600)">-<?= number_format($monto, 0, ',', '.') ?></td>
            <td class="num">—</td>
            <td class="num">—</td>
            <td class="num">—</td>
            <td class="num">—</td>
          </tr>
        <?php endforeach; ?>
        <?php if ($descuentos): ?>
          <tr style="border-top:2px solid var(--line)">
            <td class="strong">Total del período</td>
            <td class="num strong"><?= number_format($d['gravado_10'], 0, ',', '.') ?></td>
            <td class="num strong"><?= number_format($d['base_imponible_10'], 0, ',', '.') ?></td>
            <td class="num strong"><?= number_format($d['iva_10'] - array_sum(array_column($descuentos, 1)), 0, ',', '.') ?></td>
            <td class="num strong"><?= number_format($d['gravado_5'], 0, ',', '.') ?></td>
            <td class="num strong"><?= number_format($d['base_imponible_5'], 0, ',', '.') ?></td>
            <td class="num strong"><?= number_format($d['iva_5'], 0, ',', '.') ?></td>
            <td class="num strong"><?= number_format($d['exento'], 0, ',', '.') ?></td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php $netoIva = $resumenIva['neto_iva']; ?>
  <div class="resumen-iva-pie">
    <?php
      $partes = [];
      if ($resumenIva['saldo_favor_anterior'] + $resumenIva['saldo_financiero_anterior'] > 0) {
          $partes[] = 'Gs. ' . number_format($resumenIva['saldo_favor_anterior'] + $resumenIva['saldo_financiero_anterior'], 0, ',', '.') . ' de saldo a favor del mes anterior';
      }
      if ($resumenIva['retenciones'] > 0) {
          $partes[] = 'Gs. ' . number_format($resumenIva['retenciones'], 0, ',', '.') . ' de retenciones';
      }
      $conArrastre = $partes ? ' (ya descuenta ' . implode(' y ', $partes) . ')' : '';
    ?>
    <?php if ($netoIva > 0): ?>
      <div class="alert alert-error" style="margin:0">
        <b>IVA a favor del Fisco: Gs. <?= number_format($netoIva, 0, ',', '.') ?></b> — es lo que hay que pagar en la declaración de este período (IVA 10% + IVA 5%, Ventas menos Compras)<?= $conArrastre ?>.
      </div>
    <?php elseif ($netoIva < 0): ?>
      <div class="alert alert-success" style="margin:0">
        <b>IVA a favor del Contribuyente: Gs. <?= number_format(abs($netoIva), 0, ',', '.') ?></b> — saldo a favor para el período (IVA 10% + IVA 5%, Ventas menos Compras)<?= $conArrastre ?>.
      </div>
    <?php else: ?>
      <div class="alert" style="margin:0;background:var(--paper-100)">
        <b>IVA del período: Gs. 0</b> — ni a favor del Fisco ni del Contribuyente.
      </div>
    <?php endif; ?>
  </div>
</div>

</div>

<div class="card" style="margin-bottom:20px">
  <div class="card-head"><h3>Casillas de la Declaración Jurada</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Casilla</th><th>Concepto</th><th class="num">Monto</th></tr></thead>
      <tbody>
        <tr>
          <td class="strong">10</td>
          <td>Ventas Base Imponible al 10%</td>
          <td class="num"><?= number_format($resumenIva['ventas']['base_imponible_10'], 0, ',', '.') ?></td>
        </tr>
        <tr>
          <td class="strong">151</td>
          <td>Ventas Base Imponible al 5%</td>
          <td class="num"><?= number_format($resumenIva['ventas']['base_imponible_5'], 0, ',', '.') ?></td>
        </tr>
        <tr>
          <td class="strong">35</td>
          <td>Compras Base Imponible al 10%</td>
          <td class="num"><?= number_format($resumenIva['compras']['base_imponible_10'], 0, ',', '.') ?></td>
        </tr>
        <tr>
          <td class="strong">32</td>
          <td>Compras Base Imponible al 5%</td>
          <td class="num"><?= number_format($resumenIva['compras']['base_imponible_5'], 0, ',', '.') ?></td>
        </tr>
        <tr>
          <td class="strong">46</td>
          <td>Saldo del período anterior</td>
          <td class="num"><?= number_format($resumenIva['saldo_favor_anterior'], 0, ',', '.') ?></td>
        </tr>
        <?php if ($resumenIva['saldo_financiero_anterior'] > 0): ?>
          <tr>
            <td class="strong">51</td>
            <td>Saldo de retenciones del período anterior</td>
            <td class="num"><?= number_format($resumenIva['saldo_financiero_anterior'], 0, ',', '.') ?></td>
          </tr>
        <?php endif; ?>
        <tr>
          <td class="strong">52</td>
          <td>Retenciones computables</td>
          <td class="num"><?= number_format($resumenIva['retenciones'], 0, ',', '.') ?></td>
        </tr>
      </tbody>
    </table>
  </div>
  <div style="padding:0 22px 16px;display:flex;justify-content:flex-end;gap:8px">
    <?php if ($periodoTerminado): ?>
      <button type="button" class="btn btn-ghost btn-sm" id="btnAbrirPresentarTalon" title="Talón Form. 241 del registro mensual de comprobantes (RG 90)">Presentar talón RG 90</button>
    <?php else: ?>
      <button type="button" class="btn btn-ghost btn-sm" disabled title="El talón se presenta recién cuando termina el mes">Presentar talón RG 90</button>
    <?php endif; ?>
    <button type="button" class="btn btn-primary btn-sm" id="btnAbrirPresentarDjIva">Presentar DJ IVA</button>
  </div>
</div>

<div class="card" style="margin-bottom:20px">
  <div class="card-head"><h3>Documentos</h3><span class="tag"><?= count($documentosPeriodo) ?></span></div>
  <div style="padding:16px 22px">
    <?php if ($documentosPeriodo): ?>
      <div class="table-wrap" style="margin-bottom:14px">
        <table>
          <thead><tr><th>Tipo</th><th>Subido</th><th>Observación</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($documentosPeriodo as $doc): ?>
              <tr>
                <td class="strong"><?= esc($doc['tipo']) ?></td>
                <td style="color:var(--ink-500);font-size:13px">
                  <?= esc(date('d/m/Y H:i', strtotime($doc['created_at']))) ?>
                  <?php if ($doc['usuario']): ?><br><small>por <?= esc($doc['usuario']) ?></small><?php endif; ?>
                </td>
                <td style="color:var(--ink-500);font-size:13px"><?= $doc['observacion'] ? esc($doc['observacion']) : '—' ?></td>
                <td style="white-space:nowrap;text-align:right">
                  <button type="button" class="btn btn-ghost btn-sm btn-copiar-link-documento" data-url="<?= esc(site_url('documentos/compartido/' . $doc['hash'])) ?>">Copiar link</button>
                  <a href="<?= site_url('documentos/' . $doc['id'] . '/archivo') ?>" target="_blank" class="btn btn-ghost btn-sm">Ver PDF</a>
                  <button type="button" class="btn btn-ghost btn-sm btn-eliminar-documento" style="color:var(--danger-600)" data-url="<?= site_url('documentos/' . $doc['id'] . '/eliminar') ?>">Eliminar</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="hint" style="margin:0 0 14px">Todavía no se cargó ningún documento para este período (declaración jurada, rectificativa, CCT, constancias, recibo de pago...).</p>
    <?php endif; ?>
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
      <button type="button" class="btn btn-ghost btn-sm" id="btnAbrirDocumento">Subir documento</button>
      <?php if ($documentosPeriodo): ?>
        <button type="button" class="btn btn-sm" id="btnCopiarWhatsapp" style="background:#25D366;color:#fff" data-texto="<?= esc($textoWhatsapp, 'attr') ?>">📋 Copiar todo para WhatsApp</button>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="card" style="margin-bottom:20px">
  <div class="card-head"><h3>Pendientes de verificación</h3><span class="tag"><?= count($pendientes) ?></span></div>
  <?= scaffold_tabla(
      ['fecha_emision' => 'Fecha', 'razon_social' => 'Contraparte', 'numero_comprobante' => 'Comprobante', 'gravado_10_fmt' => 'Gravado 10%', 'gravado_5_fmt' => 'Gravado 5%', 'total_fmt' => 'Total', 'calidad_lectura' => 'Lectura'],
      array_map(static fn ($f) => array_merge($f, ['calidad_lectura' => ucfirst((string) $f['calidad_lectura'])]), $pendientes),
      static fn ($f) => site_url('comprobantes/' . $f['id'] . '/editar?lista=pendiente&periodo=' . $periodo),
      true
  ) ?>
</div>

<div class="card" style="margin-bottom:20px" id="tabla-aprobados">
  <div class="card-head"><h3>Aprobados</h3><span class="tag"><?= count($aprobados) ?></span></div>
  <?= scaffold_tabla(
      ['fecha_emision' => 'Fecha', 'razon_social' => 'Contraparte', 'numero_comprobante' => 'Comprobante', 'libro' => 'Libro', 'gravado_10_fmt' => 'Gravado 10%', 'gravado_5_fmt' => 'Gravado 5%', 'total_fmt' => 'Total', 'origen' => 'Origen'],
      $aprobados,
      static fn ($f) => site_url('comprobantes/' . $f['id'] . '/editar?lista=aprobado&periodo=' . $periodo),
      true
  ) ?>
</div>

<div class="card" style="margin-bottom:20px">
  <div class="card-head"><h3>Rechazados</h3><span class="tag"><?= count($rechazados) ?></span></div>
  <?php if (empty($rechazados)): ?>
    <div class="empty-note"><b>No hay comprobantes rechazados</b>Los que se rechacen durante la verificación aparecen acá.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Fecha</th><th>Contraparte</th><th>Comprobante</th><th class="num">Total</th><th>Motivo</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($rechazados as $f): ?>
            <tr>
              <td><?= esc($f['fecha_emision']) ?></td>
              <td class="strong"><?= esc($f['razon_social']) ?></td>
              <td><?= esc($f['numero_comprobante'] ?? '—') ?></td>
              <td class="num"><?= esc($f['total_fmt']) ?></td>
              <td>
                <?= esc(str_replace('_', ' ', (string) $f['motivo_rechazo'])) ?>
                <?php if ($f['motivo_rechazo_detalle']): ?><br><small style="color:var(--ink-400)"><?= esc($f['motivo_rechazo_detalle']) ?></small><?php endif; ?>
              </td>
              <td style="white-space:nowrap">
                <button type="button" class="btn btn-ghost btn-sm btn-ver-rechazado" data-url="<?= site_url('comprobantes/' . $f['id'] . '/editar?lista=rechazado&periodo=' . $periodo) ?>">Ver</button>
                <button type="button" class="btn btn-ghost btn-sm btn-eliminar-rechazado" style="color:var(--danger-600)" data-url="<?= site_url('comprobantes/' . $f['id'] . '/eliminar') ?>">Eliminar</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- ============ modal: Procesar comprobantes virtuales (log en vivo) ============ -->
<dialog id="dialogComprobantesVirtuales" style="border:none;border-radius:10px;padding:0;max-width:720px;width:94%">
  <div style="padding:20px">
    <h3 style="margin-top:0">Importación automática de Marangatú</h3>
    <div id="cvIntro">
      <p class="hint">
        Corre ahora el mismo proceso del cron mensual, solo para esta empresa y <?= esc($periodo) ?>:
        baja de Marangatú el Excel de comprobantes registrados de Compras y Ventas y lo importa a FACTICO
        (los que ya existen no se duplican). Tarda varios minutos.
      </p>
      <label style="display:flex;gap:8px;align-items:flex-start;margin-top:10px">
        <input type="checkbox" id="cvImputar" checked style="margin-top:3px">
        <span>También <strong>imputar</strong> los comprobantes en Marangatú ("Imputar todo"). Es una acción real ante la SET;
          si ya estaban imputados, no hace nada.</span>
      </label>
      <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end">
        <button type="button" class="btn btn-ghost" data-cerrar-dialog="dialogComprobantesVirtuales">Cancelar</button>
        <button type="button" class="btn btn-primary" id="btnIniciarComprobantesVirtuales">Importar</button>
      </div>
    </div>

    <div id="cvProgresoWrap" style="display:none">
      <p class="hint" id="cvPaso" style="font-weight:600">Iniciando…</p>
      <div style="background:var(--paper-100);border-radius:999px;height:10px;overflow:hidden;margin:10px 0">
        <div id="cvBarra" style="background:var(--accent);height:100%;width:0%;transition:width .4s ease"></div>
      </div>
      <p class="hint" id="cvEstado" style="color:var(--ink-400)">Iniciando…</p>
      <details id="cvDetalle" style="margin-top:10px">
        <summary class="hint" style="cursor:pointer">Ver detalle</summary>
        <pre id="cvLog" style="background:var(--paper-100);border-radius:8px;padding:12px;max-height:300px;overflow:auto;white-space:pre-wrap;font-size:12px;margin:8px 0 0"></pre>
      </details>
      <div id="cvOkWrap" class="alert alert-success" style="display:none;margin-top:14px"></div>
      <div id="cvErrorWrap" class="alert alert-error" style="display:none;margin-top:14px"></div>
      <div id="cvCerrarWrap" style="display:none;margin-top:16px;text-align:right">
        <button type="button" class="btn btn-primary" id="btnCerrarComprobantesVirtuales">Cerrar y recargar</button>
      </div>
    </div>
  </div>
</dialog>

<!-- ============ modal: Presentar talón RG 90 (progreso en vivo) ============ -->
<dialog id="dialogPresentarTalon" style="border:none;border-radius:10px;padding:0;max-width:460px;width:90%">
  <div style="padding:20px">
    <h3 style="margin-top:0">Presentar talón RG 90</h3>
    <div id="presentarTalonIntro">
      <p class="hint">
        Presenta en Marangatú el talón (Formulario 241) del registro mensual de comprobantes de <?= esc($periodo) ?>
        y guarda el comprobante en Documentos como "Constancia Declaración RG 90".
        Una vez presentado no se puede deshacer desde acá. Si el talón ya estaba presentado, no se presenta de nuevo:
        solo se baja el comprobante. Puede tardar más de un minuto.
      </p>
      <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end">
        <button type="button" class="btn btn-ghost" data-cerrar-dialog="dialogPresentarTalon">Cancelar</button>
        <button type="button" class="btn btn-primary" id="btnIniciarPresentarTalon">Presentar</button>
      </div>
    </div>

    <div id="presentarTalonProgresoWrap" style="display:none">
      <p class="hint" id="presentarTalonPaso">Iniciando…</p>
      <div style="background:var(--paper-100);border-radius:999px;height:10px;overflow:hidden;margin:14px 0">
        <div id="presentarTalonBarra" style="background:var(--accent);height:100%;width:0%;transition:width .4s ease"></div>
      </div>
      <p class="hint" id="presentarTalonEta" style="color:var(--ink-400)">Esto puede tardar más de un minuto. Si cerrás esta ventana, sigue en el servidor y el documento se guarda igual.</p>
      <div id="presentarTalonOkWrap" class="alert alert-success" style="display:none;margin-top:14px"></div>
      <div id="presentarTalonErrorWrap" class="alert alert-error" style="display:none;margin-top:14px"></div>
      <div id="presentarTalonCerrarWrap" style="display:none;margin-top:16px;text-align:right">
        <button type="button" class="btn btn-primary" data-cerrar-dialog="dialogPresentarTalon">Cerrar</button>
      </div>
    </div>
  </div>
</dialog>

<!-- ============ modal: Presentar DJ IVA (progreso en vivo) ============ -->
<dialog id="dialogPresentarDjIva" style="border:none;border-radius:10px;padding:0;max-width:460px;width:90%">
  <div style="padding:20px">
    <h3 style="margin-top:0">Presentar DJ IVA</h3>
    <div id="presentarDjIvaIntro">
      <p class="hint">
        Presenta el Formulario 120 (IVA General) ante Marangatú con las casillas de la tabla de arriba
        (10, 151, 35, 32 y 46). Es un login real contra Marangatú y puede tardar más de un minuto.
        Una vez presentada, la DJ queda registrada en Marangatú y no se puede deshacer desde acá.
      </p>
      <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end">
        <button type="button" class="btn btn-ghost" data-cerrar-dialog="dialogPresentarDjIva">Cancelar</button>
        <button type="button" class="btn btn-primary" id="btnIniciarPresentarDjIva">Presentar</button>
      </div>
    </div>

    <div id="presentarDjIvaProgresoWrap" style="display:none">
      <p class="hint" id="presentarDjIvaPaso">Iniciando…</p>
      <div style="background:var(--paper-100);border-radius:999px;height:10px;overflow:hidden;margin:14px 0">
        <div id="presentarDjIvaBarra" style="background:var(--accent);height:100%;width:0%;transition:width .4s ease"></div>
      </div>
      <p class="hint" id="presentarDjIvaEta" style="color:var(--ink-400)">Esto puede tardar más de un minuto. Si cerrás esta ventana, sigue en el servidor y el documento se guarda igual.</p>
      <div id="presentarDjIvaOkWrap" class="alert alert-success" style="display:none;margin-top:14px"></div>
      <div id="presentarDjIvaErrorWrap" class="alert alert-error" style="display:none;margin-top:14px"></div>
      <div id="presentarDjIvaCerrarWrap" style="display:none;margin-top:16px;text-align:right">
        <button type="button" class="btn btn-primary" data-cerrar-dialog="dialogPresentarDjIva">Cerrar</button>
      </div>
    </div>
  </div>
</dialog>

<!-- ============ modal de pantalla completa para revisar un comprobante ============ -->
<dialog id="dialogComprobante" style="border:none;padding:0;width:100vw;height:100vh;max-width:100vw;max-height:100vh;margin:0">
  <div style="display:flex;flex-direction:column;height:100vh">
    <div style="display:flex;justify-content:flex-end;padding:8px 12px;background:var(--paper-50);border-bottom:1px solid var(--paper-200)">
      <button type="button" class="btn btn-ghost btn-sm" id="btnCerrarModalComprobante">✕ Cerrar</button>
    </div>
    <iframe id="iframeComprobante" style="flex:1;border:none;width:100%"></iframe>
  </div>
</dialog>

<!-- ============ modal: subir PDF ============ -->
<dialog id="dialogPdf" style="border:none;border-radius:10px;padding:0;max-width:420px;width:90%">
  <form id="formPdf" class="form-lote" data-url-subida="<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/pdf') ?>" style="padding:20px">
    <?= csrf_field() ?>
    <h3 style="margin-top:0">Subir PDF de comprobantes</h3>
    <p class="hint">Todos los comprobantes del PDF deben ser de esta empresa, el mismo libro y este período (<?= esc($periodo) ?>). Se procesa 1 página = 1 comprobante. Si cada página del PDF tiene DOS comprobantes chicos lado a lado, metele <code>x2</code> en cualquier parte del nombre del archivo (<code>x2escaneos.pdf</code>, <code>escaneos-x2.pdf</code>, da igual dónde) y cada página se parte sola por la mitad en dos. Si quedó girada, metele <code>r90</code> (rota a la derecha) o <code>l90</code> (a la izquierda) en el nombre y se endereza sola antes de procesarla.</p>
    <div class="field">
      <label for="pdfTipoRegistro">Libro</label>
      <select id="pdfTipoRegistro" name="tipo_registro" style="width:100%">
        <option value="compras">Compras</option>
        <option value="ventas">Ventas</option>
        <option value="ingresos">Ingresos</option>
        <option value="egresos">Egresos</option>
      </select>
    </div>
    <div class="field" style="margin-top:10px">
      <label for="pdfArchivo">Archivo PDF</label>
      <input type="file" id="pdfArchivo" name="pdf" accept="application/pdf" required style="width:100%">
    </div>
    <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end">
      <button type="button" class="btn btn-ghost" data-cerrar-dialog="dialogPdf">Cancelar</button>
      <button type="submit" class="btn btn-primary">Procesar</button>
    </div>
  </form>
</dialog>

<!-- ============ modal: subir imágenes (varias a la vez, sin convertirlas antes a PDF) ============ -->
<dialog id="dialogImagenes" style="border:none;border-radius:10px;padding:0;max-width:420px;width:90%">
  <form id="formImagenes" class="form-lote" data-url-subida="<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/imagenes') ?>" style="padding:20px">
    <?= csrf_field() ?>
    <h3 style="margin-top:0">Subir imágenes de comprobantes</h3>
    <p class="hint">Fotos o capturas de esta empresa, el mismo libro y este período (<?= esc($periodo) ?>) — se pueden elegir varias a la vez, se procesan en el orden en que las elegís, 1 imagen = 1 comprobante. Si una foto tiene DOS comprobantes chicos lado a lado, metele <code>x2</code> en cualquier parte del nombre antes de elegirla (<code>x2foto.jpg</code>, <code>foto-x2.jpg</code>, da igual dónde) y se parte sola por la mitad en dos. Si quedó girada, metele <code>r90</code> (rota a la derecha) o <code>l90</code> (a la izquierda) en el nombre y se endereza sola.</p>
    <div class="field">
      <label for="imagenesTipoRegistro">Libro</label>
      <select id="imagenesTipoRegistro" name="tipo_registro" style="width:100%">
        <option value="compras">Compras</option>
        <option value="ventas">Ventas</option>
        <option value="ingresos">Ingresos</option>
        <option value="egresos">Egresos</option>
      </select>
    </div>
    <div class="field" style="margin-top:10px">
      <label for="imagenesArchivos">Imágenes (JPG, PNG o WEBP)</label>
      <input type="file" id="imagenesArchivos" name="imagenes[]" accept="image/jpeg,image/png,image/webp" multiple required style="width:100%">
    </div>
    <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end">
      <button type="button" class="btn btn-ghost" data-cerrar-dialog="dialogImagenes">Cancelar</button>
      <button type="submit" class="btn btn-primary">Procesar</button>
    </div>
  </form>
</dialog>

<!-- ============ modal: progreso del lote (compartido entre "Subir PDF" y "Subir imágenes") ============ -->
<dialog id="dialogProgresoLote" style="border:none;border-radius:10px;padding:0;max-width:420px;width:90%">
  <!-- estado de procesamiento en vivo (pedido explícito: un PDF/lote de
       varias imágenes son varias llamadas reales a IA en serie, no dejar
       al usuario esperando sin ninguna información) -->
  <div style="padding:20px">
    <h3 style="margin-top:0">Procesando comprobantes</h3>
    <p class="hint" id="progresoLoteTexto">Subiendo...</p>
    <div style="background:var(--paper-100);border-radius:999px;height:10px;overflow:hidden;margin:14px 0">
      <div id="progresoLoteBar" style="background:var(--accent);height:100%;width:0%;transition:width .2s ease"></div>
    </div>
    <style>
      /* Fase de "subiendo y dividiendo": no hay % real posible (es una
         sola request al servidor, ver el JS más abajo), así que en vez
         de dejar la barra clavada en 0% (parece trabada, sobre todo
         ahora que dividir un PDF de varias páginas puede tardar medio
         minuto) se anima una franja en movimiento. */
      #progresoLoteBar.is-indeterminate {
        width: 100% !important;
        background-image: linear-gradient(90deg, var(--accent) 0%, var(--accent) 40%, rgba(255,255,255,.6) 50%, var(--accent) 60%, var(--accent) 100%);
        background-size: 220% 100%;
        animation: progresoLoteSlide 1.15s linear infinite;
      }
      @keyframes progresoLoteSlide {
        from { background-position: 220% 0; }
        to   { background-position: -220% 0; }
      }
    </style>
    <p class="hint" id="progresoLoteAviso" style="color:var(--ink-400)">No cierres esta ventana hasta que termine.</p>
    <div id="progresoLoteResumenFinal" class="alert alert-success" style="display:none;margin-top:14px"></div>
    <div style="margin-top:16px;display:flex;justify-content:flex-end">
      <button type="button" class="btn btn-primary" id="btnProgresoLoteListo" style="display:none">Ver resultados</button>
    </div>
  </div>
</dialog>

<!-- ============ modal: importar Marangatú ============ -->
<dialog id="dialogMarangatu" style="border:none;border-radius:10px;padding:0;max-width:420px;width:90%">
  <form action="<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/marangatu') ?>" method="post" enctype="multipart/form-data" style="padding:20px">
    <?= csrf_field() ?>
    <h3 style="margin-top:0">Importar planilla de Marangatú</h3>
    <p class="hint">El "Detalle de Comprobantes Registrados" (.xlsx) que se descarga de Marangatú para esta empresa y período. También acepta el listado de retenciones recibidas ("Documentos Virtuales").</p>
    <div class="field">
      <label for="marangatuArchivo">Archivo (.xlsx)</label>
      <input type="file" id="marangatuArchivo" name="planilla" accept=".xlsx" required style="width:100%">
    </div>
    <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end">
      <button type="button" class="btn btn-ghost" data-cerrar-dialog="dialogMarangatu">Cancelar</button>
      <button type="submit" class="btn btn-primary">Importar</button>
    </div>
  </form>
</dialog>

<!-- ============ modal: subir documento ============ -->
<dialog id="dialogDocumento" style="border:none;border-radius:10px;padding:0;max-width:420px;width:90%">
  <form action="<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/documento') ?>" method="post" enctype="multipart/form-data" style="padding:20px">
    <?= csrf_field() ?>
    <h3 style="margin-top:0">Subir documento</h3>
    <p class="hint">Declaración jurada, rectificativa, CCT, constancias, recibo de pago, etc. — prueba de lo que se presentó o recibió, no lo genera el sistema.</p>
    <div class="field">
      <label for="documentoTipo">Tipo de documento</label>
      <select id="documentoTipo" name="tipo_documento_id" required style="width:100%">
        <option value="">Elegí un tipo...</option>
        <?php foreach ($tiposDocumento as $tipo): ?>
          <option value="<?= esc($tipo['id']) ?>"><?= esc($tipo['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field" style="margin-top:10px">
      <label for="documentoArchivo">Archivo PDF</label>
      <input type="file" id="documentoArchivo" name="documento" accept="application/pdf" required style="width:100%">
    </div>
    <div class="field" style="margin-top:10px">
      <label for="documentoObservacion">Observación (opcional)</label>
      <textarea id="documentoObservacion" name="observacion" rows="2" style="width:100%"></textarea>
    </div>
    <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end">
      <button type="button" class="btn btn-ghost" data-cerrar-dialog="dialogDocumento">Cancelar</button>
      <button type="submit" class="btn btn-primary">Guardar</button>
    </div>
  </form>
</dialog>

<?php if ($consultasMarangatu): ?>
<div class="card" style="margin-top:20px">
  <details>
    <summary style="cursor:pointer;font-weight:600">Historial de consultas automáticas a Marangatú (<?= count($consultasMarangatu) ?>)</summary>
    <table style="width:100%;margin-top:10px">
      <thead>
        <tr><th>Fecha</th><th>Tipo</th><th>Parámetros</th><th>Resultado</th><th>Duración</th></tr>
      </thead>
      <tbody>
        <?php foreach ($consultasMarangatu as $c): ?>
          <tr>
            <td><?= esc($c['created_at']) ?></td>
            <td><?= esc($c['tipo']) ?></td>
            <td><?= esc($c['parametros'] ?? '—') ?></td>
            <td><?= $c['exitoso'] ? '✅ ok' : '❌ error' ?></td>
            <td><?= esc($c['duracion_ms']) ?> ms</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </details>
</div>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  const dialogComprobante = document.getElementById('dialogComprobante');
  const iframeComprobante = document.getElementById('iframeComprobante');

  // Usado por scaffold_tabla() (ver app/Helpers/scaffold_helper.php) cuando
  // una tabla se arma con $abrirEnModal = true — abre el Super Formulario
  // en un modal de pantalla completa en vez de navegar la página entera,
  // para poder revisar comprobantes uno tras otro sin volver al hub.
  window.abrirComprobanteModal = function (url) {
    // modal=1 le dice a CargaComprobantesController::editar() que use
    // layout/embed (sin sidebar/topbar) en vez de layout/shell — si no,
    // el Super Formulario renderiza su propio shell completo ADENTRO del
    // iframe, anidado dentro de este modal.
    const sep = url.includes('?') ? '&' : '?';
    iframeComprobante.src = url + sep + 'modal=1';
    dialogComprobante.showModal();
  };

  document.getElementById('btnCerrarModalComprobante').addEventListener('click', () => {
    dialogComprobante.close();
  });

  // al cerrar el modal (aprobó/rechazó/canceló) se recarga el hub: los
  // conteos y las 3 listas pueden haber cambiado.
  dialogComprobante.addEventListener('close', () => {
    iframeComprobante.src = 'about:blank';
    location.reload();
  });

  document.querySelectorAll('.btn-ver-rechazado').forEach((btn) => {
    btn.addEventListener('click', () => window.abrirComprobanteModal(btn.dataset.url));
  });

  const dialogPdf        = document.getElementById('dialogPdf');
  const dialogImagenes   = document.getElementById('dialogImagenes');
  const formPdf          = document.getElementById('formPdf');
  const formImagenes     = document.getElementById('formImagenes');

  // El filtro CSRF regenera el token en CADA POST válido, así que toda la
  // página comparte uno solo: cuando cada botón guardaba su propia copia,
  // usar uno (ej. "Presentar DJ IVA") dejaba vencidos a los demás (ej.
  // "Presentar talón RG 90") hasta recargar.
  const csrfInputs = document.querySelectorAll('input[name="<?= esc(csrf_token()) ?>"]');
  let csrfActual   = csrfInputs.length ? csrfInputs[0].value : '';

  function actualizarCsrf(token) {
    if (! token) return;
    csrfActual = token;
    csrfInputs.forEach((input) => { input.value = token; });
  }

  const dialogProgreso    = document.getElementById('dialogProgresoLote');
  const progresoTexto     = document.getElementById('progresoLoteTexto');
  const progresoBar       = document.getElementById('progresoLoteBar');
  const progresoAviso     = document.getElementById('progresoLoteAviso');
  const progresoResumen   = document.getElementById('progresoLoteResumenFinal');
  const btnProgresoListo  = document.getElementById('btnProgresoLoteListo');
  const urlPaginaBase     = '<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/lote') ?>';

  document.getElementById('btnAbrirPdf').addEventListener('click', () => {
    formPdf.reset();
    dialogPdf.showModal();
  });
  document.getElementById('btnAbrirImagenes').addEventListener('click', () => {
    formImagenes.reset();
    dialogImagenes.showModal();
  });
  document.getElementById('btnAbrirMarangatu').addEventListener('click', () => document.getElementById('dialogMarangatu').showModal());
  document.getElementById('btnAbrirDocumento').addEventListener('click', () => document.getElementById('dialogDocumento').showModal());

  document.querySelectorAll('[data-cerrar-dialog]').forEach((btn) => {
    btn.addEventListener('click', () => document.getElementById(btn.dataset.cerrarDialog).close());
  });

  // ---------- Subir PDF / Subir imágenes: comparten el mismo flujo de
  // dos pasos — subida rápida que arma el lote (crearLote()/
  // crearLoteDeImagenes(), sin IA todavía) y después procesa UNA página
  // a la vez en orden, así se puede mostrar el progreso real en vez de
  // una sola request larga sin ninguna información mientras corren
  // varias llamadas a GPT-4o en serie.
  function subirLote(form, textoSubiendo) {
    const dialogOrigen = form.closest('dialog');
    const datos = new FormData(form);

    dialogOrigen.close();
    progresoAviso.style.display = '';
    progresoResumen.style.display = 'none';
    btnProgresoListo.style.display = 'none';
    progresoBar.style.width = '0%';
    dialogProgreso.showModal();

    function terminarConError(mensaje) {
      progresoBar.classList.remove('is-indeterminate');
      progresoTexto.textContent = '❌ ' + mensaje;
      progresoAviso.style.display = 'none';
      btnProgresoListo.style.display = '';
      btnProgresoListo.textContent = 'Cerrar';
    }

    // "Subiendo..." y "Separando/preparando..." son la MISMA request al
    // servidor (subirPdf()/subirImagenes() sube y arma el lote en una
    // sola llamada) — pero con XMLHttpRequest el navegador sí nos avisa
    // cuándo terminaron de viajar los bytes del archivo (xhr.upload
    // 'load'), que es el momento real en que termina "subir" y arranca
    // el trabajo del servidor. Con fetch() no hay ese evento.
    progresoTexto.textContent = textoSubiendo;
    progresoBar.classList.add('is-indeterminate');

    const subida = new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      xhr.open('POST', form.dataset.urlSubida);
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

      xhr.upload.addEventListener('progress', (ev) => {
        if (ev.lengthComputable) {
          progresoBar.classList.remove('is-indeterminate');
          progresoBar.style.width = Math.round((ev.loaded / ev.total) * 100) + '%';
          progresoTexto.textContent = `${textoSubiendo} ${Math.round((ev.loaded / ev.total) * 100)}%`;
        }
      });
      xhr.upload.addEventListener('load', () => {
        // los bytes ya viajaron entero; lo que sigue (guardar + preparar
        // las páginas) es trabajo del servidor, sin % posible de saber.
        progresoTexto.textContent = 'Preparando comprobantes...';
        progresoBar.classList.add('is-indeterminate');
      });
      xhr.addEventListener('load', () => {
        try {
          resolve(JSON.parse(xhr.responseText));
        } catch (err) {
          reject(err);
        }
      });
      xhr.addEventListener('error', () => reject(new Error('network')));

      xhr.send(datos);
    });

    subida
      .then(async (res) => {
        actualizarCsrf(res.csrf_token);

        if (! res.ok) {
          terminarConError(res.error || 'No se pudo procesar la carga.');
          return;
        }

        progresoBar.classList.remove('is-indeterminate');
        progresoTexto.textContent = 'Procesando comprobantes...';
        progresoBar.style.width = '0%';

        const total = res.total_paginas;
        const resumen = { buena: 0, mediocre: 0, mala: 0, error: 0 };
        // mensajes de error únicos (ej. "insufficient_quota" de OpenAI) —
        // pedido explícito: antes el conteo de "con error" no decía NADA de
        // por qué, así que para enterarse de la causa (ej. OpenAI sin
        // crédito) había que ir a mirar los logs del servidor a mano.
        const erroresDetalle = [];

        function agregarError(mensaje) {
          mensaje = mensaje || 'Error desconocido.';
          if (! erroresDetalle.includes(mensaje)) erroresDetalle.push(mensaje);
        }

        for (let i = 0; i < res.paginas.length; i++) {
          const pagina = res.paginas[i];
          progresoTexto.textContent = `Procesando ${i + 1} de ${total}`;
          progresoBar.style.width = Math.round((i / total) * 100) + '%';

          try {
            const r2 = await fetch(urlPaginaBase + '/' + res.lote_id + '/pagina/' + pagina.id, {
              method: 'POST',
              headers: {
                'X-Requested-With': 'XMLHttpRequest',
                '<?= esc(csrf_header()) ?>': csrfActual,
              },
            });
            const pageRes = await r2.json();
            actualizarCsrf(pageRes.csrf_token);

            if (pageRes.ok && pageRes.estado === 'listo' && pageRes.calidad_lectura) {
              resumen[pageRes.calidad_lectura] = (resumen[pageRes.calidad_lectura] || 0) + 1;
            } else {
              resumen.error++;
              agregarError(pageRes.error_mensaje || pageRes.error);
            }
          } catch (err) {
            resumen.error++;
            agregarError('Error de conexión: ' + err.message);
          }

          progresoBar.style.width = Math.round(((i + 1) / total) * 100) + '%';
        }

        progresoTexto.textContent = 'Resultados';
        progresoAviso.style.display = 'none';
        progresoResumen.style.display = '';
        progresoResumen.className = 'alert ' + (resumen.error ? 'alert-error' : 'alert-success');

        progresoResumen.textContent = '';
        const lineaResumen = document.createElement('div');
        lineaResumen.textContent = `${total} comprobante(s) procesado(s): ${resumen.buena} buena lectura, ${resumen.mediocre} mediocre, ${resumen.mala} mala` + (resumen.error ? `, ${resumen.error} con error` : '') + '.';
        progresoResumen.appendChild(lineaResumen);

        if (erroresDetalle.length) {
          const lineaDetalle = document.createElement('div');
          lineaDetalle.style.marginTop = '8px';
          lineaDetalle.style.fontWeight = '600';
          lineaDetalle.textContent = (erroresDetalle.length === 1 ? 'Motivo: ' : 'Motivos: ') + erroresDetalle.join(' · ');
          progresoResumen.appendChild(lineaDetalle);
        }

        btnProgresoListo.style.display = '';
        btnProgresoListo.textContent = 'Ver resultados';
      })
      .catch(() => terminarConError('Error de conexión.'));
  }

  formPdf.addEventListener('submit', (e) => {
    e.preventDefault();
    subirLote(formPdf, 'Subiendo PDF...');
  });

  formImagenes.addEventListener('submit', (e) => {
    e.preventDefault();
    subirLote(formImagenes, 'Subiendo imágenes...');
  });

  btnProgresoListo.addEventListener('click', () => location.reload());

  // "eliminar definitivamente" (punto 3 del pedido) — reusa la ruta ya
  // existente de ComprobantesController::eliminar() (soft delete, mismo
  // criterio que el resto del sistema) vía fetch, no navegación, para
  // quedarse en el hub en vez de saltar al listado general de comprobantes.
  document.querySelectorAll('.btn-eliminar-rechazado').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (! confirm('¿Eliminar definitivamente este comprobante? No se puede deshacer desde acá.')) return;

      fetch(btn.dataset.url, {
        method: 'POST',
        headers: {
          '<?= esc(csrf_header()) ?>': csrfActual,
          'X-Requested-With': 'XMLHttpRequest',
        },
      }).then(() => location.reload());
    });
  });

  document.querySelectorAll('.btn-eliminar-documento').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (! confirm('¿Eliminar este documento? No se puede deshacer desde acá.')) return;

      fetch(btn.dataset.url, {
        method: 'POST',
        headers: {
          '<?= esc(csrf_header()) ?>': csrfActual,
          'X-Requested-With': 'XMLHttpRequest',
        },
      }).then(() => location.reload());
    });
  });

  // copia al portapapeles + feedback visual en el botón (vuelve solo al
  // texto original, para poder copiar más de uno sin recargar la página).
  function copiarAlPortapapeles(btn, texto, textoOk) {
    const avisar = () => {
      const original = btn.textContent;
      btn.textContent = textoOk;
      setTimeout(() => { btn.textContent = original; }, 1800);
    };

    // navigator.clipboard necesita contexto seguro (https) y puede no
    // estar disponible/permitido — con un <textarea> oculto +
    // execCommand('copy') funciona igual en esos casos.
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(texto).then(avisar).catch(() => copiarConTextarea(texto, avisar));
    } else {
      copiarConTextarea(texto, avisar);
    }
  }

  function copiarConTextarea(texto, alTerminar) {
    const area = document.createElement('textarea');
    area.value = texto;
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    try { document.execCommand('copy'); alTerminar(); } catch (err) { /* nada más que hacer acá */ }
    document.body.removeChild(area);
  }

  document.querySelectorAll('.btn-copiar-link-documento').forEach((btn) => {
    btn.addEventListener('click', () => copiarAlPortapapeles(btn, btn.dataset.url, '✅ Copiado'));
  });

  const btnCopiarWhatsapp = document.getElementById('btnCopiarWhatsapp');
  if (btnCopiarWhatsapp) {
    btnCopiarWhatsapp.addEventListener('click', () => copiarAlPortapapeles(btnCopiarWhatsapp, btnCopiarWhatsapp.dataset.texto, '✅ Copiado'));
  }

  // ---------- Presentar DJ IVA: mismo patrón de job + polling que
  // "Consultar Marangatú" (ver empresas/panel.php) — el microservicio
  // devuelve un job_id de inmediato y se consulta el progreso real cada
  // 3s, porque el login + llenado real contra Marangatú tarda más de lo
  // que aguanta una sola request síncrona.
  const dialogDjIva      = document.getElementById('dialogPresentarDjIva');
  const introDjIva        = document.getElementById('presentarDjIvaIntro');
  const progresoDjIvaW    = document.getElementById('presentarDjIvaProgresoWrap');
  const btnAbrirDjIva     = document.getElementById('btnAbrirPresentarDjIva');
  const btnIniciarDjIva   = document.getElementById('btnIniciarPresentarDjIva');
  const pasoDjIvaTexto    = document.getElementById('presentarDjIvaPaso');
  const barraDjIva        = document.getElementById('presentarDjIvaBarra');
  const etaDjIvaTexto     = document.getElementById('presentarDjIvaEta');
  const okDjIvaWrap       = document.getElementById('presentarDjIvaOkWrap');
  const errorDjIvaWrap    = document.getElementById('presentarDjIvaErrorWrap');
  const cerrarDjIvaWrap   = document.getElementById('presentarDjIvaCerrarWrap');

  if (btnAbrirDjIva) {
    let inicioDjIvaMs = null;
    let djIvaCancelado = false;

    btnAbrirDjIva.addEventListener('click', () => {
      djIvaCancelado = false;
      introDjIva.style.display = '';
      progresoDjIvaW.style.display = 'none';
      okDjIvaWrap.style.display = 'none';
      errorDjIvaWrap.style.display = 'none';
      cerrarDjIvaWrap.style.display = 'none';
      dialogDjIva.showModal();
    });

    dialogDjIva.addEventListener('close', () => {
      djIvaCancelado = true;
      // Ya presentada: se recarga para que aparezca el documento guardado.
      if (okDjIvaWrap.style.display !== 'none') location.reload();
    });

    function formatoEtaDjIva(segundos) {
      if (segundos < 60) return `~${Math.max(1, Math.round(segundos))}s restantes`;
      return `~${Math.round(segundos / 60)} min restantes`;
    }

    function actualizarProgresoDjIva(estado) {
      const totales     = estado.pasos_totales || 3;
      const completados = estado.pasos_completados || 0;
      const pct = Math.round((completados / totales) * 100);
      barraDjIva.style.width = pct + '%';
      pasoDjIvaTexto.textContent = estado.paso_actual || 'Procesando…';

      if (completados > 0 && inicioDjIvaMs) {
        const transcurridoS = (Date.now() - inicioDjIvaMs) / 1000;
        const restanteS = (transcurridoS / completados) * (totales - completados);
        etaDjIvaTexto.textContent = formatoEtaDjIva(restanteS) + ' (aproximado)';
      }
    }

    function terminarDjIvaConError(mensaje) {
      barraDjIva.style.width = '100%';
      pasoDjIvaTexto.textContent = 'Terminó con error';
      etaDjIvaTexto.textContent = '';
      errorDjIvaWrap.style.display = '';
      errorDjIvaWrap.textContent = '❌ ' + mensaje;
      cerrarDjIvaWrap.style.display = '';
    }

    function terminarDjIvaOk(resultado) {
      barraDjIva.style.width = '100%';
      etaDjIvaTexto.textContent = '';
      okDjIvaWrap.style.display = '';
      if (resultado && resultado.duplicada) {
        pasoDjIvaTexto.textContent = 'Ya estaba presentada';
        okDjIvaWrap.textContent = 'ℹ️ Marangatú ya tenía una DJ presentada para este período — no se presentó una nueva.';
      } else {
        pasoDjIvaTexto.textContent = 'Declaración presentada';
        const numero = resultado && resultado.numero_orden ? resultado.numero_orden : '—';
        okDjIvaWrap.textContent = `✅ Presentada correctamente. N° de orden: ${numero}.`
          + (resultado && resultado.documento_id
            ? ' La declaración normalizada quedó guardada en Documentos (se ve al cerrar esta ventana).'
            : ' ⚠️ No se pudo guardar la declaración normalizada: bajala de Marangatú y subila a mano.');
      }
      cerrarDjIvaWrap.style.display = '';
    }

    async function pollearDjIva(jobId) {
      if (djIvaCancelado) return;

      let estado;
      try {
        const r = await fetch(`<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/presentar-dj-iva/estado') ?>/${jobId}`, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        estado = await r.json();
      } catch (err) {
        if (!djIvaCancelado) setTimeout(() => pollearDjIva(jobId), 3000);
        return;
      }

      if (!estado.ok) {
        terminarDjIvaConError(estado.error || 'No se pudo consultar el estado.');
        return;
      }

      if (estado.estado === 'completo') {
        terminarDjIvaOk(estado.resultado);
        return;
      }

      if (estado.estado === 'error') {
        terminarDjIvaConError(estado.error || 'La presentación terminó con error.');
        return;
      }

      actualizarProgresoDjIva(estado);
      if (!djIvaCancelado) setTimeout(() => pollearDjIva(jobId), 3000);
    }

    btnIniciarDjIva.addEventListener('click', async () => {
      introDjIva.style.display = 'none';
      progresoDjIvaW.style.display = '';
      okDjIvaWrap.style.display = 'none';
      errorDjIvaWrap.style.display = 'none';
      cerrarDjIvaWrap.style.display = 'none';
      barraDjIva.style.width = '0%';
      pasoDjIvaTexto.textContent = 'Iniciando sesión en Marangatú…';
      etaDjIvaTexto.textContent = 'Esto puede tardar más de un minuto. No cierres esta ventana.';
      inicioDjIvaMs = Date.now();

      try {
        const r = await fetch(`<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/presentar-dj-iva/iniciar') ?>`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            '<?= esc(csrf_header()) ?>': csrfActual,
          },
        });
        const res = await r.json();
        actualizarCsrf(res.csrf_token);

        if (!res.ok) {
          terminarDjIvaConError(res.error || 'No se pudo iniciar la presentación.');
          return;
        }

        pollearDjIva(res.job_id);
      } catch (err) {
        terminarDjIvaConError('Error de red iniciando la presentación.');
      }
    });
  }

  // ---------- Presentar talón RG 90 (Form. 241): mismo patrón de job +
  // polling que "Presentar DJ IVA".
  const btnAbrirTalon = document.getElementById('btnAbrirPresentarTalon');
  if (btnAbrirTalon) {
    const dialogTalon    = document.getElementById('dialogPresentarTalon');
    const introTalon     = document.getElementById('presentarTalonIntro');
    const progresoTalonW = document.getElementById('presentarTalonProgresoWrap');
    const btnIniciarTal  = document.getElementById('btnIniciarPresentarTalon');
    const pasoTalon      = document.getElementById('presentarTalonPaso');
    const barraTalon     = document.getElementById('presentarTalonBarra');
    const etaTalon       = document.getElementById('presentarTalonEta');
    const okTalon        = document.getElementById('presentarTalonOkWrap');
    const errorTalon     = document.getElementById('presentarTalonErrorWrap');
    const cerrarTalon    = document.getElementById('presentarTalonCerrarWrap');
    let inicioTalonMs = null;
    let talonCancelado = false;

    btnAbrirTalon.addEventListener('click', () => {
      talonCancelado = false;
      introTalon.style.display = '';
      progresoTalonW.style.display = 'none';
      okTalon.style.display = 'none';
      errorTalon.style.display = 'none';
      cerrarTalon.style.display = 'none';
      dialogTalon.showModal();
    });

    dialogTalon.addEventListener('close', () => {
      talonCancelado = true;
      if (okTalon.style.display !== 'none') location.reload();
    });

    function terminarTalonConError(mensaje) {
      barraTalon.style.width = '100%';
      pasoTalon.textContent = 'Terminó con error';
      etaTalon.textContent = '';
      errorTalon.style.display = '';
      errorTalon.textContent = '❌ ' + mensaje;
      cerrarTalon.style.display = '';
    }

    function terminarTalonOk(r) {
      r = r || {};
      barraTalon.style.width = '100%';
      etaTalon.textContent = '';
      okTalon.style.display = '';
      const numero = r.numero_declaracion || '—';
      let texto = r.ya_presentado
        ? `ℹ️ El talón ya estaba presentado en Marangatú (N° ${numero}) — no se presentó de nuevo.`
        : `✅ Talón presentado correctamente. N° ${numero}.`;
      if (r.documento_id) {
        texto += ' El comprobante quedó guardado en Documentos (se ve al cerrar esta ventana).';
      } else if (r.constancia_existente) {
        texto += ' Ya había una constancia RG 90 cargada para este período, así que no se guardó otra.';
      } else {
        texto += ' ⚠️ No se pudo guardar el comprobante: bajalo de Marangatú y subilo a mano.';
      }
      pasoTalon.textContent = r.ya_presentado ? 'Ya estaba presentado' : 'Talón presentado';
      okTalon.textContent = texto;
      cerrarTalon.style.display = '';
    }

    async function pollearTalon(jobId) {
      if (talonCancelado) return;

      let estado;
      try {
        const r = await fetch(`<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/presentar-talon/estado') ?>/${jobId}`, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        estado = await r.json();
      } catch (err) {
        if (!talonCancelado) setTimeout(() => pollearTalon(jobId), 3000);
        return;
      }

      if (!estado.ok) { terminarTalonConError(estado.error || 'No se pudo consultar el estado.'); return; }
      if (estado.estado === 'completo') { terminarTalonOk(estado.resultado); return; }
      if (estado.estado === 'error') { terminarTalonConError(estado.error || 'La presentación terminó con error.'); return; }

      const totales = estado.pasos_totales || 3;
      const completados = estado.pasos_completados || 0;
      barraTalon.style.width = Math.round((completados / totales) * 100) + '%';
      pasoTalon.textContent = estado.paso_actual || 'Procesando…';
      if (completados > 0 && inicioTalonMs) {
        const transcurridoS = (Date.now() - inicioTalonMs) / 1000;
        const restanteS = (transcurridoS / completados) * (totales - completados);
        etaTalon.textContent = (restanteS < 60 ? `~${Math.max(1, Math.round(restanteS))}s restantes` : `~${Math.round(restanteS / 60)} min restantes`) + ' (aproximado)';
      }
      if (!talonCancelado) setTimeout(() => pollearTalon(jobId), 3000);
    }

    btnIniciarTal.addEventListener('click', async () => {
      introTalon.style.display = 'none';
      progresoTalonW.style.display = '';
      barraTalon.style.width = '0%';
      pasoTalon.textContent = 'Iniciando sesión en Marangatú…';
      etaTalon.textContent = 'Esto puede tardar más de un minuto. No cierres esta ventana.';
      inicioTalonMs = Date.now();

      try {
        const r = await fetch(`<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/presentar-talon/iniciar') ?>`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            '<?= esc(csrf_header()) ?>': csrfActual,
          },
        });
        const res = await r.json();
        actualizarCsrf(res.csrf_token);
        if (!res.ok) { terminarTalonConError(res.error || 'No se pudo iniciar la presentación.'); return; }
        pollearTalon(res.job_id);
      } catch (err) {
        terminarTalonConError('Error de red iniciando la presentación.');
      }
    });
  }

  // ---------- Importación automática de Marangatú: corre el comando del
  // cron para esta empresa/período en segundo plano; la ventana muestra
  // una barra de progreso por paso (se deduce de las líneas del log) y el
  // log completo en "Ver detalle". Se abre desde el botón de la cabecera o
  // desde el aviso del período (que también retoma un job en curso).
  const dialogCv = document.getElementById('dialogComprobantesVirtuales');
  if (dialogCv && document.querySelector('[data-abrir-importacion]')) {
    const introCv    = document.getElementById('cvIntro');
    const progresoCv = document.getElementById('cvProgresoWrap');
    const pasoCv     = document.getElementById('cvPaso');
    const barraCv    = document.getElementById('cvBarra');
    const estadoCv   = document.getElementById('cvEstado');
    const detalleCv  = document.getElementById('cvDetalle');
    const logCv      = document.getElementById('cvLog');
    const okCv       = document.getElementById('cvOkWrap');
    const errorCv    = document.getElementById('cvErrorWrap');
    const cerrarCv   = document.getElementById('cvCerrarWrap');
    const urlCv      = `<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/procesar-comprobantes-virtuales') ?>`;
    let inicioCvMs = null;
    // El polling sigue solo mientras su job sea el actual del diálogo (un
    // evento 'close' que llega tarde no corta el job siguiente).
    let cvJobActual = null;

    function mostrarProgreso() {
      introCv.style.display = 'none';
      progresoCv.style.display = '';
      okCv.style.display = 'none';
      errorCv.style.display = 'none';
      cerrarCv.style.display = 'none';
      barraCv.style.width = '0%';
      pasoCv.textContent = 'Iniciando sesión en Marangatú…';
      estadoCv.textContent = '';
      detalleCv.open = false;
      logCv.textContent = '';
    }

    document.querySelectorAll('[data-abrir-importacion]').forEach((boton) => {
      boton.addEventListener('click', () => {
        cvJobActual = null;
        dialogCv.showModal();
        if (boton.dataset.job) {
          // Retoma un job que ya estaba corriendo.
          mostrarProgreso();
          inicioCvMs = null;
          cvJobActual = boton.dataset.job;
          pollearCv(boton.dataset.job);
          return;
        }
        document.getElementById('cvImputar').checked = true;
        introCv.style.display = '';
        progresoCv.style.display = 'none';
      });
    });
    document.getElementById('btnCerrarComprobantesVirtuales').addEventListener('click', () => location.reload());

    // Último paso que informó el comando en el log: "[1/4] Descargando compras..."
    function pasoDelLog(log) {
      const lineas = [...log.matchAll(/^\[(\d+)\/(\d+)\] (.+)$/gm)];
      if (!lineas.length) return { hechos: 0, total: 4, texto: 'Iniciando sesión en Marangatú…' };
      const [, hechos, total, texto] = lineas[lineas.length - 1];
      return { hechos: Number(hechos), total: Number(total) || 4, texto };
    }

    function terminarCv(ok, mensaje) {
      barraCv.style.width = '100%';
      pasoCv.textContent = ok ? 'Importación terminada' : 'Terminó con errores';
      estadoCv.textContent = '';
      const caja = ok ? okCv : errorCv;
      caja.style.display = '';
      caja.textContent = (ok ? '✅ ' : '❌ ') + mensaje;
      if (!ok) detalleCv.open = true;
      cerrarCv.style.display = '';
    }

    async function pollearCv(jobId) {
      if (jobId !== cvJobActual || !dialogCv.open) return;
      let estado;
      try {
        const r = await fetch(`${urlCv}/estado/${jobId}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        estado = await r.json();
      } catch (err) {
        setTimeout(() => pollearCv(jobId), 4000);
        return;
      }
      if (!estado.ok) { terminarCv(false, estado.error || 'No se pudo leer el estado.'); return; }

      const log = estado.log || '';
      const abajo = logCv.scrollTop + logCv.clientHeight >= logCv.scrollHeight - 10;
      logCv.textContent = log || '(todavía sin salida)';
      if (abajo) logCv.scrollTop = logCv.scrollHeight;

      if (estado.terminado) {
        const lineasError = log.split('\n').filter((l) => l.includes('ERROR') || l.includes('EXCEPCIÓN'));
        terminarCv(estado.exit_code === 0, estado.exit_code === 0
          ? 'Todos los pasos terminaron bien.'
          : (lineasError.length ? lineasError.join(' / ') : 'Algún paso falló: revisá el detalle.'));
        return;
      }

      const { hechos, total, texto } = pasoDelLog(log);
      // Cada paso cuenta entero al terminar; medio paso mientras corre,
      // para que la barra no quede quieta durante los minutos de login.
      barraCv.style.width = Math.round(((hechos + 0.5) / total) * 100) + '%';
      pasoCv.textContent = `Paso ${Math.min(hechos + 1, total)} de ${total}: ${texto}`;
      const transcurrido = inicioCvMs ? Math.round((Date.now() - inicioCvMs) / 1000) : null;
      estadoCv.textContent = (transcurrido !== null ? `${Math.floor(transcurrido / 60)}:${String(transcurrido % 60).padStart(2, '0')} transcurridos. ` : '')
        + 'Cada paso tarda uno o dos minutos. Podés cerrar esta ventana: la importación sigue en el servidor.';
      setTimeout(() => pollearCv(jobId), 4000);
    }

    document.getElementById('btnIniciarComprobantesVirtuales').addEventListener('click', async () => {
      mostrarProgreso();
      inicioCvMs = Date.now();
      try {
        const r = await fetch(`${urlCv}/iniciar`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            '<?= esc(csrf_header()) ?>': csrfActual,
          },
          body: JSON.stringify({ imputar: document.getElementById('cvImputar').checked }),
        });
        const res = await r.json();
        actualizarCsrf(res.csrf_token);
        if (!res.ok) { terminarCv(false, res.error || 'No se pudo iniciar.'); return; }
        cvJobActual = res.job_id;
        pollearCv(res.job_id);
      } catch (err) {
        terminarCv(false, 'Error de red iniciando la importación.');
      }
    });
  }
})();
</script>
<?= $this->endSection() ?>
