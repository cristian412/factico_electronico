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

// Reordena $campos según $orden (típicamente ORDEN_ENTRADA del
// controller): los campos nombrados van primero en ese orden exacto: el
// resto (si $orden no los nombra a todos) sigue después en su orden
// original.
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

// Cuenta y Concepto van en su propia fila de 2 columnas al 50% (pedido
// explícito) en vez del grid auto-fit normal — se sacan del array ANTES
// de armar el grid principal y se renderizan en un <div> aparte con
// .carga-entrada-mitad (ver app.src.css), manteniendo su posición
// relativa (todo lo anterior queda "antes", todo lo posterior "después").
$separarParCuentaConcepto = static function (array $campos): array {
    $antes = $par = $despues = [];
    foreach ($campos as $nombre => $def) {
        if ($nombre === 'cuenta' || $nombre === 'concepto') {
            $par[$nombre] = $def;
        } elseif ($par) {
            $despues[$nombre] = $def;
        } else {
            $antes[$nombre] = $def;
        }
    }

    return [$antes, $par, $despues];
};

$libroLabels = ['ventas' => 'Ventas', 'compras' => 'Compras', 'ingresos' => 'Ingresos', 'egresos' => 'Egresos'];

// "Carga con el nuevo formato" (config Empresa → sistema_carga): pedido
// explícito de navegación en dos columnas verticales — arriba hacia
// abajo en la primera columna hasta el final ("true-order" calcado de
// un comprobante real, 2026-09-18), recién ahí pasa a la segunda (hasta
// los checkboxes Afecta IVA/etc, que son los últimos campos del orden)
// — NO el flujo fila por fila del grid auto-fit normal. Por eso en este
// modo no se separan cuenta/concepto ni los checkboxes en sus propios
// <div>: van todos en el mismo orden de siempre (camposEntrada/
// camposEdicionOrdenados, sin tocar), solo repartidos en dos columnas.
//
// El corte entre columnas es FIJO (justo antes de 'forma_pago_id'), no
// el balanceo automático de CSS column-count — se probó column-count y
// el navegador no garantiza cortar exactamente después de "Exento"
// (cortaba después de "Gravado 5%", un campo antes de lo pedido) porque
// balancea por altura renderizada, no por cantidad de campos. Un corte
// explícito por nombre es determinístico y no depende de cómo mida el
// navegador. El orden de Tab/Enter (ordenEntrada, en el controller)
// tampoco se toca: sigue por nombre de campo, no por posición visual.
$modoDenso = ($sistemaCarga ?? 'manual') === 'nuevo';

