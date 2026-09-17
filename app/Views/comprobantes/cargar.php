<?= $this->extend(($modoEmbed ?? false) ? 'layout/embed' : 'layout/shell') ?>

<?= $this->section('content') ?>

<?php
// Los checkboxes (Afecta IVA/IRE/IRP, Moneda extranjera, No imputa) se
// separan del resto ANTES de armar el grid: cada uno ahí ocupaba una
// celda entera del ancho de un <select> para un toggle de 20px — esa
// era la causa real de que el panel necesitara scroll vertical (ver
// .carga-flags en app.src.css). El orden de Tab/Enter (ordenEntrada, en
// el controller) no se toca: ese lo maneja JS por nombre de campo, no
// por posición en el HTML.
$separarFlags = static function (array $campos): array {
    $flags = [];
    $resto = [];
    foreach ($campos as $nombre => $def) {
        if (($def['tipo'] ?? '') === 'checkbox') {
            $flags[$nombre] = $def;
        } else {
            $resto[$nombre] = $def;
        }
    }

    return [$resto, $flags];
};

// Orden pedido explícitamente para el modo edición (no aplica a la carga
// rápida, que ya tiene su propio ORDEN_ENTRADA curado en el controller):
// los campos nombrados van primero en este orden exacto; el resto sigue
// después en su orden original — no hacía falta pedir dónde va cada uno.
$reordenarCampos = static function (array $campos, array $orden): array {
    $ordenados = [];
    foreach ($orden as $nombre) {
        if (array_key_exists($nombre, $campos)) {
            $ordenados[$nombre] = $campos[$nombre];
            unset($campos[$nombre]);
        }
    }

    return $ordenados + $campos;
};

$ordenEdicion = [
    'tipo_comprobante_id', 'identificador_tipo', 'medio_generacion',
    'identificador', 'razon_social', 'fecha_emision', 'periodo',
    'timbrado', 'numero_comprobante', 'gravado_10', 'gravado_5', 'exento',
];

$libroLabels = ['ventas' => 'Ventas', 'compras' => 'Compras', 'ingresos' => 'Ingresos', 'egresos' => 'Egresos'];
?>

