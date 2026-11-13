<?php
$esNueva = empty($valores['id']);
$v       = static fn (string $campo, $default = '') => old($campo, $valores[$campo] ?? $default);
$vc      = static fn (string $campo) => old($campo, $valores[$campo] ?? null) ? 'checked' : '';
$logoUrl = $esNueva ? null : empresa_logo_url($valores);
// Para el selector de color de la ficha, si la empresa todavía no eligió
// ninguno, se pre-selecciona el primero de la paleta (no el teal de marca
// por defecto de empresa_color() — ese no es una opción elegible acá).
$colorPrimario   = $v('color', $paleta[0]);
// El secundario arranca igual al primario: así el degradé colapsa a un
// solo color hasta que alguien elija uno distinto a propósito.
$colorSecundario = $v('color_secundario', $colorPrimario);

// Fondo del sidebar: a diferencia de los colores de arriba, es opcional
// de verdad — por defecto esta empresa hereda el del estudio (null), y
// el checkbox de abajo es lo único que decide si se manda un valor.
$tieneFondoPropio = ! $esNueva && empresa_fondo_sidebar($valores) !== null;
$fondoSidebar     = old('color_fondo_sidebar', empresa_fondo_sidebar($valores) ?? '#151a21');
$opacidadSidebar  = old('opacidad_fondo_sidebar', empresa_opacidad_sidebar($valores) ?? 100);
$imagenSidebarUrl = $esNueva ? null : empresa_imagen_sidebar_url($valores);
?>
<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div>
    <h1><?= $esNueva ? 'Nueva empresa' : 'Configuración · ' . esc($valores['razon_social']) ?></h1>
    <p><?= $esNueva ? 'Los datos se organizan en pestañas para que el alta entre en una sola pantalla' : 'La misma ficha de alta, ahora editable — logo y color incluidos' ?></p>
  </div>
</div>