$dividirEnDosColumnas = static function (array $campos, string $cortarAntesDe): array {
    $izquierda = $derecha = [];
    $enDerecha = false;
    foreach ($campos as $nombre => $def) {
        if ($nombre === $cortarAntesDe) {
            $enDerecha = true;
        }
        if ($enDerecha) {
            $derecha[$nombre] = $def;
        } else {
            $izquierda[$nombre] = $def;
        }
    }

    return [$izquierda, $derecha];
};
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
        <button type="button" class="btn btn-ghost btn-sm" id="btnZoom" <?= $fotoUrl ? '' : 'disabled' ?>>Zoom</button>
        <button type="button" class="btn btn-primary btn-sm" id="btnOcr" <?= $fotoUrl ? '' : 'disabled' ?>>✨ Aplicar OCR</button>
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
        <!-- pedido explícito 2026-09-19: acá ya no va "Empresa" (el
             topbar de arriba de la pantalla ya la muestra) ni una franja
             de contexto aparte — Tipo de registro pasó a ser un campo
             más, el primero de la columna izquierda (ver ORDEN_ENTRADA
             en el controller). El fondo según el libro (ver
             actualizarColorContexto() más abajo) ahora tiñe toda la
             tarjeta del formulario (.carga-form-card), no una franja
             chica. -->
        <div class="carga-entrada <?= $modoDenso ? 'carga-entrada--densa' : '' ?>">
          <div class="total-preview">
            <span style="font-size:12.5px;font-weight:600;color:var(--ink-700)">Total (gravado 10 + 5 + exento)</span>
            <span class="monto" id="totalPreview">0</span>
          </div>
          <?php if ($modoDenso) : ?>
            <!-- dos columnas verticales de corte fijo, con TODOS los
                 campos (incluidos los checkboxes) en su orden de
                 siempre — ver el comentario de $modoDenso más arriba. -->
            <?php [$colIzquierda, $colDerecha] = $dividirEnDosColumnas($camposEntrada, 'forma_pago_id'); ?>
            <div class="carga-densa-columnas">
              <div class="field-grid"><?= scaffold_campos($colIzquierda, $valores) ?></div>
              <div class="field-grid"><?= scaffold_campos($colDerecha, $valores) ?></div>
            </div>
          <?php else : ?>
            <?php
            [$camposEntradaResto, $camposEntradaFlags] = $separarFlags($camposEntrada);
            [$camposAntesCuenta, $parCuentaConcepto, $camposDespuesCuenta] = $separarParCuentaConcepto($camposEntradaResto);
            ?>
            <div class="field-grid">
              <?= scaffold_campos($camposAntesCuenta, $valores) ?>
            </div>
            <?php if ($parCuentaConcepto) : ?>
              <div class="field-grid carga-entrada-mitad">
                <?= scaffold_campos($parCuentaConcepto, $valores) ?>
              </div>
            <?php endif; ?>
            <div class="field-grid">
              <?= scaffold_campos($camposDespuesCuenta, $valores) ?>
            </div>
            <?php if ($camposEntradaFlags) : ?>
              <div class="carga-flags">
                <?= scaffold_campos($camposEntradaFlags, $valores) ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      <?php else : ?>
        <?php
        // Empresa y Tipo de registro no se editan acá (pedido explícito:
        // "esos datos no se cambian") — se sacan del grid de campos y se
        // muestran fijos en la cabecera de abajo; igual se reenvían como
        // hidden para no perder el valor al guardar.
        // mismo orden que carga rápida (ORDEN_ENTRADA, pasado por el
        // controller como $ordenEntrada) — antes esta pantalla tenía su
        // propio $ordenEdicion hardcodeado acá, una segunda lista a
        // mano que quedó desactualizada la primera vez que se reordenó
        // ORDEN_ENTRADA (bug real reportado: "no veo cambios" — estaba
        // mirando esta pantalla, no la de carga rápida). Una sola fuente
        // de orden para las dos pantallas.
        $camposSinCabecera = $campos;
        unset($camposSinCabecera['empresa_id'], $camposSinCabecera['tipo_registro']);
        $camposEdicionOrdenados = $reordenarCampos($camposSinCabecera, $ordenEntrada);
        [$camposResto, $camposFlags] = $separarFlags($camposEdicionOrdenados);
        ?>
        <input type="hidden" name="empresa_id" value="<?= esc($valores['empresa_id'], 'attr') ?>">
        <input type="hidden" id="campo_tipo_registro" name="tipo_registro" value="<?= esc($valores['tipo_registro'], 'attr') ?>">
        <div class="carga-contexto">
          <div class="carga-empresa-activa">
            <span class="eyebrow">Empresa</span>
            <b><?= esc($empresaActiva['razon_social'] ?? '—') ?></b>
          </div>
          <div class="carga-empresa-activa">
            <span class="eyebrow">Libro</span>
            <b><?= esc($libroLabels[$valores['tipo_registro']] ?? $valores['tipo_registro']) ?></b>
          </div>
          <?php if ($posicionLista ?? null) : ?>
            <div class="carga-empresa-activa">
              <span class="eyebrow">En esta lista</span>
              <b><?= esc($posicionLista['posicion']) ?> de <?= esc($posicionLista['total']) ?></b>
            </div>
          <?php endif; ?>
          <div class="total-preview" style="flex:1;min-width:200px">
            <span style="font-size:12.5px;font-weight:600;color:var(--ink-700)">Total (gravado 10 + 5 + exento)</span>
            <span class="monto" id="totalPreview">0</span>
          </div>
        </div>
        <div class="carga-entrada <?= $modoDenso ? 'carga-entrada--densa' : '' ?>">
          <?php if ($modoDenso) : ?>
            <!-- mismo criterio que en modoRapido: dos columnas de corte
                 fijo, sin separar los checkboxes — ver el comentario de
                 $modoDenso arriba. -->
            <?php [$colIzquierda, $colDerecha] = $dividirEnDosColumnas($camposEdicionOrdenados, 'forma_pago_id'); ?>
            <div class="carga-densa-columnas">
              <div class="field-grid"><?= scaffold_campos($colIzquierda, $valores) ?></div>
              <div class="field-grid"><?= scaffold_campos($colDerecha, $valores) ?></div>
            </div>
          <?php else : ?>
            <div class="field-grid">
              <?= scaffold_campos($camposResto, $valores) ?>
            </div>
            <?php if ($camposFlags) : ?>
              <div class="carga-flags">
                <?= scaffold_campos($camposFlags, $valores) ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php $puedeAnular = ! $modoRapido && ($valores['estado'] ?? null) !== 'anulado' && ! ($modoVerificacion ?? false); ?>
      <div class="form-actions">
        <?php if ($puedeAnular) : ?>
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