<?php if (! $modoRapido && ! ($modoEmbed ?? false)) : ?>
  <div class="page-head">
    <div>
      <h1><?= esc($titulo) ?></h1>
      <?php if (($valores['estado'] ?? null) === 'anulado') : ?>
        <p><span class="badge badge-danger">Anulado</span> — su asiento contable ya fue revertido.</p>
      <?php endif; ?>
      <?php if ($modoVerificacion ?? false) : ?>
        <p><span class="badge badge-warn">Verificando período <?= esc($periodoVerificacion) ?></span> — al guardar se aprueba y pasa solo al siguiente comprobante pendiente.</p>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<form id="form-comprobante" action="<?= esc($accion) ?>" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <?php if ($modoRapido) : ?>
    <input type="hidden" id="campo_empresa_id" name="empresa_id" value="<?= esc($valores['empresa_id'], 'attr') ?>">
  <?php endif; ?>
  <?php if ($modoEmbed ?? false) : ?>
    <!-- se reenvía en cada guardado para que el server sepa mantener modal=1
         en la URL del siguiente comprobante (ver siguienteEnListaOAlHub()) -->
    <input type="hidden" name="modal" value="1">
  <?php endif; ?>
  <?php if ($lista ?? '') : ?>
    <!-- "lista" es de cuál de las 3 listas del hub salió este comprobante
         (pendiente/aprobado/rechazado) — al guardar, el server salta al
         siguiente de ESA MISMA lista (ver siguienteEnListaOAlHub()), no
         solo para pendientes. Nombre "periodo_verificacion" distinto de
         "periodo" a propósito: ese nombre ya lo usa el campo de período
         fiscal del comprobante (CamposComprobante) — dos <input> con el
         mismo name en el form pisarían uno al otro al postear. -->
    <input type="hidden" name="lista" value="<?= esc($lista, 'attr') ?>">
    <input type="hidden" name="periodo_verificacion" value="<?= esc($periodoVerificacion, 'attr') ?>">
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

    <!-- arrastrar para cambiar el ancho foto/formulario (pedido explícito) -->
    <div class="carga-resizer" id="cargaResizer" title="Arrastrar para cambiar el ancho"></div>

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

        <?php [$camposEntradaResto, $camposEntradaFlags] = $separarFlags($camposEntrada); ?>
        <div class="carga-entrada">
          <div class="total-preview">
            <span style="font-size:12.5px;font-weight:600;color:var(--ink-700)">Total (gravado 10 + 5 + exento)</span>
            <span class="monto" id="totalPreview">0</span>
          </div>
          <div class="field-grid">
            <?= scaffold_campos($camposEntradaResto, $valores) ?>
          </div>
          <?php if ($camposEntradaFlags) : ?>
            <div class="carga-flags">
              <?= scaffold_campos($camposEntradaFlags, $valores) ?>
            </div>
          <?php endif; ?>
        </div>
      <?php else : ?>
        <?php
        // Empresa y Tipo de registro no se editan acá (pedido explícito:
        // "esos datos no se cambian") — se sacan del grid de campos y se
        // muestran fijos en la cabecera de abajo; igual se reenvían como
        // hidden para no perder el valor al guardar.
        $camposSinCabecera = $campos;
        unset($camposSinCabecera['empresa_id'], $camposSinCabecera['tipo_registro']);
        $camposEdicionOrdenados = $reordenarCampos($camposSinCabecera, $ordenEdicion);
        [$camposResto, $camposFlags] = $separarFlags($camposEdicionOrdenados);
        ?>
        <input type="hidden" name="empresa_id" value="<?= esc($valores['empresa_id'], 'attr') ?>">
        <input type="hidden" name="tipo_registro" value="<?= esc($valores['tipo_registro'], 'attr') ?>">
        <div class="carga-contexto">
          <div class="carga-empresa-activa">
            <span class="eyebrow">Empresa</span>
            <b><?= esc($empresaActiva['razon_social'] ?? '—') ?></b>
          </div>
          <div class="carga-empresa-activa">
            <span class="eyebrow">Libro</span>
            <b><?= esc($libroLabels[$valores['tipo_registro']] ?? $valores['tipo_registro']) ?></b>
          </div>
          <div class="total-preview" style="flex:1;min-width:200px">
            <span style="font-size:12.5px;font-weight:600;color:var(--ink-700)">Total (gravado 10 + 5 + exento)</span>
            <span class="monto" id="totalPreview">0</span>
          </div>
        </div>
        <div class="carga-entrada">
          <div class="field-grid">
            <?= scaffold_campos($camposResto, $valores) ?>
          </div>
          <?php if ($camposFlags) : ?>
            <div class="carga-flags">
              <?= scaffold_campos($camposFlags, $valores) ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="form-actions">
        <?php if (! $modoRapido && ($valores['estado'] ?? null) !== 'anulado' && ! ($modoVerificacion ?? false)) : ?>
          <!-- <button type="button">, no <form> anidado — ya estamos dentro de #form-comprobante y HTML no permite forms adentro de forms -->
          <button type="button" class="btn btn-ghost" id="btnAnular" style="margin-right:auto;color:var(--danger-600)" data-url="<?= site_url('comprobantes/' . $valores['id'] . '/anular') ?>">Anular</button>
        <?php endif; ?>
        <?php if ($modoVerificacion ?? false) : ?>
          <!-- mismo motivo que btnAnular: <button type="button">, no <form> anidado -->
          <button type="button" class="btn btn-ghost" id="btnRechazar" style="margin-right:auto;color:var(--danger-600)" data-url="<?= site_url('comprobantes/' . $valores['id'] . '/rechazar') ?>">Rechazar</button>
        <?php endif; ?>
        <button type="button" class="btn btn-ghost" id="btnCancelar">Cancelar</button>
        <button type="submit" class="btn btn-primary"><?= ($modoVerificacion ?? false) ? 'Guardar y aprobar' : 'Guardar' ?></button>
      </div>
    </div>

  </div>