<div class="form-card">
  <?php /* novalidate: con pestañas, un campo inválido en una pestaña oculta
           no puede mostrar el globo de validación nativo del navegador y
           bloquea el submit sin avisar nada — la validación real ya la
           hace el servidor (ver EmpresasController::reglas()). */ ?>
  <form action="<?= esc($accion) ?>" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>

    <div class="tabs">
      <div class="tab active" data-tab="t1">Datos generales</div>
      <div class="tab" data-tab="t2">Régimen fiscal</div>
      <div class="tab" data-tab="t3">Accesos a portales</div>
      <div class="tab" data-tab="t4">Identidad visual</div>
    </div>

    <div class="tab-panel active" id="t1">
      <div class="field-grid">
        <div class="field">
          <label for="campo_razon_social">Razón social</label>
          <input type="text" id="campo_razon_social" name="razon_social" value="<?= esc($v('razon_social')) ?>" placeholder="Ej: Ferretería San Roque S.A." required>
        </div>
        <div class="field">
          <label for="campo_ruc">RUC</label>
          <input type="text" id="campo_ruc" name="ruc" value="<?= esc($v('ruc')) ?>" placeholder="80012345">
        </div>
        <div class="field">
          <label for="campo_dv">Dígito verificador</label>
          <input type="text" id="campo_dv" name="dv" value="<?= esc($v('dv')) ?>" placeholder="6">
        </div>
        <div class="field">
          <label for="campo_estado">Estado</label>
          <select id="campo_estado" name="estado" required>
            <option value="activo" <?= $v('estado', 'activo') === 'activo' ? 'selected' : '' ?>>Activo</option>
            <option value="inactivo" <?= $v('estado') === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
          </select>
        </div>
        <div class="field">
          <label for="campo_telefono">Teléfono</label>
          <input type="text" id="campo_telefono" name="telefono" value="<?= esc($v('telefono')) ?>" placeholder="0981 000 000">
        </div>
        <div class="field">
          <label for="campo_correo">Correo de contacto</label>
          <input type="email" id="campo_correo" name="correo" value="<?= esc($v('correo')) ?>" placeholder="contacto@empresa.com.py">
        </div>
      </div>
    </div>

    <div class="tab-panel" id="t2">
      <div class="field-grid">
        <div class="field field-checkbox">
          <input type="checkbox" id="campo_iva_afecto" name="iva_afecto" value="1" <?= $vc('iva_afecto') ?>>
          <label for="campo_iva_afecto" style="margin:0">Afecto a IVA</label>
        </div>
        <div class="field">
          <label for="campo_iva_vto">Día de vencimiento IVA</label>
          <input type="number" id="campo_iva_vto" name="iva_vto" min="1" max="31" value="<?= esc($v('iva_vto')) ?>" placeholder="Ej: 15">
        </div>
        <div class="field field-checkbox">
          <input type="checkbox" id="campo_irp_afecto" name="irp_afecto" value="1" <?= $vc('irp_afecto') ?>>
          <label for="campo_irp_afecto" style="margin:0">Afecto a IRP</label>
        </div>
        <div class="field field-checkbox">
          <input type="checkbox" id="campo_irp_rsp_afecto" name="irp_rsp_afecto" value="1" <?= $vc('irp_rsp_afecto') ?>>
          <label for="campo_irp_rsp_afecto" style="margin:0">IRP — Responsabilidad</label>
        </div>
        <div class="field">
          <label for="campo_regimen_renta">Régimen de renta (IRE)</label>
          <select id="campo_regimen_renta" name="regimen_renta">
            <option value="ninguno" <?= $v('regimen_renta', 'ninguno') === 'ninguno' ? 'selected' : '' ?>>Ninguno</option>
            <option value="ire_general" <?= $v('regimen_renta') === 'ire_general' ? 'selected' : '' ?>>IRE General</option>
            <option value="ire_simple" <?= $v('regimen_renta') === 'ire_simple' ? 'selected' : '' ?>>IRE SIMPLE</option>
            <option value="ire_resimple" <?= $v('regimen_renta') === 'ire_resimple' ? 'selected' : '' ?>>IRE RESIMPLE</option>
          </select>
        </div>
        <div class="field span-2"><p class="hint">Estos datos determinan qué vencimientos calcula el dashboard del estudio para esta empresa.</p></div>
        <?php if (! $esNueva) : ?>
          <div class="field span-2"><p class="hint">Los valores por defecto de "Cargar comprobante" (Afecta IVA/IRE/IRP, forma de pago, cuentas de imputación) y los timbrados de venta se configuran en <a href="<?= site_url('empresas/' . $valores['id'] . '/configuracion-contable') ?>" style="color:var(--ink-700)">Configuración de carga de comprobantes</a>.</p></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="tab-panel" id="t3">
      <?php
        // Value real (ya descifrado por Empresa::descifrarCredenciales al
        // cargar $valores) — a diferencia del resto del form, acá SÍ se
        // manda el valor al input: el estudio necesita poder copiar la
        // clave tal cual para pegarla en el portal de la SET, no alcanza
        // con saber que "hay algo" cargado (pedido explícito).
        $portales = [
          'marangatu_pass' => 'Clave Marangatú',
          'ips_rei_pass'   => 'Clave IPS REI',
          'siara_pass'     => 'Clave SIARA',
          'hechauka_pass'  => 'Clave Hechauka',
          'mt_reop_pass'   => 'Clave MT REOP',
          'seprelad_pass'  => 'Clave SEPRELAD',
        ];
      ?>
      <div class="field-grid">
        <?php foreach ($portales as $campo => $label): $idCampo = 'campo_' . $campo; ?>
          <div class="field">
            <label for="<?= $idCampo ?>"><?= esc($label) ?></label>
            <div class="password-reveal">
              <input type="password" id="<?= $idCampo ?>" name="<?= $campo ?>" value="<?= esc($valores[$campo] ?? '') ?>" placeholder="<?= $esNueva ? '' : 'Sin cargar' ?>" autocomplete="off">
              <?php if (! $esNueva && ! empty($valores[$campo])): ?>
                <button type="button" class="icon-btn" title="Mostrar" aria-pressed="false" onclick="factico.togglePassword('<?= $idCampo ?>', this)">
                  <svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M2 10s3-6 8-6 8 6 8 6-3 6-8 6-8-6-8-6Z"/><circle cx="10" cy="10" r="2.3"/></svg>
                </button>
                <button type="button" class="icon-btn" title="Copiar" onclick="factico.copyPassword('<?= $idCampo ?>', this)">
                  <svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="7" y="7" width="10" height="10" rx="1.5"/><path d="M4.5 13.5H4a1.5 1.5 0 0 1-1.5-1.5V4A1.5 1.5 0 0 1 4 2.5h8A1.5 1.5 0 0 1 13.5 4v.5"/></svg>
                </button>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <div class="field span-2"><p class="hint">Los accesos se guardan cifrados. Usá el ícono del ojo para ver la clave y el de copiar para pegarla directo en el portal. Dejar una clave en blanco al editar conserva la actual.</p></div>
        <div class="field field-checkbox">
          <input type="checkbox" id="campo_marangatu_imputacion_automatica" name="marangatu_imputacion_automatica" value="1" <?= $vc('marangatu_imputacion_automatica') ?>>
          <label for="campo_marangatu_imputacion_automatica" style="margin:0">Imputar comprobantes de Marangatú automáticamente (bot mensual)</label>
        </div>
        <div class="field">
          <label for="campo_marangatu_obligacion_imputacion">Obligación destino al imputar</label>
          <select id="campo_marangatu_obligacion_imputacion" name="marangatu_obligacion_imputacion">
            <option value="">Automático</option>
            <option value="iva_general" <?= $v('marangatu_obligacion_imputacion') === 'iva_general' ? 'selected' : '' ?>>Sólo IVA General</option>
            <option value="irp_rsp" <?= $v('marangatu_obligacion_imputacion') === 'irp_rsp' ? 'selected' : '' ?>>Sólo IRP-RSP</option>
            <option value="ire" <?= $v('marangatu_obligacion_imputacion') === 'ire' ? 'selected' : '' ?>>Sólo IRE</option>
            <option value="no_imputar" <?= $v('marangatu_obligacion_imputacion') === 'no_imputar' ? 'selected' : '' ?>>No Imputar</option>
          </select>
        </div>
        <div class="field span-2"><p class="hint">Cada inicio de mes (día 5), si está activo, el bot entra a Marangatú, descarga el detalle de Compras y Ventas del período recién cerrado para traerlo a Comprobantes, y además imputa esos comprobantes como "Imputar todo" ante el SET. La(s) obligación(es) destino (IVA General/IRP-RSP/IRE) se detectan solas desde el perfil del contribuyente en Marangatú — si el cliente tiene varias activas a la vez (ej. IVA General e IRP-RSP), se tildan todas. "Obligación destino al imputar" solo hace falta si querés forzar una distinta (o una sola) a lo detectado. Elegir "No Imputar" acá salta la imputación a propósito para esta empresa (igual se descarga el detalle).</p></div>
      </div>
    </div>

    <div class="tab-panel" id="t4">
      <div class="field-grid">
        <div class="field span-2">
          <label>Logo</label>
          <div class="logo-drop">
            <div class="prev" id="logoPrev" onclick="document.getElementById('logoFile').click()"
                 data-has-photo="<?= $logoUrl ? '1' : '0' ?>"
                 style="<?= $logoUrl ? 'background-image:url(' . esc($logoUrl, 'attr') . ')' : 'background:' . esc($colorPrimario, 'attr') ?>">
              <?= $logoUrl ? '' : esc($esNueva ? '' : empresa_iniciales($valores['razon_social'])) ?>
            </div>
            <input type="file" id="logoFile" name="logo" accept="image/*" style="display:none">
            <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('logoFile').click()"><?= $logoUrl ? 'Cambiar logo' : 'Subir logo' ?></button>
            <span class="hint" id="logoHint"><?= $logoUrl ? 'Logo actual. Subí uno nuevo para actualizar el color sugerido.' : 'PNG, JPG o SVG. El color primario se sugiere automáticamente a partir del logo.' ?></span>
          </div>
          <div data-logo-upload='{"file":"logoFile","prev":"logoPrev","hint":"logoHint","suggestedWrap":"suggestedWrap","suggestedSwatch":"suggestedSwatch","colorField":"color_row"}'></div>
        </div>

        <div class="field span-2" id="color_row">
          <div class="swatch-block" id="suggestedWrap" hidden>
            <div class="eyebrow">Sugerido del logo</div>
            <div class="swatch suggested" id="suggestedSwatch"></div>
          </div>
          <label>Color primario</label>
          <div class="color-row">
            <div class="swatches">
              <?php foreach ($paleta as $hex): ?>
                <div class="swatch <?= strcasecmp($hex, $colorPrimario) === 0 ? 'selected' : '' ?>" style="background:<?= esc($hex, 'attr') ?>" data-color="<?= esc($hex, 'attr') ?>" onclick="factico.setColor('color', this.dataset.color, this)"></div>
              <?php endforeach; ?>
            </div>
            <input type="color" class="color-native" value="<?= esc($colorPrimario, 'attr') ?>" title="Elegir cualquier color" oninput="factico.setColor('color', this.value, null)">
          </div>
          <input type="hidden" id="color_input" name="color" value="<?= esc($colorPrimario, 'attr') ?>">
          <span class="hint">El color principal de la empresa — sidebar, encabezado y avatar en todo el sistema.</span>
        </div>

        <div class="field span-2" id="color_secundario_row">
          <label>Color secundario</label>
          <div class="color-row">
            <div class="swatches">
              <?php foreach ($paleta as $hex): ?>
                <div class="swatch <?= strcasecmp($hex, $colorSecundario) === 0 ? 'selected' : '' ?>" style="background:<?= esc($hex, 'attr') ?>" data-color="<?= esc($hex, 'attr') ?>" onclick="factico.setColor('color_secundario', this.dataset.color, this)"></div>
              <?php endforeach; ?>
            </div>
            <input type="color" class="color-native" value="<?= esc($colorSecundario, 'attr') ?>" title="Elegir cualquier color" oninput="factico.setColor('color_secundario', this.value, null)">
          </div>
          <input type="hidden" id="color_secundario_input" name="color_secundario" value="<?= esc($colorSecundario, 'attr') ?>">
          <span class="hint">Opcional — combina en degradé con el primario en el avatar y el sidebar activo. Dejalo igual al primario para un color sólido.</span>
        </div>

        <div class="field span-2">
          <label>Degradé primario/secundario</label>
          <div class="gradient-preview" id="gradientPreview"></div>
        </div>

        <div class="field span-2"><hr style="border:none;border-top:1px solid var(--line);margin:4px 0 8px"></div>

        <div class="field span-2 field-checkbox">
          <input type="checkbox" id="personalizarFondoSidebar" <?= $tieneFondoPropio ? 'checked' : '' ?> onchange="factico.toggleFondoSidebarEmpresa(this.checked)">
          <label for="personalizarFondoSidebar" style="margin:0">Personalizar el fondo del sidebar para esta empresa</label>
        </div>
        <div class="field span-2">
          <p class="hint" style="margin:-6px 0 0">Si lo dejás apagado, esta empresa usa el mismo fondo de sidebar que configuraste en Estudio → Apariencia.</p>
        </div>

        <div id="fondoSidebarEmpresaBlock" style="display:<?= $tieneFondoPropio ? 'contents' : 'none' ?>">
          <div class="field span-2" id="color_fondo_sidebar_row">
            <label>Fondo del sidebar</label>
            <div class="color-row">
              <div class="swatches">
                <?php foreach ($paletaSidebar as $opcion): ?>
                  <div class="swatch <?= strcasecmp($opcion['hex'], $fondoSidebar) === 0 ? 'selected' : '' ?>" style="background:<?= esc($opcion['hex'], 'attr') ?>; <?= $opcion['hex'] === '#ffffff' ? 'border-color:var(--line-strong)' : '' ?>" data-color="<?= esc($opcion['hex'], 'attr') ?>" title="<?= esc($opcion['label']) ?>" onclick="factico.setColor('color_fondo_sidebar', this.dataset.color, this)"></div>
                <?php endforeach; ?>
              </div>
              <input type="color" class="color-native" value="<?= esc($fondoSidebar, 'attr') ?>" title="Elegir cualquier color" oninput="factico.setColor('color_fondo_sidebar', this.value, null)">
            </div>
            <input type="hidden" id="color_fondo_sidebar_input" name="color_fondo_sidebar" value="<?= $tieneFondoPropio ? esc($fondoSidebar, 'attr') : '' ?>">
          </div>

          <div class="field span-2">
            <label for="opacidad_fondo_sidebar_input">Opacidad del fondo</label>
            <div class="range-row">
              <input type="range" id="opacidad_fondo_sidebar_input" name="opacidad_fondo_sidebar" min="20" max="100" step="5" value="<?= esc((string) $opacidadSidebar, 'attr') ?>" oninput="factico.updateOpacidadLabel(this.value)">
              <span class="range-label" id="opacidadLabel"><?= esc((string) $opacidadSidebar) ?>%</span>
            </div>
          </div>

          <div class="field span-2">
            <label>Imagen de fondo (opcional)</label>
            <div class="logo-drop">
              <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('imagenSidebarFile').click()"><?= $imagenSidebarUrl ? 'Cambiar imagen' : 'Subir imagen' ?></button>
              <input type="file" id="imagenSidebarFile" name="imagen_fondo_sidebar" accept="image/*" style="display:none">
              <?php if ($imagenSidebarUrl): ?>
                <label class="field-checkbox" style="margin:0">
                  <input type="checkbox" name="quitar_imagen_fondo_sidebar" value="1">
                  <span style="font-size:12.5px;color:var(--ink-700)">Quitar la imagen actual</span>
                </label>
              <?php endif; ?>
              <span class="hint">Se muestra detrás del color, con el color como velo encima para que el texto siga siendo legible.</span>
            </div>
          </div>

          <div class="field span-2">
            <label>Vista previa del sidebar</label>
            <div class="sidebar-mock" id="sidebarPreview" data-img-url="<?= $imagenSidebarUrl ? esc($imagenSidebarUrl, 'attr') : '' ?>">
              <div class="mock-brand" data-preview-fg>FACTICO</div>
              <div class="mock-item" data-preview-fg>Dashboard</div>
              <div class="mock-item" data-preview-active data-preview-fg>Comprobantes</div>
              <div class="mock-item" data-preview-fg>Documentos</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="form-actions">
      <a href="<?= site_url($esNueva ? 'empresas' : 'empresas/' . $valores['id'] . '/editar') ?>" class="btn btn-ghost"><?= $esNueva ? 'Cancelar' : 'Descartar cambios' ?></a>
      <button type="submit" class="btn btn-primary"><?= $esNueva ? 'Guardar empresa' : 'Guardar cambios' ?></button>
    </div>
  </form>
