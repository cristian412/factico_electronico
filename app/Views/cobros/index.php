<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1><?= esc($titulo) ?></h1></div>
  <a href="<?= site_url($ruta . '/nuevo') ?>" class="btn btn-primary">
    <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 4v12M4 10h12"/></svg>
    Nuevo
  </a>
</div>

<div class="card">
  <?php if (empty($filas)): ?>
    <div class="empty-note"><b>Todavía no hay nada acá</b>Los cobros que cargues van a aparecer en esta lista.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tabla-scaffold">
        <thead>
          <tr>
            <?php foreach ($columnas as $label): ?>
              <th><?= esc($label) ?></th>
            <?php endforeach; ?>
            <th>Factura electrónica</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($filas as $fila): ?>
            <tr>
              <?php foreach (array_keys($columnas) as $campo): ?>
                <td><?= esc((string) ($fila[$campo] ?? '')) ?></td>
              <?php endforeach; ?>
              <td>
                <?php if (! empty($fila['factura_emitida_en'])): ?>
                  <span class="badge badge-ok" title="CDC: <?= esc($fila['cdc'] ?? '') ?>">Emitida</span>
                <?php else: ?>
                  <?php if (! empty($fila['factura_error'])): ?>
                    <span class="badge badge-danger" title="<?= esc($fila['factura_error']) ?>">Error</span>
                  <?php endif; ?>
                  <form action="<?= site_url($ruta . '/' . $fila['id'] . '/emitir-factura') ?>" class="form-emitir-factura" style="display:inline" data-empresa="<?= esc($fila['empresa'] ?? '') ?>" data-monto="<?= esc((string) ($fila['monto'] ?? '')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="empresa_id" value="<?= esc($_GET['empresa_id'] ?? '') ?>">
                    <button type="button" class="btn btn-ghost btn-sm btn-emitir-factura"><?= ! empty($fila['factura_error']) ? 'Reintentar' : 'Emitir factura' ?></button>
                  </form>
                <?php endif; ?>
              </td>
              <td><a class="btn btn-ghost btn-sm" href="<?= site_url($ruta . '/' . $fila['id'] . '/editar') ?>">Editar</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- ============ modal: Emitir factura electrónica (confirmación + progreso) ============ -->
<dialog id="dialogEmitirFactura" style="border:none;border-radius:10px;padding:0;max-width:460px;width:90%">
  <div style="padding:20px">
    <h3 style="margin-top:0">Emitir factura electrónica</h3>

    <div id="emitirFacturaIntro">
      <p class="hint">
        Esto emite ante la DNIT una Factura Electrónica <b>real</b> para
        <b id="emitirFacturaEmpresa"></b> por <b id="emitirFacturaMonto"></b>. No se puede deshacer.
      </p>
      <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end">
        <button type="button" class="btn btn-ghost" data-cerrar-dialog="dialogEmitirFactura">Cancelar</button>
        <button type="button" class="btn btn-primary" id="btnConfirmarEmitirFactura">Emitir</button>
      </div>
    </div>

    <div id="emitirFacturaProgresoWrap" style="display:none">
      <p class="hint" id="emitirFacturaPaso">Iniciando…</p>
      <div style="background:var(--paper-100);border-radius:999px;height:10px;overflow:hidden;margin:14px 0">
        <div id="emitirFacturaBarra" style="background:var(--accent);height:100%;width:0%;transition:width .4s ease"></div>
      </div>
      <p class="hint" style="color:var(--ink-400)">No cierres ni recargues esta pestaña.</p>
    </div>

    <div id="emitirFacturaResultadoWrap" style="display:none;text-align:center">
      <div id="emitirFacturaIcono" style="font-size:40px;line-height:1;font-weight:700"></div>
      <p id="emitirFacturaMensaje" style="font-weight:600;margin:14px 0 4px"></p>
      <div id="emitirFacturaCdcWrap" style="display:none;margin:10px 0">
        <code id="emitirFacturaCdc" style="display:block;word-break:break-all;background:var(--paper-100);border-radius:var(--radius-s);padding:8px 10px;font-size:12.5px"></code>
        <button type="button" class="btn btn-ghost btn-sm" id="btnCopiarCdc" style="margin-top:8px">Copiar CDC</button>
      </div>
      <p id="emitirFacturaEmailEstado" class="hint" style="display:none"></p>
      <div id="emitirFacturaWhatsappWrap" style="display:none;margin-top:8px;gap:8px;justify-content:center;flex-wrap:wrap">
        <a href="#" target="_blank" rel="noopener" download class="btn btn-ghost btn-sm" id="btnDescargarPdf">Descargar PDF</a>
        <button type="button" class="btn btn-ghost btn-sm" id="btnCopiarWhatsapp">Copiar mensaje para WhatsApp</button>
      </div>
      <div style="margin-top:16px;display:flex;gap:8px;justify-content:center">
        <button type="button" class="btn btn-primary" id="btnCerrarResultadoEmision">Cerrar</button>
      </div>
    </div>
  </div>