<?php if ($puedeAnular) : ?>
  <!-- Mismo motivo de rechazo (ENUM motivo_rechazo) que dialogRechazo: anular
       también deja el comprobante en estado_verificacion=rechazado (ver
       CargaComprobantesController::anular()) para que salga de
       Pendientes/Aprobados y pase a la lista de Rechazados del hub. -->
  <dialog id="dialogAnulacion" style="border:none;border-radius:10px;padding:0;max-width:420px;width:90%">
    <form method="dialog" style="padding:20px">
      <h3 style="margin-top:0">Anular comprobante</h3>
      <p style="margin-top:0;color:var(--ink-500);font-size:13px">Si tiene un asiento generado, se revierte.</p>
      <div class="field">
        <label for="campoMotivoAnulacion">Motivo</label>
        <select id="campoMotivoAnulacion" style="width:100%">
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
        <label for="campoDetalleAnulacion">Detalle (opcional, obligatorio si es "Otro motivo")</label>
        <textarea id="campoDetalleAnulacion" style="width:100%" rows="2"></textarea>
      </div>
      <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end">
        <button type="button" class="btn btn-ghost" id="btnCancelarAnulacion">Cancelar</button>
        <button type="button" class="btn btn-primary" id="btnConfirmarAnulacion" style="background:var(--danger-600);border-color:var(--danger-600)">Anular</button>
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
      'cuenta'             => $valores['cuenta'] ?: '',
      'cuenta_grav_10_id'  => $valores['cuenta_grav_10_id'] ?: '',
      'cuenta_grav_5_id'   => $valores['cuenta_grav_5_id'] ?: '',
      'cuenta_exenta_id'   => $valores['cuenta_exenta_id'] ?: '',
      'cuenta_inversion_id' => $valores['cuenta_inversion_id'] ?: '',
  ]) : '{}' ?>;
  // "Cuenta" (config Compras/Ventas → fila "Cuenta") por libro — cambia
  // según tipo_registro, a diferencia de los defaults de arriba (fijos
  // por empresa) — ver actualizarCuentaLibro().
  const defaultsCuentaPorLibro = <?= $modoRapido ? json_encode($defaultsCuentaPorLibro) : '{}' ?>;
  // Identificador/medio de generación: viven en el grid principal (ver
  // CAMPOS_PERSISTENTES en el controller) pero, igual que antes cuando
  // vivían en la franja de contexto, NO se limpian entre un comprobante
  // y el siguiente — limpiarEntrada() los saltea explícitamente.
  const camposPersistentes = <?= $modoRapido ? json_encode($camposPersistentes ?? []) : '[]' ?>;
  const form            = document.getElementById('form-comprobante');
  const $ = (id) => document.getElementById('campo_' + id);

  // $(nombre).value alcanza para un <input>/<select>/hidden, pero NO
  // para un radio (Medio de generación/Condición de venta/Tipo de
  // identificador, ver scaffold_helper tipo 'radio'): $(nombre) ahí
  // resuelve al PRIMER radio del grupo (mismo id que tenía el <select>
  // de siempre, lo necesita el foco inicial y el Tab/Enter), y
  // ".value" en un radio puntual devuelve SU PROPIO value fijo, no cuál
  // está marcado — bug real encontrado: validarTimbradoSet() mandaba
  // siempre "autoimpresor" a la API de la SET sin importar que
  // estuviera marcado "Preimpreso", disparando un falso "Medio de
  // Generación no corresponde al timbrado consultado". valorDe() es el
  // reemplazo correcto de $(nombre).value en cualquier lado que
  // necesite el valor real (no el elemento) de un campo que podría ser
  // un grupo de radio.
  function valorDe(nombre) {
    const marcado = form.querySelector('input[name="' + nombre + '"]:checked');
    if (marcado) return marcado.value;

    const el = $(nombre);

    return el ? el.value : '';
  }

  // Gravado 10%/5%, Exento, Retenciones, Monto inversión (ver
  // scaffold_helper, tipo 'monto') ahora son un hidden (el que se
  // postea, dígitos crudos) + un texto visible con separador de miles
  // — factico.formatearMonto()/el wiring de [data-monto-target] en
  // app.js sincronizan los dos SOLO cuando la persona tipea en el
  // visible. Acá hace falta lo mismo para las dos escrituras
  // PROGRAMÁTICAS (cascada de montos, autocompletar por OCR): setear
  // el hidden a mano no actualiza su compañero visible, que se quedaría
  // mostrando el monto viejo aunque el valor real ya haya cambiado.
  const CAMPOS_MONTO = ['gravado_10', 'gravado_5', 'exento', 'retencion_iva', 'retencion_renta', 'monto_inversion'];

  function actualizarMonto(nombre, valorCrudo) {
    const hidden = $(nombre);
    const texto  = document.getElementById('campo_' + nombre + '_texto');
    const digitos = String(valorCrudo ?? '').replace(/\D/g, '');
    if (hidden) hidden.value = digitos;
    if (texto) texto.value = digitos ? factico.formatearMonto(digitos) : '';
  }

  // ORDEN_ENTRADA (curado en el controller) puede traer campos que ahora
  // son 'hidden' de verdad, sin compañero de texto (ver scaffold_helper y
  // CamposComprobante: cuenta_grav_10_id/5/exenta) — no son foqueables,
  // así que Enter/Tab los saltea, igual que ya hace el armado por DOM de
  // más abajo para el modo edición.
  ordenEntrada = ordenEntrada.filter((nombre) => {
    const el = $(nombre);
    return el && (el.type !== 'hidden' || document.getElementById(el.id + '_texto'));
  });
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
  // #form-comprobante) — mismo patrón que btnRechazar: pide motivo en un
  // <dialog> propio y hace un fetch directo con el token CSRF del form
  // principal. El endpoint también deja estado_verificacion=rechazado,
  // así que navegamos al siguiente comprobante de la lista de la que
  // vino (o al hub si no quedan más), igual que btnRechazar.
  const btnAnular = document.getElementById('btnAnular');
  if (btnAnular) {
    const dialogAnulacion       = document.getElementById('dialogAnulacion');
    const campoMotivoAnulacion  = document.getElementById('campoMotivoAnulacion');
    const campoDetalleAnulacion = document.getElementById('campoDetalleAnulacion');
    const btnConfirmarAnulacion = document.getElementById('btnConfirmarAnulacion');
    const btnCancelarAnulacion  = document.getElementById('btnCancelarAnulacion');

    btnAnular.addEventListener('click', () => dialogAnulacion.showModal());
    btnCancelarAnulacion.addEventListener('click', () => dialogAnulacion.close());

    btnConfirmarAnulacion.addEventListener('click', () => {
      if (campoMotivoAnulacion.value === 'otro' && ! campoDetalleAnulacion.value.trim()) {
        alert('Contá brevemente el motivo en el detalle.');
        return;
      }

      btnConfirmarAnulacion.disabled = true;

      const datos = new URLSearchParams({
        motivo_anulacion: campoMotivoAnulacion.value,
        motivo_anulacion_detalle: campoDetalleAnulacion.value,
        lista: '<?= esc($lista ?? '') ?>',
        periodo_verificacion: '<?= esc($periodoVerificacion ?? '') ?>',
        modal: '<?= ($modoEmbed ?? false) ? '1' : '' ?>',
      });

      fetch(btnAnular.dataset.url, {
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
            btnConfirmarAnulacion.disabled = false;
            alert(Object.values(res.errors || {})[0] || 'No se pudo anular.');
            return;
          }
          window.location.href = res.siguiente_url;
        })
        .catch(() => {
          btnConfirmarAnulacion.disabled = false;
          alert('Error de conexión al anular.');
        });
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
  // El CSS le pone cursor:zoom-in/zoom-out a la imagen (ver .foto-viewport
  // img en app.src.css) prometiendo que se puede hacer click directo
  // sobre la foto para hacer zoom — hacía falta conectar ese click,
  // antes solo funcionaba el botón.
  fotoPreview.addEventListener('click', () => fotoViewport.classList.toggle('zoomed'));

  // ---------- divisor arrastrable foto/formulario (pedido explícito) ----------
  // El ancho elegido se recuerda entre una carga y la siguiente (pedido
  // explícito, 2026-09-19) — mismo mecanismo que ya usa el sidebar
  // (localStorage, ver factico:sidebar en app.js): se guarda recién al
  // soltar el mouse (no en cada mousemove, que sería un montón de
  // escrituras) y se aplica de vuelta al cargar la página, antes de
  // que el usuario llegue a tocar el divisor.
  const cargaGrid    = document.querySelector('.carga-grid');
  const cargaResizer = document.getElementById('cargaResizer');
  if (cargaGrid && cargaResizer) {
    const CLAVE_ANCHO = 'factico:carga-izq';
    let arrastrando   = false;
    let ultimaFraccion = null;

    const aplicarFraccion = (fraccionIzq) => {
      cargaGrid.style.setProperty('--carga-izq', fraccionIzq + 'fr');
      cargaGrid.style.setProperty('--carga-der', (1 - fraccionIzq) + 'fr');
      ultimaFraccion = fraccionIzq;
    };

    const moverA = (clientX) => {
      const rect = cargaGrid.getBoundingClientRect();
      // límites: nunca dejar un panel por debajo del ~20% del ancho total,
      // para que no desaparezca por accidente al arrastrar de más.
      let fraccionIzq = (clientX - rect.left) / rect.width;
      fraccionIzq = Math.min(0.8, Math.max(0.2, fraccionIzq));
      aplicarFraccion(fraccionIzq);
    };

    try {
      const guardado = parseFloat(localStorage.getItem(CLAVE_ANCHO));
      if (! isNaN(guardado) && guardado >= 0.2 && guardado <= 0.8) aplicarFraccion(guardado);
    } catch (e) { /* localStorage bloqueado (modo privado, etc.) — sigue con el 50/50 de siempre */ }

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
      if (ultimaFraccion !== null) {
        try { localStorage.setItem(CLAVE_ANCHO, String(ultimaFraccion)); } catch (e) { /* idem arriba */ }
      }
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

        // La IA siempre devuelve DOS pares posibles: identificador/razon_social
        // (el emisor de la factura) y cliente_ruc/cliente_razon_social (a
        // quién se le factura). Cuál de los dos es "la contraparte" del
        // comprobante depende de si esta empresa está vendiendo o comprando
        // — en compras/egresos la contraparte es el emisor (proveedor); en
        // ventas/ingresos la empresa ES el emisor, así que la contraparte
        // es el cliente. Mismo criterio que ya usa el bot de Telegram
        // (ver ProcesadorFoto::armarBorrador()).
        const esVenta = $('tipo_registro') && ['ventas', 'ingresos'].includes($('tipo_registro').value);
        if (esVenta) {
          if (campos.cliente_ruc) campos.identificador = campos.cliente_ruc;
          if (campos.cliente_razon_social) campos.razon_social = campos.cliente_razon_social;
        }
        delete campos.cliente_ruc;
        delete campos.cliente_razon_social;

        for (const nombre in campos) {
          if (campos[nombre] === null || campos[nombre] === undefined) continue;

          if (CAMPOS_MONTO.includes(nombre)) {
            actualizarMonto(nombre, campos[nombre]);
            continue;
          }

          const el = $(nombre);
          if (el) el.value = campos[nombre];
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
      actualizarMonto('gravado_5', $('gravado_10').value);
      $('gravado_5').dispatchEvent(new Event('input'));
    });
  }
  if ($('gravado_5') && $('exento')) {
    $('gravado_5').addEventListener('input', () => {
      actualizarMonto('exento', $('gravado_5').value);
      calcularTotal();
    });
  }

  // ---------- identificador: autocompletar el dígito verificador del RUC ----------
  // Algoritmo real de la SET (módulo 11, básico 9): cada dígito del RUC
  // (de derecha a izquierda) se multiplica por 2,3,4,5,6,7,8,9,2,3...
  // en ciclo; el DV sale de 11 menos el resto de esa suma sobre 11 (si
  // el resto es 0 o 1, el DV es 0). Verificado contra RUC reales de la
  // base (1591666-9, 80015292-1, etc.) antes de confiar en esto.
  function calcularDvRuc(numero) {
    let total = 0;
    let mult  = 2;
    for (let i = numero.length - 1; i >= 0; i--) {
      total += parseInt(numero[i], 10) * mult;
      mult = mult === 9 ? 2 : mult + 1;
    }
    const dv = 11 - (total % 11);

    return dv >= 10 ? 0 : dv;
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
      let valor = $('identificador').value.trim();
      if (! valor) return;

      // Tipeó el RUC sin "-DV" — se lo completamos solos (ahorra un
      // paso). Solo cuando el tipo de identificador es RUC (una Cédula
      // no lleva este dígito) y el valor es puramente numérico, si no
      // ya tiene guión (con DV a mano, posiblemente corregido) y no se toca.
      if (valorDe('identificador_tipo') === 'ruc' && /^\d{5,9}$/.test(valor)) {
        valor = valor + '-' + calcularDvRuc(valor);
        $('identificador').value = valor;
      }

      fetch('<?= site_url('comprobantes/consultar-identificador') ?>/' + encodeURIComponent(valor))
        .then((r) => r.json())
        .then((res) => {
          if (res.razon_social) {
            const campoRazonSocial = $('razon_social');
            if (campoRazonSocial && (! campoRazonSocial.value || campoRazonSocial.value === razonSocialAutocompletada)) {
              campoRazonSocial.value = res.razon_social;
            }
            razonSocialAutocompletada = res.razon_social;
            const etiquetaFuente = { set: 'RUC ✓ SET', local: 'RUC ✓ ya cargado', padron: 'RUC ✓ padrón', historial: 'RUC ✓ ya cargado' };
            setBadge('identificador', etiquetaFuente[res.fuente] || 'RUC ✓ ya cargado', 'ok');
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
  // El timbrado SIEMPRE pertenece a quien emite el comprobante — en
  // compras/egresos eso coincide con la contraparte (campo identificador,
  // ver más abajo), pero en ventas/ingresos la que emite es ESTA empresa,
  // no el cliente que quedó en identificador. Sin esto, validarTimbradoSet()
  // termina consultando el timbrado contra el RUC del cliente y la SET
  // siempre lo rechaza ("el timbrado no corresponde al RUC invocado").
  // ruc y dv van en columnas separadas en empresas (a diferencia de
  // "identificador", que ya viaja como "numero-dv" en un solo string) —
  // ValidadorTimbrado exige el formato con guión, sin eso responde
  // directo "RUC inválido" sin llegar a consultar la SET.
  const EMPRESA_RUC = '<?= esc(($empresaActiva['ruc'] ?? '') && ($empresaActiva['dv'] ?? '') ? $empresaActiva['ruc'] . '-' . $empresaActiva['dv'] : '', 'js') ?>';

  function validarTimbradoSet() {
    const timbrado = $('timbrado') ? $('timbrado').value.trim() : '';
    if (! timbrado) return;

    const esVentaTimbrado = $('tipo_registro') && ['ventas', 'ingresos'].includes($('tipo_registro').value);
    const identificadorEmisor = esVentaTimbrado ? EMPRESA_RUC : ($('identificador') ? $('identificador').value : '');

    const qs = new URLSearchParams({
      identificador:      identificadorEmisor,
      timbrado:           timbrado,
      numero_comprobante: $('numero_comprobante') ? $('numero_comprobante').value.trim() : '',
      fecha_emision:      $('fecha_emision') ? $('fecha_emision').value : '',
      medio_generacion:   valorDe('medio_generacion'),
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

  // el reverso de elementoDe(): dado el elemento con foco (puede ser el
  // compañero de texto de un datalist/cuenta, que no tiene name propio),
  // encontrar el name real que espera ordenEntrada. Sin esto, apretar
  // Enter parado en "Cuenta" (o cualquier cuenta_grav_*) con algo ya
  // cargado no calzaba en ordenEntrada.indexOf() y el Enter caía al
  // comportamiento nativo del navegador (submit del form) en vez de
  // pasar al siguiente campo — bug real, se veía al usar Enter para
  // recorrer los campos con "Cuenta" ya precargada.
  function nombreDe(el) {
    if (el.name) return el.name;
    if (el.id && el.id.endsWith('_texto')) {
      const hidden = document.getElementById(el.id.slice(0, -6));
      if (hidden) return hidden.name;
    }
    return '';
  }

  if (! modoRapido) {
    // orden real de tabulación en pantalla: todos los campos con name
    // dentro de .carga-entrada (field-grid + carga-flags), en el orden en
    // que el HTML los renderiza — no hace falta curarlo a mano como
    // ORDEN_ENTRADA porque acá se muestran todos los campos, no un
    // subconjunto elegido para carga rápida. Un campo datalist/cuenta
    // (ver scaffold_helper) es un <input type=hidden> por debajo — se
    // mantiene en la lista (por su name real) mientras tenga compañero
    // de texto visible; elementoDe() ya sabe pararse en ese compañero
    // para el foco, si no el Enter se saltaba esos campos. Un grupo de
    // radio (ver scaffold_helper, tipo 'radio': Medio de generación,
    // Condición de venta) son VARIOS <input> con el MISMO name — sin el
    // dedupe de abajo, ese name quedaba dos veces seguidas acá y
    // ordenEntrada.indexOf() siempre encontraba la PRIMERA (elementoDe()
    // volvía al primer radio del grupo en vez de avanzar) — bug real,
    // Enter se quedaba trabado en el primer radio de cada grupo.
    ordenEntrada = Array.from(document.querySelectorAll('.carga-entrada [name]'))
      .filter((el) => el.type !== 'hidden' || document.getElementById(el.id + '_texto'))
      .map((el) => el.name)
      .filter((nombre, i, arr) => arr.indexOf(nombre) === i);
  }

  // Foco inicial al abrir el Super Formulario, para arrancar a
  // tipear/revisar de una sin tocar el mouse. Medio de generación en
  // los dos modos (pedido explícito, 2026-09-18: antes edición/
  // verificación —incluido el modal del hub— arrancaba en RUC/CI; se
  // unificó con carga rápida, que es el primer campo del grid ahora).
  if ($('medio_generacion')) {
    $('medio_generacion').focus();
  } else if ($('identificador')) {
    $('identificador').focus();
  }

  // Flecha abajo/arriba también recorren ordenEntrada (pedido
  // explícito, 2026-09-19: "cuando se apriete tecla abajo en Exento que
  // pase a Forma de pago") — mismo mecanismo que Enter (nombreDe()/
  // elementoDe()/ordenEntrada), solo que Arriba puede ir hacia atrás
  // (Enter nunca retrocede) y ninguna de las dos dispara guardado en el
  // último campo (eso lo sigue haciendo solo Enter).
  //
  // NO se intercepta arriba/abajo cuando el control enfocado ya le da
  // un uso nativo útil a esa misma tecla: en un <select> cambia de
  // opción — pisar eso lo dejaría inutilizable con teclado.
  // <input type=date> SÍ se navega (pedido explícito, 2026-09-19): sin
  // el preventDefault de más abajo, arriba/abajo suma/resta un día al
  // segmento enfocado en vez de pasar de campo, que es justamente lo
  // que no se quiere acá.
  //
  // Los radio (Medio de generación/Condición de venta/Tipo de
  // identificador) TAMBIÉN se navegan con arriba/abajo (pedido
  // explícito, 2026-09-19: "que evite cambiar de estado, solo cuando se
  // presione derecha o izquierda que cambie de estado") — el navegador
  // por default usa las 4 flechas para moverse DENTRO del grupo y
  // cambiar cuál está marcado; solo interceptamos arriba/abajo (nunca
  // agregamos un listener para izquierda/derecha), así que esas dos
  // siguen 100% nativas y solo esas cambian el valor marcado.
  function esNavegable(el) {
    return el.tagName !== 'SELECT';
  }

  form.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      const nombre = nombreDe(e.target);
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

      return;
    }

    if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
    if (! esNavegable(e.target)) return;

    const nombre = nombreDe(e.target);
    const idx    = ordenEntrada.indexOf(nombre);
    if (idx === -1) return;

    const idxDestino = idx + (e.key === 'ArrowDown' ? 1 : -1);
    if (idxDestino < 0 || idxDestino >= ordenEntrada.length) return;

    e.preventDefault();

    const destino = elementoDe(ordenEntrada[idxDestino]);
    if (destino) destino.focus();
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

  // ---------- fondo de TODA la tarjeta del formulario según el libro
  // (COMPRA/VENTA/INGRESO/EGRESO) — de un vistazo, sin leer el select,
  // en qué libro se está cargando (ver .carga-form-card.tipo-* en
  // app.src.css). Pedido explícito 2026-09-19: antes era solo la franja
  // de contexto de arriba (ya no existe en este modo, ver más arriba);
  // ahora es toda la tarjeta. No se limpia entre un comprobante y el
  // siguiente, así que se actualiza solo cuando el libro realmente
  // cambia. ----------
  const cargaFormCard = document.querySelector('.carga-form-card');
  function actualizarColorContexto() {
    if (! cargaFormCard || ! $('tipo_registro')) return;
    cargaFormCard.className = 'carga-form-card tipo-' + $('tipo_registro').value;
  }
  if ($('tipo_registro')) $('tipo_registro').addEventListener('change', actualizarColorContexto);
  actualizarColorContexto();

  // ---------- "Cuenta" (config Compras/Ventas → fila "Cuenta") sigue al
  // libro elegido: cambiar Tipo de registro reacomoda la sugerencia
  // (Compras sugiere una cuenta, Ventas otra). Si esta empresa todavía
  // no configuró esa fila para el libro elegido, cae al viejo default
  // por balde de la ficha de Empresa (defaultsSelect.cuenta_grav_10_id)
  // — mismo orden que ya usa el server (ver CargaComprobantesController::
  // nuevo()), para no pisar al cargar la página con un valor distinto
  // al que ya vino armado desde el server. También pisa los 3 baldes
  // de abajo (son readonly — ver CamposComprobante — solo siguen a
  // "Cuenta", ya no tienen default propio) para que no se queden
  // mostrando la cuenta del libro anterior al cambiar Tipo de registro
  // (bug real reportado: "no estira" lo configurado en la card). ----------
  function actualizarCuentaLibro() {
    const cuentaTexto = document.getElementById('campo_cuenta_texto');
    if (! $('tipo_registro') || ! $('cuenta') || ! cuentaTexto) return;

    const datos    = defaultsCuentaPorLibro[$('tipo_registro').value];
    const id       = datos ? datos.id : (defaultsSelect.cuenta_grav_10_id || '');
    const catalogo = cuentaTexto._cuentaCatalogo || {};
    const texto    = id ? (catalogo[id] || '') : '';

    $('cuenta').value = id;
    cuentaTexto.value = texto;

    (cuentaTexto.dataset.cuentaEspejo || '').split(',').filter(Boolean).forEach((destId) => {
      const hidden  = document.getElementById(destId);
      const visible = document.getElementById(destId + '_texto');
      if (hidden) hidden.value = id;
      if (visible) visible.value = texto;
    });
  }
  if ($('tipo_registro')) $('tipo_registro').addEventListener('change', actualizarCuentaLibro);

  // tanto el Enter en el último campo como un click en "Guardar" pasan
  // por acá — un solo camino para guardar y seguir cargando
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    guardarYContinuar();
  });

  function limpiarEntrada() {
    ordenEntrada.forEach((nombre) => {
      // identificador_tipo/medio_generacion: pedido explícito de que
      // sigan sin limpiarse entre un comprobante y el siguiente, igual
      // que cuando vivían en la franja de contexto (ver
      // CAMPOS_PERSISTENTES en el controller).
      if (camposPersistentes.includes(nombre)) return;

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
        // cuenta_grav_10_id/etc (ver scaffold_helper 'cuenta') son un
        // <input type=hidden> por debajo — hay que refrescar también el
        // texto visible, si no queda mostrando la cuenta del comprobante
        // anterior aunque el valor real ya haya vuelto al default.
        if (el.type === 'hidden') {
          const texto = document.getElementById(el.id + '_texto');
          if (texto) texto.value = (texto._cuentaCatalogo && texto._cuentaCatalogo[el.value]) || '';
        }
      } else {
        el.value = '';
        // datalist (ej. categoría, si algún día vuelve al loop): el
        // <input> de texto visible (el que busca) es un elemento aparte
        // del hidden que se limpió arriba.
        const texto = document.getElementById(el.id + '_texto');
        if (texto) texto.value = '';
      }
    });
    // "Cuenta" ya no pasa por el loop de arriba (cuenta_grav_10_id/5/
    // exenta son 'hidden' de verdad, sin compañero de texto — ver el
    // filtro de ordenEntrada más arriba), así que hay que refrescarla
    // (y sus 3 espejos) a mano acá, si no el segundo comprobante de la
    // carga rápida se quedaba con la cuenta del comprobante anterior.
    actualizarCuentaLibro();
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
