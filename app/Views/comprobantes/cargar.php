<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<?php if (! $modoRapido) : ?>
  <div class="page-head">
    <div><h1><?= esc($titulo) ?></h1></div>
  </div>
<?php endif; ?>

<form id="form-comprobante" action="<?= esc($accion) ?>" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <?php if ($modoRapido) : ?>
    <input type="hidden" id="campo_empresa_id" name="empresa_id" value="<?= esc($valores['empresa_id'], 'attr') ?>">
  <?php endif; ?>
  <div class="carga-grid <?= $modoRapido ? 'carga-grid-sin-titulo' : '' ?>">

    <!-- ============ FOTO ============ -->
    <div class="foto-panel">
      <div class="foto-toolbar">
        <button type="button" class="btn btn-ghost btn-sm" id="btnElegirFoto">Elegir foto</button>
        <button type="button" class="btn btn-ghost btn-sm" id="btnZoom" disabled>Zoom</button>
        <button type="button" class="btn btn-primary btn-sm" id="btnOcr" disabled>✨ Aplicar OCR</button>
      </div>
      <input type="file" id="campo_foto" name="foto" accept="image/*" style="display:none">

      <div id="fotoViewport" class="foto-viewport" <?= $fotoUrl ? '' : 'hidden' ?>>
        <img id="fotoPreview" src="<?= esc($fotoUrl ?? '', 'attr') ?>" alt="Foto del comprobante">
      </div>
      <div id="fotoPlaceholder" class="foto-placeholder" <?= $fotoUrl ? 'hidden' : '' ?>>
        <span>Arrastrá una foto acá o hacé clic para elegir</span>
        <span style="font-size:11px">JPG, PNG o WEBP</span>
      </div>

      <div class="foto-sliders">
        <div class="range-row">
          <label for="rangoContraste" style="font-size:12px;color:var(--ink-500);min-width:60px">Contraste</label>
          <input type="range" id="rangoContraste" min="0.5" max="2" step="0.01" value="1">
        </div>
        <div class="range-row" style="margin-top:8px">
          <label for="rangoBrillo" style="font-size:12px;color:var(--ink-500);min-width:60px">Brillo</label>
          <input type="range" id="rangoBrillo" min="0.5" max="2" step="0.01" value="1">
        </div>
      </div>

      <div id="ocrEstado" style="margin-top:10px;font-size:12.5px;color:var(--ink-400)"></div>
    </div>

    <!-- ============ FORMULARIO ============ -->
    <div class="carga-form-card">
      <div id="alertaCarga"></div>

      <?php if ($modoRapido) : ?>
        <!-- contexto del lote: se elige una vez y NO se limpia entre un comprobante y el siguiente.
             La empresa ya no se elige acá — es el "entorno" desde el que se entró a esta pantalla. -->
        <div class="carga-contexto">
          <div class="carga-empresa-activa">
            <span class="eyebrow">Empresa</span>
            <b><?= esc($empresaActiva['razon_social']) ?></b>
          </div>
          <?= scaffold_campos($camposContexto, $valores) ?>
        </div>

        <div class="carga-entrada">
          <div class="total-preview">
            <span style="font-size:12.5px;font-weight:600;color:var(--ink-700)">Total (gravado 10 + 5 + exento)</span>
            <span class="monto" id="totalPreview">0</span>
          </div>
          <div class="field-grid">
            <?= scaffold_campos($camposEntrada, $valores) ?>
          </div>
        </div>
      <?php else : ?>
        <div class="carga-entrada">
          <div class="total-preview">
            <span style="font-size:12.5px;font-weight:600;color:var(--ink-700)">Total (gravado 10 + 5 + exento)</span>
            <span class="monto" id="totalPreview">0</span>
          </div>
          <div class="field-grid">
            <?= scaffold_campos($campos, $valores) ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="form-actions">
        <a href="<?= site_url('comprobantes') ?>" class="btn btn-ghost">Cancelar</a>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </div>

  </div>
