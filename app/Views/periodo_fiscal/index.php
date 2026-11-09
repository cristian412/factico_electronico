<?php
$this->extend('layout/shell');

$fechaPeriodo = DateTime::createFromFormat('Y-m-d', $periodo . '-01');
$periodoAnterior = $fechaPeriodo ? (clone $fechaPeriodo)->modify('-1 month')->format('Y-m') : $periodo;
$periodoSiguiente = $fechaPeriodo ? (clone $fechaPeriodo)->modify('+1 month')->format('Y-m') : $periodo;
$urlPeriodo = static fn (string $p) => site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $p);
?>

<?= $this->section('content') ?>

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
    <button type="button" class="btn btn-primary" id="btnAbrirMarangatu">Importar Marangatú</button>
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
      </tbody>
    </table>
  </div>
  <?php $netoIva = $resumenIva['neto_iva']; ?>
  <div style="padding:14px 22px 18px">
    <?php if ($netoIva > 0): ?>
      <div class="alert alert-error" style="margin:0">
        <b>IVA a favor del Fisco: Gs. <?= number_format($netoIva, 0, ',', '.') ?></b> — es lo que hay que pagar en la declaración de este período (IVA 10% + IVA 5%, Ventas menos Compras).
      </div>
    <?php elseif ($netoIva < 0): ?>
      <div class="alert alert-success" style="margin:0">
        <b>IVA a favor del Contribuyente: Gs. <?= number_format(abs($netoIva), 0, ',', '.') ?></b> — saldo a favor para el período (IVA 10% + IVA 5%, Ventas menos Compras).
      </div>
    <?php else: ?>
      <div class="alert" style="margin:0;background:var(--paper-100)">
        <b>IVA del período: Gs. 0</b> — ni a favor del Fisco ni del Contribuyente.
      </div>
    <?php endif; ?>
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
      ['fecha_emision' => 'Fecha', 'razon_social' => 'Contraparte', 'numero_comprobante' => 'Comprobante', 'gravado_10_fmt' => 'Gravado 10%', 'gravado_5_fmt' => 'Gravado 5%', 'total_fmt' => 'Total', 'origen' => 'Origen'],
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
  <div id="pdfFormWrap" style="padding:20px">
    <form id="formPdf" action="<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/pdf') ?>" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <h3 style="margin-top:0">Subir PDF de comprobantes</h3>
      <p class="hint">Todos los comprobantes del PDF deben ser de esta empresa, el mismo libro y este período (<?= esc($periodo) ?>). Se procesa 1 página = 1 comprobante.</p>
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
  </div>
  <!-- estado de procesamiento en vivo (pedido explícito: un PDF de muchas
       páginas son varias llamadas reales a IA en serie, no dejar al
       usuario esperando sin ninguna información) -->
  <div id="pdfProgressWrap" style="padding:20px;display:none">
    <h3 style="margin-top:0">Procesando comprobantes</h3>
    <p class="hint" id="pdfProgressTexto">Subiendo el PDF...</p>
    <div style="background:var(--paper-100);border-radius:999px;height:10px;overflow:hidden;margin:14px 0">
      <div id="pdfProgressBar" style="background:var(--accent);height:100%;width:0%;transition:width .2s ease"></div>
    </div>
    <style>
      /* Fase de "subiendo y dividiendo": no hay % real posible (es una
         sola request al servidor, ver el JS más abajo), así que en vez
         de dejar la barra clavada en 0% (parece trabada, sobre todo
         ahora que dividir un PDF de varias páginas puede tardar medio
         minuto) se anima una franja en movimiento. */
      #pdfProgressBar.is-indeterminate {
        width: 100% !important;
        background-image: linear-gradient(90deg, var(--accent) 0%, var(--accent) 40%, rgba(255,255,255,.6) 50%, var(--accent) 60%, var(--accent) 100%);
        background-size: 220% 100%;
        animation: pdfProgressSlide 1.15s linear infinite;
      }
      @keyframes pdfProgressSlide {
        from { background-position: 220% 0; }
        to   { background-position: -220% 0; }
      }
    </style>
    <p class="hint" id="pdfProgressAviso" style="color:var(--ink-400)">No cierres esta ventana hasta que termine.</p>
    <div id="pdfResumenFinal" class="alert alert-success" style="display:none;margin-top:14px"></div>
    <div style="margin-top:16px;display:flex;justify-content:flex-end">
      <button type="button" class="btn btn-primary" id="btnPdfListo" style="display:none">Ver resultados</button>
    </div>
  </div>
