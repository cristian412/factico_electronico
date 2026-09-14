<?php
$colorPrimario   = old('color', $contador['color'] ?? $paleta[0]);
$colorSecundario = old('color_secundario', $contador['color_secundario'] ?? $colorPrimario);
$fondoSidebar    = old('color_fondo_sidebar', contador_fondo_sidebar($contador));
$opacidadSidebar = old('opacidad_fondo_sidebar', contador_opacidad_sidebar($contador));
$imagenSidebarUrl = contador_imagen_sidebar_url($contador);
?>
<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1>Apariencia del estudio</h1><p>Lo que ves en el sidebar y el encabezado cuando no estás dentro de ninguna empresa</p></div>
</div>

<div class="grid-2">
  <div class="form-card" style="max-width:none">
    <form action="<?= site_url('estudio/apariencia') ?>" method="post" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <div class="form-panel">
        <div class="field-grid">

          <div class="field span-2" id="color_row">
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
            <span class="hint">Opcional — dejalo igual al primario para un color sólido.</span>
          </div>

          <div class="field span-2"><hr style="border:none;border-top:1px solid var(--line);margin:4px 0 8px"></div>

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
            <input type="hidden" id="color_fondo_sidebar_input" name="color_fondo_sidebar" value="<?= esc($fondoSidebar, 'attr') ?>">
            <span class="hint">El texto del menú se ajusta solo (claro u oscuro) para que siempre se lea bien.</span>
          </div>

          <div class="field span-2">
            <label for="opacidad_fondo_sidebar_input">Opacidad del fondo</label>
            <div class="range-row">
              <input type="range" id="opacidad_fondo_sidebar_input" name="opacidad_fondo_sidebar" min="20" max="100" step="5" value="<?= esc((string) $opacidadSidebar, 'attr') ?>" oninput="factico.updateOpacidadLabel(this.value)">
              <span class="range-label" id="opacidadLabel"><?= esc((string) $opacidadSidebar) ?>%</span>
            </div>
            <span class="hint">Bajala si querés que el sidebar se vea semitransparente — útil sobre todo con una imagen de fondo.</span>
          </div>

          <div class="field span-2">
            <label>Imagen de fondo (opcional)</label>
            <div class="logo-drop">
              <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('imagenSidebarFile').click()"><?= $imagenSidebarUrl ? 'Cambiar imagen' : 'Subir imagen' ?></button>
              <input type="file" id="imagenSidebarFile" name="imagen_fondo_sidebar" accept="image/*" style="display:none">
              <?php if ($imagenSidebarUrl): ?>
                <label class="field-checkbox" style="margin:0">
                  <input type="checkbox" name="quitar_imagen_fondo" value="1">
                  <span style="font-size:12.5px;color:var(--ink-700)">Quitar la imagen actual</span>
                </label>
              <?php endif; ?>
              <span class="hint">Se muestra detrás del color, con el color como velo encima para que el texto siga siendo legible.</span>
            </div>
          </div>

        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>

  <div class="stack-col">
    <div class="card">
      <div class="card-head"><h3>Vista previa</h3></div>
      <div style="padding:18px">
        <div class="sidebar-mock" id="sidebarPreview" data-img-url="<?= $imagenSidebarUrl ? esc($imagenSidebarUrl, 'attr') : '' ?>">
          <div class="mock-brand" data-preview-fg>FACTICO</div>
          <div class="mock-item" data-preview-fg>Dashboard</div>
          <div class="mock-item" data-preview-active data-preview-fg>Empresas</div>
          <div class="mock-item" data-preview-fg>Integraciones</div>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h3>Degradé primario/secundario</h3></div>
      <div style="padding:18px">
        <div class="gradient-preview" id="gradientPreview"></div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>factico.wireFondoSidebarUpload('imagenSidebarFile');</script>
<?= $this->endSection() ?>
