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
    <p><?= esc($empresaActiva['razon_social']) ?></p>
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
      <thead><tr><th>Libro</th><th class="num">Gravado 10%</th><th class="num">IVA 10%</th><th class="num">Gravado 5%</th><th class="num">IVA 5%</th><th class="num">Exento</th></tr></thead>
      <tbody>
        <?php foreach (['compras' => 'Compras', 'ventas' => 'Ventas'] as $libro => $etiqueta): $r = $resumenIva[$libro]; ?>
          <tr>
            <td class="strong"><?= $etiqueta ?></td>
            <td class="num"><?= number_format($r['gravado_10'], 0, ',', '.') ?></td>
            <td class="num"><?= number_format($r['iva_10'], 0, ',', '.') ?></td>
            <td class="num"><?= number_format($r['gravado_5'], 0, ',', '.') ?></td>
            <td class="num"><?= number_format($r['iva_5'], 0, ',', '.') ?></td>
            <td class="num"><?= number_format($r['exento'], 0, ',', '.') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card" style="margin-bottom:20px">
  <div class="card-head"><h3>Pendientes de verificación</h3><span class="tag"><?= count($pendientes) ?></span></div>
  <?= scaffold_tabla(
      ['fecha_emision' => 'Fecha', 'razon_social' => 'Contraparte', 'numero_comprobante' => 'Comprobante', 'total_fmt' => 'Total', 'calidad_lectura' => 'Lectura'],
      array_map(static fn ($f) => array_merge($f, ['calidad_lectura' => ucfirst((string) $f['calidad_lectura'])]), $pendientes),
      static fn ($f) => site_url('comprobantes/' . $f['id'] . '/editar?lista=pendiente&periodo=' . $periodo),
      true
  ) ?>
</div>

<div class="card" style="margin-bottom:20px" id="tabla-aprobados">
  <div class="card-head"><h3>Aprobados</h3><span class="tag"><?= count($aprobados) ?></span></div>
  <?= scaffold_tabla(
      ['fecha_emision' => 'Fecha', 'razon_social' => 'Contraparte', 'numero_comprobante' => 'Comprobante', 'total_fmt' => 'Total', 'origen' => 'Origen'],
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
    pdfProgressTexto.textContent = 'Subiendo y dividiendo el PDF...';
    pdfProgressBar.style.width = '0%';
    pdfProgressAviso.style.display = '';
    pdfResumenFinal.style.display = 'none';
    btnPdfListo.style.display = 'none';

    function terminarConError(mensaje) {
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

    fetch(formPdf.action, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: datos,
    })
      .then((r) => r.json())
      .then(async (res) => {
        if (res.csrf_token) csrfActual = res.csrf_token;

        if (! res.ok) {
          terminarConError(res.error || 'No se pudo procesar el PDF.');
          return;
        }

        const total = res.total_paginas;
        const resumen = { buena: 0, mediocre: 0, mala: 0, error: 0 };

        for (let i = 0; i < res.paginas.length; i++) {
          const pagina = res.paginas[i];
          pdfProgressTexto.textContent = `Procesando comprobante ${i + 1} de ${total}... (IA leyendo la imagen)`;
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

        pdfProgressTexto.textContent = '✅ Listo';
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
})();
</script>
<?= $this->endSection() ?>
