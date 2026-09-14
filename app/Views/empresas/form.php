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
        <div class="field span-2"><p class="hint">Estos datos determinan qué vencimientos calcula el dashboard del estudio para esta empresa.</p></div>

        <div class="field span-2" style="margin-top:6px"><b style="font-size:12.5px;color:var(--ink-700)">Valores por defecto al cargar comprobantes</b></div>
        <div class="field field-checkbox">
          <input type="checkbox" id="campo_default_afecta_iva" name="default_afecta_iva" value="1" <?= $vc('default_afecta_iva') ?: ($esNueva ? 'checked' : '') ?>>
          <label for="campo_default_afecta_iva" style="margin:0">Afecta IVA</label>
        </div>
        <div class="field field-checkbox">
          <input type="checkbox" id="campo_default_afecta_ire" name="default_afecta_ire" value="1" <?= $vc('default_afecta_ire') ?>>
          <label for="campo_default_afecta_ire" style="margin:0">Afecta IRE</label>
        </div>
        <div class="field field-checkbox">
          <input type="checkbox" id="campo_default_afecta_irp" name="default_afecta_irp" value="1" <?= $vc('default_afecta_irp') ?>>
          <label for="campo_default_afecta_irp" style="margin:0">Afecta IRP</label>
        </div>
        <div class="field field-checkbox">
          <input type="checkbox" id="campo_default_moneda_extranjera" name="default_moneda_extranjera" value="1" <?= $vc('default_moneda_extranjera') ?>>
          <label for="campo_default_moneda_extranjera" style="margin:0">Moneda extranjera</label>
        </div>
        <div class="field field-checkbox">
          <input type="checkbox" id="campo_default_no_imputa" name="default_no_imputa" value="1" <?= $vc('default_no_imputa') ?>>
          <label for="campo_default_no_imputa" style="margin:0">No imputa</label>
        </div>
        <div class="field">
          <label for="campo_default_forma_pago_id">Forma de pago</label>
          <select id="campo_default_forma_pago_id" name="default_forma_pago_id">
            <option value="">Sin default</option>
            <?php foreach ($formasPago as $valor => $texto) : ?>
              <option value="<?= esc((string) $valor, 'attr') ?>" <?= $v('default_forma_pago_id') == $valor ? 'selected' : '' ?>><?= esc($texto) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if (! empty($cuentasContables)) : ?>
          <div class="field">
            <label for="campo_default_cuenta_grav_10_id">Cuenta gravado 10%</label>
            <select id="campo_default_cuenta_grav_10_id" name="default_cuenta_grav_10_id">
              <option value="">Sin default</option>
              <?php foreach ($cuentasContables as $valor => $texto) : ?>
                <option value="<?= esc((string) $valor, 'attr') ?>" <?= $v('default_cuenta_grav_10_id') == $valor ? 'selected' : '' ?>><?= esc($texto) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="campo_default_cuenta_grav_5_id">Cuenta gravado 5%</label>
            <select id="campo_default_cuenta_grav_5_id" name="default_cuenta_grav_5_id">
              <option value="">Sin default</option>
              <?php foreach ($cuentasContables as $valor => $texto) : ?>
                <option value="<?= esc((string) $valor, 'attr') ?>" <?= $v('default_cuenta_grav_5_id') == $valor ? 'selected' : '' ?>><?= esc($texto) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="campo_default_cuenta_exenta_id">Cuenta exento</label>
            <select id="campo_default_cuenta_exenta_id" name="default_cuenta_exenta_id">
              <option value="">Sin default</option>
              <?php foreach ($cuentasContables as $valor => $texto) : ?>
                <option value="<?= esc((string) $valor, 'attr') ?>" <?= $v('default_cuenta_exenta_id') == $valor ? 'selected' : '' ?>><?= esc($texto) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php else : ?>
          <div class="field span-2"><p class="hint">Las cuentas de imputación por defecto (gravado 10%/5%/exento) se pueden elegir una vez que esta empresa tenga plan de cuentas cargado.</p></div>
        <?php endif; ?>
        <div class="field span-2"><p class="hint">Se usan para precargar el formulario de "Cargar comprobante" — se pueden ajustar comprobante por comprobante igual.</p></div>
      </div>
    </div>

    <div class="tab-panel" id="t3">
      <div class="field-grid">
        <div class="field"><label for="campo_marangatu_pass">Clave Marangatú</label><input type="password" id="campo_marangatu_pass" name="marangatu_pass" placeholder="<?= $esNueva ? '' : '•••••••• (sin cambios)' ?>"></div>
        <div class="field"><label for="campo_ips_rei_pass">Clave IPS REI</label><input type="password" id="campo_ips_rei_pass" name="ips_rei_pass" placeholder="<?= $esNueva ? '' : '•••••••• (sin cambios)' ?>"></div>
        <div class="field"><label for="campo_siara_pass">Clave SIARA</label><input type="password" id="campo_siara_pass" name="siara_pass" placeholder="<?= $esNueva ? '' : '•••••••• (sin cambios)' ?>"></div>
        <div class="field"><label for="campo_hechauka_pass">Clave Hechauka</label><input type="password" id="campo_hechauka_pass" name="hechauka_pass" placeholder="<?= $esNueva ? '' : '•••••••• (sin cambios)' ?>"></div>
        <div class="field"><label for="campo_mt_reop_pass">Clave MT REOP</label><input type="password" id="campo_mt_reop_pass" name="mt_reop_pass" placeholder="<?= $esNueva ? '' : '•••••••• (sin cambios)' ?>"></div>
        <div class="field"><label for="campo_seprelad_pass">Clave SEPRELAD</label><input type="password" id="campo_seprelad_pass" name="seprelad_pass" placeholder="<?= $esNueva ? '' : '•••••••• (sin cambios)' ?>"></div>
        <div class="field span-2"><p class="hint">Los accesos se guardan cifrados. Dejar una clave en blanco al editar conserva la actual.</p></div>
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
<?= $this->endSection() ?>