</form>

<?php if ($modoVerificacion ?? false) : ?>
  <dialog id="dialogRechazo" style="border:none;border-radius:10px;padding:0;max-width:420px;width:90%">
    <form method="dialog" style="padding:20px">
      <h3 style="margin-top:0">Rechazar comprobante</h3>
      <div class="field">
        <label for="campoMotivoRechazo">Motivo</label>
        <select id="campoMotivoRechazo" style="width:100%">
          <option value="mal_escaneado">Mal escaneado</option>
          <option value="ilegible">Ilegible</option>
          <option value="otro_cliente">Corresponde a otro cliente</option>
          <option value="otra_empresa">Corresponde a otra empresa</option>
          <option value="es_kude">Es un KUDE</option>
          <option value="comprobante_defectuoso">Comprobante defectuoso</option>
          <option value="otro">Otro motivo</option>
        </select>
      </div>
      <div class="field" style="margin-top:10px">
        <label for="campoDetalleRechazo">Detalle (opcional, obligatorio si es "Otro motivo")</label>
        <textarea id="campoDetalleRechazo" style="width:100%" rows="2"></textarea>
      </div>
      <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end">
        <button type="button" class="btn btn-ghost" id="btnCancelarRechazo">Cancelar</button>
        <button type="button" class="btn btn-primary" id="btnConfirmarRechazo" style="background:var(--danger-600);border-color:var(--danger-600)">Rechazar</button>
      </div>
    </form>
  </dialog>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  const modoRapido     = <?= $modoRapido ? 'true' : 'false' ?>;
  // en carga rápida es el orden curado del controller (ORDEN_ENTRADA);
  // en edición se recalcula más abajo a partir del DOM (ver camposEditables()).
  let ordenEntrada      = <?= $modoRapido ? json_encode($ordenEntrada) : '[]' ?>;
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
      'forma_pago_id'      => $valores['forma_pago_id'] ?: '',
      'cuenta_grav_10_id'  => $valores['cuenta_grav_10_id'] ?: '',
      'cuenta_grav_5_id'   => $valores['cuenta_grav_5_id'] ?: '',
      'cuenta_exenta_id'   => $valores['cuenta_exenta_id'] ?: '',
      'cuenta_inversion_id' => $valores['cuenta_inversion_id'] ?: '',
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

  // ---------- Cancelar ----------
  // Embebido en el modal del hub (ver periodo_fiscal/index.php): "Cancelar"
  // tiene que CERRAR el modal, no navegar el iframe — navegarlo mandaba a
  // urlCancelar pero DENTRO del iframe, mostrando el shell completo (con
  // sidebar) adentro de lo que debería ser una ventanita chica (bug real
  // reportado: "envía a una pantalla equivocada"). El iframe es
  // same-origin (mismo dominio, otra ruta), así que se puede llegar al
  // <dialog> del padre directo y cerrarlo — dialogComprobante ya tiene un
  // listener de 'close' que recarga el hub solo.
  const btnCancelar = document.getElementById('btnCancelar');
  if (btnCancelar) {
    btnCancelar.addEventListener('click', () => {
      const modoEmbed = <?= ($modoEmbed ?? false) ? 'true' : 'false' ?>;
      if (modoEmbed && window.parent && window.parent !== window) {
        const dialogPadre = window.parent.document.getElementById('dialogComprobante');
        if (dialogPadre && typeof dialogPadre.close === 'function') {
          dialogPadre.close();
          return;
        }
      }
      window.location.href = '<?= esc($urlCancelar, 'js') ?>';
    });
  }

  // "Anular" no es un <form> anidado (no se puede, ya estamos dentro de
  // #form-comprobante) — un fetch normal con el mismo token CSRF del
  // form principal.
  const btnAnular = document.getElementById('btnAnular');
  if (btnAnular) {
    btnAnular.addEventListener('click', () => {
      if (! confirm('¿Anular este comprobante? Si tiene un asiento generado, se revierte.')) return;

      fetch(btnAnular.dataset.url, {
        method: 'POST',
        headers: { '<?= esc(csrf_header()) ?>': csrfValue(), 'X-Requested-With': 'XMLHttpRequest' },
      }).then(() => { window.location.href = '<?= site_url('comprobantes') ?>'; });
    });
  }

  // ---------- Rechazar (solo en modo verificación) — mismo patrón que
  // btnAnular: sin <form> anidado, fetch directo. El endpoint devuelve
  // el siguiente comprobante pendiente (o el hub del período si ya no
  // queda ninguno) — navegamos ahí para no volver siempre al listado.
  const btnRechazar = document.getElementById('btnRechazar');
  if (btnRechazar) {
    const dialogRechazo    = document.getElementById('dialogRechazo');
    const campoMotivo      = document.getElementById('campoMotivoRechazo');
    const campoDetalle     = document.getElementById('campoDetalleRechazo');
    const btnConfirmar     = document.getElementById('btnConfirmarRechazo');
    const btnCancelar      = document.getElementById('btnCancelarRechazo');

    btnRechazar.addEventListener('click', () => dialogRechazo.showModal());
    btnCancelar.addEventListener('click', () => dialogRechazo.close());

    btnConfirmar.addEventListener('click', () => {
      if (campoMotivo.value === 'otro' && ! campoDetalle.value.trim()) {
        alert('Contá brevemente el motivo en el detalle.');
        return;
      }

      btnConfirmar.disabled = true;

      const datos = new URLSearchParams({
        motivo_rechazo: campoMotivo.value,
        motivo_rechazo_detalle: campoDetalle.value,
        periodo_verificacion: '<?= esc($periodoVerificacion ?? '') ?>',
        modal: '<?= ($modoEmbed ?? false) ? '1' : '' ?>',
      });

      fetch(btnRechazar.dataset.url, {
        method: 'POST',
        headers: {
          '<?= esc(csrf_header()) ?>': csrfValue(),
          'X-Requested-With': 'XMLHttpRequest',
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: datos,
      })
        .then((r) => r.json())
        .then((res) => {
          if (! res.ok) {
            btnConfirmar.disabled = false;
            alert(Object.values(res.errors || {})[0] || 'No se pudo rechazar.');
            return;
          }
          window.location.href = res.siguiente_url;
        })
        .catch(() => {
          btnConfirmar.disabled = false;
          alert('Error de conexión al rechazar.');
        });
    });
  }

  function badgeJunto(nombreCampo) {
    const label = document.querySelector('label[for="campo_' + nombreCampo + '"]');
    if (! label) return null;

    // el texto del label se envuelve en su propio span la primera vez
    // que hace falta un badge — así el CSS trunca solo el texto (label
    // flex + .field-label-text con ellipsis) y el badge queda siempre
    // visible en vez de recortado junto con la elipsis (ver app.src.css).
    if (! label.querySelector('.field-label-text')) {
      const texto = document.createElement('span');
      texto.className = 'field-label-text';
      texto.textContent = label.textContent;
      label.textContent = '';
      label.appendChild(texto);
    }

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

  // universal (antes solo existía en modo rápido) — validarTimbradoSet()
  // la necesita en modo edición también, para mostrar el motivo real
  // que devuelve la API de la SET, no solo un badge corto.
  function mostrarAlerta(tipo, contenidoHtml) {
    alertaCarga.innerHTML = '<div class="alert alert-' + tipo + '">' + contenidoHtml + '</div>';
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

  // ---------- divisor arrastrable foto/formulario (pedido explícito) ----------
  const cargaGrid    = document.querySelector('.carga-grid');
  const cargaResizer = document.getElementById('cargaResizer');
  if (cargaGrid && cargaResizer) {
    let arrastrando = false;

    const moverA = (clientX) => {
      const rect = cargaGrid.getBoundingClientRect();
      // límites: nunca dejar un panel por debajo del ~20% del ancho total,
      // para que no desaparezca por accidente al arrastrar de más.
      let fraccionIzq = (clientX - rect.left) / rect.width;
      fraccionIzq = Math.min(0.8, Math.max(0.2, fraccionIzq));
      cargaGrid.style.setProperty('--carga-izq', fraccionIzq + 'fr');
      cargaGrid.style.setProperty('--carga-der', (1 - fraccionIzq) + 'fr');
    };

    cargaResizer.addEventListener('mousedown', (e) => {
      arrastrando = true;
      cargaResizer.classList.add('dragging');
      document.body.style.userSelect = 'none';
      document.body.style.cursor = 'col-resize';
      e.preventDefault();
    });

    document.addEventListener('mousemove', (e) => {
      if (! arrastrando) return;
      moverA(e.clientX);
    });

    document.addEventListener('mouseup', () => {
      if (! arrastrando) return;
      arrastrando = false;
      cargaResizer.classList.remove('dragging');
      document.body.style.userSelect = '';
      document.body.style.cursor = '';
    });
  }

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
  // razonSocialAutocompletada guarda el último valor que PUSO este mismo
  // autocompletado — así, si cambian el identificador por el de otra
  // persona, la nueva consulta pisa el nombre viejo (bug real: antes solo
  // completaba si el campo estaba vacío, así que corregir el identificador
  // dejaba la razón social vieja con el badge en verde igual). Si en
  // cambio la razón social tiene un valor que el usuario tipeó a mano (o
  // que vino del OCR), no se pisa: solo se pisa lo que este mismo bloque
  // puso la vez anterior.
  let razonSocialAutocompletada = null;
  if ($('identificador')) {
    $('identificador').addEventListener('blur', () => {
      const valor = $('identificador').value.trim();
      if (! valor) return;

      fetch('<?= site_url('comprobantes/consultar-identificador') ?>/' + encodeURIComponent(valor))
        .then((r) => r.json())
        .then((res) => {
          if (res.razon_social) {
            const campoRazonSocial = $('razon_social');
            if (campoRazonSocial && (! campoRazonSocial.value || campoRazonSocial.value === razonSocialAutocompletada)) {
              campoRazonSocial.value = res.razon_social;
            }
            razonSocialAutocompletada = res.razon_social;
            setBadge('identificador', res.fuente === 'padron' ? 'RUC ✓ padrón' : 'RUC ✓ ya cargado', 'ok');
          } else {
            razonSocialAutocompletada = null;
            setBadge('identificador', 'No encontrado', 'neutral');
          }
        })
        .catch(() => setBadge('identificador', 'Error de consulta', 'danger'));
    });
  }

  // ---------- número de comprobante: autoformatea "EST-PUNTO-NUMERO" (001-001-0001234) mientras se tipea ----------
  // Al llegar a 3 dígitos agrega el guión solo ("001-"), y de nuevo al
  // llegar a 6 ("001-001-") — pedido explícito para no tener que tipear
  // los guiones a mano. `esBorrado` es clave: si SIEMPRE se reinserta el
  // guión de cierre de grupo, borrar el "-" de "001-" con Backspace lo
  // hacía reaparecer al toque (se recalcula igual de los mismos 3
  // dígitos) y el campo quedaba trabado sin poder borrar nada — bug real
  // probado a mano. Mientras se borra, ese guión de cierre no se agrega,
  // así el Backspace siguiente sí llega a borrar un dígito de verdad.
  function formatearNumeroComprobante(valorCrudo, esBorrado) {
    const digitos = valorCrudo.replace(/\D/g, '').slice(0, 13); // 3 (establecimiento) + 3 (punto) + 7 (número)
    const p1 = digitos.slice(0, 3);
    const p2 = digitos.slice(3, 6);
    const p3 = digitos.slice(6, 13);
    const guion1 = digitos.length > 3 || (digitos.length === 3 && ! esBorrado);
    const guion2 = digitos.length > 6 || (digitos.length === 6 && ! esBorrado);

    let salida = p1;
    if (guion1) salida += '-' + p2;
    if (guion2) salida += '-' + p3;

    return salida;
  }

  // Hack pedido explícitamente: tipear "-" O la barra espaciadora a mano
  // completa con ceros a la izquierda el establecimiento o el punto de
  // expedición ("1" + espacio o guión ya alcanza para "001-") —
  // difícilmente una empresa tenga más de 100 establecimientos o cajas.
  // El espacio se suma porque en el teclado numérico está pegado al
  // pulgar, más rápido de tipear a ciegas que buscar el guión.
  // Deliberadamente NO aplica al tercer grupo mientras se está tipeando
  // (ver completarNumeroAlSalir() más abajo para el relleno del número
  // en sí, que pasa recién al salir del campo, no tecla por tecla). El
  // día que aparezca una empresa con más de 100 establecimientos/cajas,
  // esto necesita un interruptor en la configuración de la empresa para
  // apagarlo — todavía no existe.
  function completarConCerosSiCorresponde(valorCrudo) {
    const digitos = valorCrudo.replace(/\D/g, '');

    if (digitos.length > 0 && digitos.length < 3) {
      return digitos.padStart(3, '0');
    }
    if (digitos.length > 3 && digitos.length < 6) {
      return digitos.slice(0, 3) + digitos.slice(3).padStart(3, '0');
    }

    return null; // grupo ya completo, vacío, o ya en el tercer grupo — no se toca
  }

  if ($('numero_comprobante')) {
    $('numero_comprobante').addEventListener('input', (e) => {
      const campo = e.target;

      if (e.data === '-' || e.data === ' ') {
        const completado = completarConCerosSiCorresponde(campo.value);
        if (completado !== null) {
          campo.value = formatearNumeroComprobante(completado, false);
          campo.setSelectionRange(campo.value.length, campo.value.length);

          return; // "terminé este grupo" — no es una edición normal, el cursor va al final y ya
        }
      }

      const esBorrado = !! (e.inputType && e.inputType.startsWith('delete'));
      // cuántos dígitos hay a la izquierda del cursor ANTES de reformatear
      // — así, al reubicar el cursor después, corregir un dígito en el
      // medio del número no lo manda siempre al final.
      const digitosAntes = (campo.value.slice(0, campo.selectionStart).match(/\d/g) || []).length;

      campo.value = formatearNumeroComprobante(campo.value, esBorrado);

      let vistos = 0;
      let pos    = campo.value.length;
      if (digitosAntes === 0) {
        pos = 0;
      } else {
        for (let i = 0; i < campo.value.length; i++) {
          if (/\d/.test(campo.value[i])) vistos++;
          if (vistos === digitosAntes) { pos = i + 1; break; }
        }
      }
      while (campo.value[pos] === '-') pos++; // saltar el guión recién agregado, no quedar justo antes

      campo.setSelectionRange(pos, pos);
    });

    // Al salir del campo (Tab/Enter/click afuera) se rellena con ceros
    // a la izquierda lo que haya quedado del número en sí (7 dígitos) —
    // pedido explícito: tipear "2551" y que quede "0002551". A
    // diferencia del hack de "-"/espacio de arriba (que corre mientras
    // se tipea, campo por campo), esto corre una sola vez al final
    // porque acá no hay un carácter separador que avise "terminé este
    // grupo" — es el último. Reusa la misma completarConCerosSiCorresponde()
    // para el establecimiento/punto de expedición por si quedaron
    // incompletos (el usuario tabuló sin pasar por el hack de "-").
    $('numero_comprobante').addEventListener('blur', () => {
      const campo   = $('numero_comprobante');
      const digitos = campo.value.replace(/\D/g, '');
      if (! digitos) return;

      let completado;
      if (digitos.length <= 3) {
        completado = digitos.padStart(3, '0');
      } else if (digitos.length <= 6) {
        completado = digitos.slice(0, 3) + digitos.slice(3).padStart(3, '0');
      } else {
        completado = digitos.slice(0, 6) + digitos.slice(6, 13).padStart(7, '0');
      }

      campo.value = formatearNumeroComprobante(completado, false);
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
          alertaCarga.innerHTML = ''; // ya quedó todo bien — no dejar un error viejo colgado en pantalla
          return;
        }

        setBadge('timbrado', res.estado === 'ERROR' ? 'Sin validar' : 'SET inválido', res.estado === 'ERROR' ? 'neutral' : 'danger');

        // el motivo real que devuelve la API de la SET — pedido
        // explícito de que se muestre en pantalla, no solo el estado.
        if (res.mensaje) {
          mostrarAlerta('error', 'SET (' + res.estado + '): ' + res.mensaje);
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

  // ================= Enter recorre los campos y guarda al llegar al
  // ================= último — en carga rápida (ordenEntrada curado
  // ================= arriba) Y en edición/verificación (acá abajo se
  // ================= arma dinámicamente desde el DOM, pedido explícito
  // ================= para que la mejora también valga al revisar/aprobar
  // ================= comprobantes desde el modal del hub). =================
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

  if (! modoRapido) {
    // orden real de tabulación en pantalla: todos los campos con name
    // dentro de .carga-entrada (field-grid + carga-flags), en el orden en
    // que el HTML los renderiza — no hace falta curarlo a mano como
    // ORDEN_ENTRADA porque acá se muestran todos los campos, no un
    // subconjunto elegido para carga rápida.
    ordenEntrada = Array.from(document.querySelectorAll('.carga-entrada [name]'))
      .filter((el) => el.type !== 'hidden')
      .map((el) => el.name);
  }

  // "el foco debe estar en RUC / CI (contraparte)" al abrir el Super
  // Formulario — en carga rápida ya lo hacía; ahora también en edición
  // (incluye el modal del hub), para poder arrancar a tipear/revisar
  // de una sin tocar el mouse.
  if ($('identificador')) $('identificador').focus();

  form.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter') return;

    const nombre = e.target.name;
    const idx    = ordenEntrada.indexOf(nombre);
    if (idx === -1) return; // no es un campo del loop (ej. algo del contexto) — comportamiento normal

    e.preventDefault();

    if (idx === ordenEntrada.length - 1) {
      // en carga rápida esto dispara guardarYContinuar() (ver el submit
      // listener más abajo, solo registrado en ese modo); en edición no
      // hay listener que lo intercepte, así que es un submit nativo
      // normal — mismo camino que hace click en "Guardar"/"Guardar y aprobar".
      form.requestSubmit();
      return;
    }

    const siguiente = elementoDe(ordenEntrada[idx + 1]);
    if (siguiente) siguiente.focus();
  });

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

  // ---------- contexto: el fondo de la franja de arriba cambia según el
  // libro (COMPRA/VENTA/INGRESO/EGRESO) — de un vistazo, sin leer el
  // select, en qué libro se está cargando (ver .carga-contexto.tipo-* en
  // app.src.css). No se limpia entre un comprobante y el siguiente, así
  // que se actualiza solo cuando el libro realmente cambia. ----------
  const cargaContexto = document.querySelector('.carga-contexto');
  function actualizarColorContexto() {
    if (! cargaContexto || ! $('tipo_registro')) return;
    cargaContexto.className = 'carga-contexto tipo-' + $('tipo_registro').value;
  }
  if ($('tipo_registro')) $('tipo_registro').addEventListener('change', actualizarColorContexto);
  actualizarColorContexto();

  // tanto el Enter en el último campo como un click en "Guardar" pasan
  // por acá — un solo camino para guardar y seguir cargando
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    guardarYContinuar();
  });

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
    razonSocialAutocompletada = null;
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