</form>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  const modoRapido     = <?= $modoRapido ? 'true' : 'false' ?>;
  const ordenEntrada    = <?= $modoRapido ? json_encode($ordenEntrada) : '[]' ?>;
  // defaults de la ficha de la empresa (checkboxes Afecta IVA/IRE/IRP/
  // Moneda extranjera/No imputa + forma de pago + cuentas de imputación
  // por balde) — limpiarEntrada() los vuelve a aplicar en CADA
  // comprobante nuevo, no solo en la primera carga de la página, si no
  // cada comprobante siguiente perdía el default.
  const defaultsCheckbox = <?= $modoRapido ? json_encode([
      'afecta_iva'        => (bool) ($valores['afecta_iva'] ?? false),
      'afecta_ire'        => (bool) ($valores['afecta_ire'] ?? false),
      'afecta_irp'        => (bool) ($valores['afecta_irp'] ?? false),
      'moneda_extranjera' => (bool) ($valores['moneda_extranjera'] ?? false),
      'no_imputa'         => (bool) ($valores['no_imputa'] ?? false),
  ]) : '{}' ?>;
  const defaultsSelect = <?= $modoRapido ? json_encode([
      'forma_pago_id'     => $valores['forma_pago_id'] ?: '',
      'cuenta_grav_10_id' => $valores['cuenta_grav_10_id'] ?: '',
      'cuenta_grav_5_id'  => $valores['cuenta_grav_5_id'] ?: '',
      'cuenta_exenta_id'  => $valores['cuenta_exenta_id'] ?: '',
  ]) : '{}' ?>;
  const form            = document.getElementById('form-comprobante');
  const $ = (id) => document.getElementById('campo_' + id);
  const fotoInput      = document.getElementById('campo_foto');
  const btnElegirFoto   = document.getElementById('btnElegirFoto');
  const btnZoom         = document.getElementById('btnZoom');
  const btnOcr          = document.getElementById('btnOcr');
  const fotoViewport    = document.getElementById('fotoViewport');
  const fotoPreview     = document.getElementById('fotoPreview');
  const fotoPlaceholder = document.getElementById('fotoPlaceholder');
  const ocrEstado       = document.getElementById('ocrEstado');
  const alertaCarga     = document.getElementById('alertaCarga');

  // El token CSRF va en un hidden <input> (csrf_field(), arriba en el
  // <form>), no en la cookie — la cookie es HttpOnly a propósito, no la
  // puede leer JS. Cada respuesta AJAX trae un token nuevo (el filtro
  // CSRF regenera el hash en cada request válida) — si no lo pisamos
  // acá, la siguiente request (otro OCR, o el submit) queda con un
  // token viejo y falla con 403.
  const csrfInput = document.querySelector('input[name="<?= esc(csrf_token()) ?>"]');
  function csrfValue() { return csrfInput ? csrfInput.value : ''; }
  function actualizarCsrf(nuevoToken) { if (csrfInput && nuevoToken) csrfInput.value = nuevoToken; }

  function badgeJunto(nombreCampo) {
    const label = document.querySelector('label[for="campo_' + nombreCampo + '"]');
    if (! label) return null;
    let badge = label.querySelector('.field-badge');
    if (! badge) {
      badge = document.createElement('span');
      badge.className = 'badge field-badge';
      label.appendChild(badge);
    }
    return badge;
  }

  function setBadge(nombreCampo, texto, tipo) {
    const badge = badgeJunto(nombreCampo);
    if (! badge) return;
    badge.textContent = texto;
    badge.className = 'badge field-badge badge-' + tipo;
  }

  // ---------- foto: elegir + preview + zoom + contraste/brillo ----------
  btnElegirFoto.addEventListener('click', () => fotoInput.click());
  fotoPlaceholder.addEventListener('click', () => fotoInput.click());

  function mostrarFoto(archivo) {
    fotoPreview.src = URL.createObjectURL(archivo);
    fotoViewport.hidden = false;
    fotoPlaceholder.hidden = true;
    btnZoom.disabled = false;
    btnOcr.disabled = false;
    ocrEstado.textContent = '';
  }

  function limpiarFoto() {
    fotoInput.value = '';
    fotoPreview.src = '';
    fotoViewport.hidden = true;
    fotoPlaceholder.hidden = false;
    fotoViewport.classList.remove('zoomed');
    btnZoom.disabled = true;
    btnOcr.disabled = true;
    ocrEstado.textContent = '';
  }

  fotoInput.addEventListener('change', () => {
    if (fotoInput.files[0]) mostrarFoto(fotoInput.files[0]);
  });

  // arrastrar y soltar una foto directo sobre el placeholder
  ['dragover', 'dragleave', 'drop'].forEach((evento) => {
    fotoPlaceholder.addEventListener(evento, (e) => e.preventDefault());
  });
  fotoPlaceholder.addEventListener('drop', (e) => {
    const archivo = e.dataTransfer.files[0];
    if (! archivo) return;
    fotoInput.files = e.dataTransfer.files;
    mostrarFoto(archivo);
  });

  btnZoom.addEventListener('click', () => fotoViewport.classList.toggle('zoomed'));

  function aplicarFiltro() {
    fotoPreview.style.filter = 'contrast(' + document.getElementById('rangoContraste').value + ') brightness(' + document.getElementById('rangoBrillo').value + ')';
  }
  document.getElementById('rangoContraste').addEventListener('input', aplicarFiltro);
  document.getElementById('rangoBrillo').addEventListener('input', aplicarFiltro);

  // ---------- Aplicar OCR ----------
  btnOcr.addEventListener('click', () => {
    const archivo = fotoInput.files[0];
    if (! archivo) return;

    btnOcr.disabled = true;
    ocrEstado.textContent = '🤖 Leyendo la factura con IA...';

    const datos = new FormData();
    datos.append('foto', archivo);

    fetch('<?= site_url('comprobantes/ocr') ?>', {
      method: 'POST',
      headers: { '<?= esc(csrf_header()) ?>': csrfValue(), 'X-Requested-With': 'XMLHttpRequest' },
      body: datos,
    })
      .then((r) => r.json())
      .then((campos) => {
        btnOcr.disabled = false;
        actualizarCsrf(campos.csrf_token);

        if (campos.error) {
          ocrEstado.textContent = '❌ ' + campos.error;
          return;
        }

        delete campos.csrf_token;
        for (const nombre in campos) {
          const el = $(nombre);
          if (el && campos[nombre] !== null && campos[nombre] !== undefined) {
            el.value = campos[nombre];
          }
        }

        calcularTotal();
        if ($('identificador')) $('identificador').dispatchEvent(new Event('blur'));
        if ($('fecha_emision')) $('fecha_emision').dispatchEvent(new Event('change'));

        // "al terminar de analizar con IA debe ir el foco directo a
        // RUC / CI" — así se sigue con Tab/Enter desde ahí sin tocar el mouse.
        if ($('identificador')) $('identificador').focus();

        ocrEstado.textContent = '✅ Campos completados — revisalos antes de guardar.';
      })
      .catch(() => {
        btnOcr.disabled = false;
        ocrEstado.textContent = '❌ Error de conexión al aplicar OCR.';
      });
  });

  // ---------- total en vivo ----------
  function calcularTotal() {
    const g10 = parseInt($('gravado_10') ? $('gravado_10').value : 0, 10) || 0;
    const g5  = parseInt($('gravado_5') ? $('gravado_5').value : 0, 10) || 0;
    const ex  = parseInt($('exento') ? $('exento').value : 0, 10) || 0;
    document.getElementById('totalPreview').textContent = (g10 + g5 + ex).toLocaleString('es-PY');
  }
  ['gravado_10', 'gravado_5', 'exento'].forEach((n) => {
    if ($(n)) $(n).addEventListener('input', calcularTotal);
  });
  calcularTotal();

  // ---------- cascada de montos: la mayoría de los comprobantes tienen
  // UN solo balde con plata — pedido explícito para no retipear el
  // mismo número 3 veces: tocar gravado_10 lo copia a gravado_5, y
  // tocar gravado_5 (a mano o por la cascada de arriba) lo copia a
  // exento. Si en realidad son montos distintos, se corrige el
  // siguiente campo después — solo pisa hacia ADELANTE, nunca hacia atrás. ----------
  if ($('gravado_10') && $('gravado_5')) {
    $('gravado_10').addEventListener('input', () => {
      $('gravado_5').value = $('gravado_10').value;
      $('gravado_5').dispatchEvent(new Event('input'));
    });
  }
  if ($('gravado_5') && $('exento')) {
    $('gravado_5').addEventListener('input', () => {
      $('exento').value = $('gravado_5').value;
      calcularTotal();
    });
  }

  // ---------- identificador: autocompleta razón social (historial propio, después padrón real) ----------
  if ($('identificador')) {
    $('identificador').addEventListener('blur', () => {
      const valor = $('identificador').value.trim();
      if (! valor) return;

      fetch('<?= site_url('comprobantes/consultar-identificador') ?>/' + encodeURIComponent(valor))
        .then((r) => r.json())
        .then((res) => {
          if (res.razon_social) {
            if ($('razon_social') && ! $('razon_social').value) $('razon_social').value = res.razon_social;
            setBadge('identificador', res.fuente === 'padron' ? 'RUC ✓ padrón' : 'RUC ✓ ya cargado', 'ok');
          } else {
            setBadge('identificador', 'No encontrado', 'neutral');
          }
        })
        .catch(() => setBadge('identificador', 'Error de consulta', 'danger'));
    });
  }

  // ---------- timbrado: valida contra la SET (compras) al perder foco el timbrado o el número ----------
  function validarTimbradoSet() {
    const timbrado = $('timbrado') ? $('timbrado').value.trim() : '';
    if (! timbrado) return;

    const qs = new URLSearchParams({
      identificador:      $('identificador') ? $('identificador').value : '',
      timbrado:           timbrado,
      numero_comprobante: $('numero_comprobante') ? $('numero_comprobante').value.trim() : '',
      fecha_emision:      $('fecha_emision') ? $('fecha_emision').value : '',
      medio_generacion:   $('medio_generacion') ? $('medio_generacion').value : '',
    });

    setBadge('timbrado', 'Validando...', 'neutral');

    fetch('<?= site_url('comprobantes/validar-timbrado') ?>?' + qs.toString())
      .then((r) => r.json())
      .then((res) => {
        if (res.estado === 'VALIDO') {
          setBadge('timbrado', 'OK SET', 'ok');
          if ($('estado')) $('estado').value = 'cargado';
        } else {
          setBadge('timbrado', res.estado === 'ERROR' ? 'Sin validar' : 'SET inválido', res.estado === 'ERROR' ? 'neutral' : 'danger');
        }
      })
      .catch(() => setBadge('timbrado', 'Error de consulta', 'danger'));
  }
  if ($('timbrado')) $('timbrado').addEventListener('blur', validarTimbradoSet);
  if ($('numero_comprobante')) $('numero_comprobante').addEventListener('blur', validarTimbradoSet);

  // ---------- fecha de emisión: heurística "01" (fecha genérica, verificar) + autocompleta período fiscal ----------
  if ($('fecha_emision')) {
    $('fecha_emision').addEventListener('change', () => {
      const valor = $('fecha_emision').value; // yyyy-mm-dd
      const dia = valor.split('-')[2];
      if (dia === '01') {
        setBadge('fecha_emision', 'Verificar (día 01)', 'warn');
      } else if (valor) {
        setBadge('fecha_emision', 'OK', 'ok');
      }
      // el período fiscal se autocompleta acá pero queda editable
      // (pedido explícito: la IA/la fecha del comprobante puede no
      // coincidir con el período real al que corresponde imputarlo).
      if ($('periodo') && valor) {
        $('periodo').value = valor.slice(0, 7);
      }
    });
  }

  if (! modoRapido) return;

  // el sidebar se achica solo en esta pantalla, para ganar ancho — no
  // toca la preferencia guardada del usuario (ver app.js), así que al
  // navegar a cualquier otra pantalla vuelve a como estaba.
  const shellEl = document.getElementById('shell');
  if (shellEl) shellEl.classList.add('collapsed');

  // ---------- ventas: timbrado + número salen del talonario configurado, no se tipean ----------
  function actualizarNumeracionVentas() {
    const timbradoEl = $('timbrado');
    const numeroEl    = $('numero_comprobante');
    if (! timbradoEl || ! numeroEl) return;

    const esVenta = $('tipo_registro').value === 'ventas';
    timbradoEl.readOnly = false;
    numeroEl.readOnly   = false;
    const badgeViejo = document.querySelector('label[for="campo_timbrado"] .field-badge');
    if (badgeViejo) badgeViejo.remove();

    if (! esVenta) return;

    const empresaId = $('empresa_id').value;
    const tipoId     = $('tipo_comprobante_id').value;
    if (! empresaId || ! tipoId) return;

    const qs = new URLSearchParams({ empresa_id: empresaId, tipo_comprobante_id: tipoId });
    fetch('<?= site_url('comprobantes/siguiente-numero') ?>?' + qs.toString())
      .then((r) => r.json())
      .then((res) => {
        if (! res.encontrado) return;
        timbradoEl.value = res.timbrado;
        numeroEl.value   = res.numero_comprobante;
        timbradoEl.readOnly = true;
        numeroEl.readOnly   = true;
        setBadge('timbrado', 'Talonario configurado', 'ok');
      })
      .catch(() => {});
  }

  ['tipo_registro', 'empresa_id', 'tipo_comprobante_id'].forEach((nombre) => {
    if ($(nombre)) $(nombre).addEventListener('change', actualizarNumeracionVentas);
  });
  actualizarNumeracionVentas();

  // ================= carga rápida: Tab/Enter recorre ordenEntrada, =================
  // ================= Enter/Tab en el último campo guarda y abre uno nuevo =================

  function elementoDe(nombre) {
    const el = $(nombre);
    if (! el) return null;
    // un campo datalist (ver scaffold_helper) es un <input type=hidden>
    // por debajo — no es foqueable, hay que pararse en su compañero de
    // texto visible (bug real: categoría, cuando estaba en el loop,
    // dejaba el Enter sin efecto porque .focus() en un hidden no hace nada).
    if (el.type === 'hidden') {
      const texto = document.getElementById(el.id + '_texto');
      if (texto) return texto;
    }
    return el;
  }

  $('identificador').focus();

  form.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter') return;

    const nombre = e.target.name;
    const idx    = ordenEntrada.indexOf(nombre);
    if (idx === -1) return; // no es un campo del loop (ej. algo del contexto) — comportamiento normal

    e.preventDefault();

    if (idx === ordenEntrada.length - 1) {
      form.requestSubmit();
      return;
    }

    const siguiente = elementoDe(ordenEntrada[idx + 1]);
    if (siguiente) siguiente.focus();
  });

  // tanto el Enter en el último campo como un click en "Guardar" pasan
  // por acá — un solo camino para guardar y seguir cargando
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    guardarYContinuar();
  });

  function mostrarAlerta(tipo, contenidoHtml) {
    alertaCarga.innerHTML = '<div class="alert alert-' + tipo + '">' + contenidoHtml + '</div>';
  }

  function limpiarEntrada() {
    ordenEntrada.forEach((nombre) => {
      // ojo: acá va $(nombre) crudo, no elementoDe() — elementoDe()
      // resuelve al compañero de TEXTO visible de un datalist, y lo que
      // hay que limpiar/restaurar es el campo real que se postea.
      const el = $(nombre);
      if (! el) return;

      if (el.type === 'checkbox') {
        el.checked = defaultsCheckbox[nombre] ?? false;
      } else if (el.tagName === 'SELECT' || nombre in defaultsSelect) {
        // forma de pago y cuentas de imputación: vuelven al default de
        // la empresa en cada comprobante nuevo, igual que los checkboxes
        // de arriba — si no, el segundo comprobante de la carga rápida
        // ya no tenía la cuenta precargada.
        el.value = defaultsSelect[nombre] ?? '';
      } else {
        el.value = '';
        // datalist (ej. categoría, si algún día vuelve al loop): el
        // <input> de texto visible (el que busca) es un elemento aparte
        // del hidden que se limpió arriba.
        const texto = document.getElementById(el.id + '_texto');
        if (texto) texto.value = '';
      }
    });
    document.querySelectorAll('.carga-entrada .field-badge').forEach((b) => b.remove());
    calcularTotal();
    limpiarFoto();
  }

  function guardarYContinuar() {
    const btnGuardar = form.querySelector('button[type=submit]');
    btnGuardar.disabled = true;

    const datos = new FormData(form);

    fetch(form.action, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: datos,
    })
      .then((r) => r.json())
      .then((res) => {
        btnGuardar.disabled = false;
        actualizarCsrf(res.csrf_token);

        if (! res.ok) {
          const items = Object.values(res.errors || {}).map((m) => '<li>' + m + '</li>').join('');
          mostrarAlerta('error', items ? '<ul>' + items + '</ul>' : 'No se pudo guardar.');
          return;
        }

        mostrarAlerta('success', res.mensaje);
        limpiarEntrada();
        actualizarNumeracionVentas(); // si es venta, ya se consumió el número anterior — traer el siguiente
        $('identificador').focus();
      })
      .catch(() => {
        btnGuardar.disabled = false;
        mostrarAlerta('error', 'Error de conexión al guardar.');
      });
  }
})();
</script>
<?= $this->endSection() ?>