</div>

<?php if (! $esNueva): ?>
  <p style="margin-top:16px"><a href="<?= site_url('empresas/' . $valores['id'] . '/cuentas') ?>" style="font-size:13px;font-weight:600;color:var(--ink-500);text-decoration:none">Ver plan de cuentas de esta empresa →</a></p>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>factico.wireFondoSidebarUpload('imagenSidebarFile');</script>
<script>
(function () {
  const campoRuc    = document.getElementById('campo_ruc');
  const campoDv     = document.getElementById('campo_dv');
  const campoIvaVto = document.getElementById('campo_iva_vto');

  if (! campoRuc) return;

  // Mismo algoritmo real de la SET (módulo 11, básico 9) que ya usa
  // "Cargar comprobante" — ver su comentario para la explicación completa
  // y los RUC reales contra los que se verificó.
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

  // Calendario perpetuo de vencimiento de IVA (pedido explícito, imagen
  // de la SET/Marangatú): el día depende solo del ÚLTIMO dígito del RUC
  // (sin el DV) — 0→7, 1→9, 2→11 ... 9→25, siempre +2 días por dígito.
  function calcularDiaVencimientoIva(numero) {
    const ultimoDigito = parseInt(numero[numero.length - 1], 10);

    return 7 + (ultimoDigito * 2);
  }

  campoRuc.addEventListener('blur', () => {
    const ruc = campoRuc.value.trim();
    if (! /^\d+$/.test(ruc)) return;

    // Solo completa lo que esté vacío — si ya hay un DV o un día
    // cargados (a mano, o de una carga anterior), no se pisan.
    if (campoDv && ! campoDv.value.trim()) {
      campoDv.value = calcularDvRuc(ruc);
    }
    if (campoIvaVto && ! campoIvaVto.value.trim()) {
      campoIvaVto.value = calcularDiaVencimientoIva(ruc);
    }
  });
})();
</script>
<?= $this->endSection() ?>