</dialog>

<!-- ============ modal: importar Marangatú ============ -->
<dialog id="dialogMarangatu" style="border:none;border-radius:10px;padding:0;max-width:420px;width:90%">
  <form action="<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/marangatu') ?>" method="post" enctype="multipart/form-data" style="padding:20px">
    <?= csrf_field() ?>
    <h3 style="margin-top:0">Importar planilla de Marangatú</h3>
    <p class="hint">El "Detalle de Comprobantes Registrados" (.xlsx) que se descarga de Marangatú para esta empresa y período.</p>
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

  const dialogPdf       = document.getElementById('dialogPdf');
  const pdfFormWrap     = document.getElementById('pdfFormWrap');
  const pdfProgressWrap = document.getElementById('pdfProgressWrap');
  const pdfProgressTexto = document.getElementById('pdfProgressTexto');
  const pdfProgressBar  = document.getElementById('pdfProgressBar');
  const pdfProgressAviso = document.getElementById('pdfProgressAviso');
  const pdfResumenFinal = document.getElementById('pdfResumenFinal');
  const btnPdfListo     = document.getElementById('btnPdfListo');
  const formPdf         = document.getElementById('formPdf');
  const csrfInputGlobal = document.querySelector('input[name="<?= esc(csrf_token()) ?>"]');

  document.getElementById('btnAbrirPdf').addEventListener('click', () => {
    // por si quedó a mitad de una carga anterior — siempre arranca en el formulario
    formPdf.reset();
    pdfFormWrap.style.display = '';
    pdfProgressWrap.style.display = 'none';
    dialogPdf.showModal();
  });
  document.getElementById('btnAbrirMarangatu').addEventListener('click', () => document.getElementById('dialogMarangatu').showModal());
  document.getElementById('btnAbrirDocumento').addEventListener('click', () => document.getElementById('dialogDocumento').showModal());

  document.querySelectorAll('[data-cerrar-dialog]').forEach((btn) => {
    btn.addEventListener('click', () => document.getElementById(btn.dataset.cerrarDialog).close());
  });

  // ---------- Subir PDF: sube y parte el PDF rápido (crearLote, sin IA
  // todavía), y después procesa UNA página a la vez en orden — así se
  // puede mostrar el progreso real en vez de una sola request larga sin
  // ninguna información mientras corren varias llamadas a GPT-4o en serie.
  formPdf.addEventListener('submit', (e) => {
    e.preventDefault();

    const datos = new FormData(formPdf);
    const urlBase = '<?= site_url('empresas/' . $empresaActiva['id'] . '/periodo/' . $periodo . '/lote') ?>';

    pdfFormWrap.style.display = 'none';
    pdfProgressWrap.style.display = '';
    pdfProgressAviso.style.display = '';
    pdfResumenFinal.style.display = 'none';
    btnPdfListo.style.display = 'none';

    function terminarConError(mensaje) {
      pdfProgressBar.classList.remove('is-indeterminate');
      pdfProgressTexto.textContent = '❌ ' + mensaje;
      pdfProgressAviso.style.display = 'none';
      btnPdfListo.style.display = '';
      btnPdfListo.textContent = 'Cerrar';
    }

    // el filtro CSRF regenera el token en CADA request válida — con el
    // form normal alcanza con pisar el hidden <input> (ver actualizarCsrf()
    // en cargar.php), pero acá no hay hidden input por request: se seguía
    // usando el valor viejo del token para la 2ª página en adelante y
    // todo reventaba con 403 "The action you requested is not allowed".
    // Por eso se trackea en esta variable, no en el DOM.
    let csrfActual = csrfInputGlobal ? csrfInputGlobal.value : '';

    // "Subiendo PDF..." y "Separando PDF..." son la MISMA request al
    // servidor (subirPdf() sube el archivo y lo divide en una sola
    // llamada) — pero con XMLHttpRequest el navegador sí nos avisa
    // cuándo terminaron de viajar los bytes del archivo (xhr.upload
    // 'load'), que es el momento real en que termina "subir" y arranca
    // "separar" del lado del servidor. Con fetch() no hay ese evento.
    pdfProgressTexto.textContent = 'Subiendo PDF...';
    pdfProgressBar.classList.add('is-indeterminate');

    const subidaPdf = new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      xhr.open('POST', formPdf.action);
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

      xhr.upload.addEventListener('progress', (ev) => {
        if (ev.lengthComputable) {
          pdfProgressBar.classList.remove('is-indeterminate');
          pdfProgressBar.style.width = Math.round((ev.loaded / ev.total) * 100) + '%';
          pdfProgressTexto.textContent = `Subiendo PDF... ${Math.round((ev.loaded / ev.total) * 100)}%`;
        }
      });
      xhr.upload.addEventListener('load', () => {
        // el archivo ya viajó entero; lo que sigue (guardarlo + partirlo
        // en imágenes) es trabajo del servidor, sin % posible de saber.
        pdfProgressTexto.textContent = 'Separando PDF...';
        pdfProgressBar.classList.add('is-indeterminate');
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

    subidaPdf
      .then(async (res) => {
        if (res.csrf_token) csrfActual = res.csrf_token;

        if (! res.ok) {
          terminarConError(res.error || 'No se pudo procesar el PDF.');
          return;
        }

        pdfProgressBar.classList.remove('is-indeterminate');
        pdfProgressTexto.textContent = 'Procesando PDF...';
        pdfProgressBar.style.width = '0%';

        const total = res.total_paginas;
        const resumen = { buena: 0, mediocre: 0, mala: 0, error: 0 };

        for (let i = 0; i < res.paginas.length; i++) {
          const pagina = res.paginas[i];
          pdfProgressTexto.textContent = `Procesando ${i + 1} de ${total}`;
          pdfProgressBar.style.width = Math.round((i / total) * 100) + '%';

          try {
            const r2 = await fetch(urlBase + '/' + res.lote_id + '/pagina/' + pagina.id, {
              method: 'POST',
              headers: {
                'X-Requested-With': 'XMLHttpRequest',
                '<?= esc(csrf_header()) ?>': csrfActual,
              },
            });
            const pageRes = await r2.json();
            if (pageRes.csrf_token) csrfActual = pageRes.csrf_token;

            if (pageRes.ok && pageRes.estado === 'listo' && pageRes.calidad_lectura) {
              resumen[pageRes.calidad_lectura] = (resumen[pageRes.calidad_lectura] || 0) + 1;
            } else {
              resumen.error++;
            }
          } catch (err) {
            resumen.error++;
          }

          pdfProgressBar.style.width = Math.round(((i + 1) / total) * 100) + '%';
        }

        pdfProgressTexto.textContent = 'Resultados';
        pdfProgressAviso.style.display = 'none';
        pdfResumenFinal.style.display = '';
        pdfResumenFinal.textContent = `${total} comprobante(s) procesado(s): ${resumen.buena} buena lectura, ${resumen.mediocre} mediocre, ${resumen.mala} mala` + (resumen.error ? `, ${resumen.error} con error` : '') + '.';
        btnPdfListo.style.display = '';
        btnPdfListo.textContent = 'Ver resultados';
      })
      .catch(() => terminarConError('Error de conexión.'));
  });

  btnPdfListo.addEventListener('click', () => location.reload());

  // "eliminar definitivamente" (punto 3 del pedido) — reusa la ruta ya
  // existente de ComprobantesController::eliminar() (soft delete, mismo
  // criterio que el resto del sistema) vía fetch, no navegación, para
  // quedarse en el hub en vez de saltar al listado general de comprobantes.
  const csrfInput = document.querySelector('input[name="<?= esc(csrf_token()) ?>"]');
  document.querySelectorAll('.btn-eliminar-rechazado').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (! confirm('¿Eliminar definitivamente este comprobante? No se puede deshacer desde acá.')) return;

      fetch(btn.dataset.url, {
        method: 'POST',
        headers: {
          '<?= esc(csrf_header()) ?>': csrfInput ? csrfInput.value : '',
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
          '<?= esc(csrf_header()) ?>': csrfInput ? csrfInput.value : '',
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
})();
</script>
<?= $this->endSection() ?>