</dialog>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  // Mismo orden de pasos que reporta el microservicio ekuatia-emisor-v2
  // (ver ESTADO/set_estado en su app.py) -- se usa solo para calcular
  // "paso X de N" en la barra de progreso, el texto real sigue viniendo
  // tal cual del servicio.
  var PASOS = [
    "Iniciando...",
    "Iniciando sesión en e-Kuatia'i...",
    'Generando el documento electrónico...',
    'Firmando electrónicamente (Servicios de Identidad + PIN remoto)...',
    'Guardando el documento firmado...',
  ];

  var dialog       = document.getElementById('dialogEmitirFactura');
  var intro        = document.getElementById('emitirFacturaIntro');
  var progresoWrap = document.getElementById('emitirFacturaProgresoWrap');
  var resultadoWrap = document.getElementById('emitirFacturaResultadoWrap');
  var empresaEl    = document.getElementById('emitirFacturaEmpresa');
  var montoEl      = document.getElementById('emitirFacturaMonto');
  var pasoEl       = document.getElementById('emitirFacturaPaso');
  var barra        = document.getElementById('emitirFacturaBarra');
  var iconoEl      = document.getElementById('emitirFacturaIcono');
  var mensajeEl    = document.getElementById('emitirFacturaMensaje');
  var cdcWrap      = document.getElementById('emitirFacturaCdcWrap');
  var cdcEl        = document.getElementById('emitirFacturaCdc');
  var emailEstadoEl = document.getElementById('emitirFacturaEmailEstado');
  var whatsappWrap = document.getElementById('emitirFacturaWhatsappWrap');
  var btnConfirmar = document.getElementById('btnConfirmarEmitirFactura');
  var btnCerrar    = document.getElementById('btnCerrarResultadoEmision');
  var btnCopiar    = document.getElementById('btnCopiarCdc');
  var btnCopiarWhatsapp = document.getElementById('btnCopiarWhatsapp');
  var btnDescargarPdf = document.getElementById('btnDescargarPdf');
  var estadoUrl    = '<?= site_url($ruta . '/estado-emision') ?>';
  var textoWhatsappActual = '';

  var formActivo = null;

  function mostrarPaso(texto) {
    pasoEl.textContent = texto;
    var idx = PASOS.indexOf(texto);
    var pct = idx >= 0 ? Math.round(((idx + 1) / PASOS.length) * 100) : 0;
    barra.style.width = pct + '%';
  }

  function mostrarResultado(ok, mensaje, cdc, email, whatsapp) {
    progresoWrap.style.display = 'none';
    resultadoWrap.style.display = '';
    iconoEl.textContent = ok ? '✓' : '✕';
    iconoEl.style.color = ok ? 'var(--ok-600)' : 'var(--danger-600)';
    if (cdc) {
      // El mensaje del backend ya incluye "CDC: ..." al final -- se separa
      // para no repetirlo, ya que el CDC se muestra aparte en su propia caja.
      mensajeEl.textContent = mensaje.replace(/\s*CDC:\s*\S+\s*$/i, '').trim() || 'Factura electrónica emitida.';
      cdcWrap.style.display = '';
      cdcEl.textContent = 'CDC: ' + cdc;
    } else {
      mensajeEl.textContent = mensaje;
      cdcWrap.style.display = 'none';
    }

    if (email && email.intentado) {
      emailEstadoEl.style.display = '';
      emailEstadoEl.textContent = email.ok
        ? 'Se envió por email a ' + email.destinatario + '.'
        : 'No se pudo enviar el email a ' + email.destinatario + '.';
    } else if (email && email.motivo) {
      emailEstadoEl.style.display = '';
      emailEstadoEl.textContent = 'No se envió por email: ' + email.motivo;
    } else {
      emailEstadoEl.style.display = 'none';
    }

    if (whatsapp && whatsapp.texto) {
      textoWhatsappActual = whatsapp.texto;
      btnDescargarPdf.href = whatsapp.link;
      whatsappWrap.style.display = 'flex';
    } else {
      textoWhatsappActual = '';
      whatsappWrap.style.display = 'none';
    }
  }

  document.querySelectorAll('.btn-emitir-factura').forEach(function (boton) {
    boton.addEventListener('click', function () {
      formActivo = boton.closest('form');
      intro.style.display = '';
      progresoWrap.style.display = 'none';
      resultadoWrap.style.display = 'none';
      emailEstadoEl.style.display = 'none';
      whatsappWrap.style.display = 'none';
      empresaEl.textContent = formActivo.dataset.empresa || '';
      montoEl.textContent = formActivo.dataset.monto || '';
      dialog.showModal();
    });
  });

  document.querySelectorAll('[data-cerrar-dialog]').forEach(function (boton) {
    boton.addEventListener('click', function () {
      document.getElementById(boton.dataset.cerrarDialog).close();
    });
  });

  // No dejar cerrar con Escape ni clic afuera mientras hay una emision
  // real en curso (progresoWrap visible) -- el pedido sigue igual en el
  // servidor aunque se cierre el dialog, pero asi evitamos que alguien
  // pierda de vista el resultado por error.
  dialog.addEventListener('cancel', function (ev) {
    if (progresoWrap.style.display !== 'none') ev.preventDefault();
  });

  btnCerrar.addEventListener('click', function () {
    dialog.close();
    window.location.reload();
  });

  btnCopiar.addEventListener('click', function () {
    var texto = cdcEl.textContent.replace(/^CDC:\s*/, '');
    navigator.clipboard.writeText(texto).then(function () {
      btnCopiar.textContent = 'Copiado';
      setTimeout(function () { btnCopiar.textContent = 'Copiar CDC'; }, 1500);
    });
  });

  btnCopiarWhatsapp.addEventListener('click', function () {
    navigator.clipboard.writeText(textoWhatsappActual).then(function () {
      btnCopiarWhatsapp.textContent = 'Copiado';
      setTimeout(function () { btnCopiarWhatsapp.textContent = 'Copiar mensaje para WhatsApp'; }, 1500);
    });
  });

  btnConfirmar.addEventListener('click', function () {
    if (!formActivo) return;
    var form = formActivo;

    intro.style.display = 'none';
    resultadoWrap.style.display = 'none';
    progresoWrap.style.display = '';
    mostrarPaso(PASOS[0]);

    var encuesta = setInterval(function () {
      fetch(estadoUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data && data.paso && data.paso !== 'inactivo') {
            mostrarPaso(data.paso);
          }
        })
        .catch(function () {});
    }, 1500);

    fetch(form.action, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: new FormData(form),
    })
      .then(function (resp) { return resp.json(); })
      .then(function (data) {
        clearInterval(encuesta);
        barra.style.width = '100%';
        mostrarResultado(!!data.ok, data.mensaje || (data.ok ? 'Factura emitida.' : 'No se pudo emitir la factura.'), data.cdc, data.email, data.whatsapp);
      })
      .catch(function () {
        clearInterval(encuesta);
        mostrarResultado(false, 'No se pudo contactar al servicio de emisión. Intentá de nuevo.');
      });
  });
})();
</script>
<?= $this->endSection() ?>
