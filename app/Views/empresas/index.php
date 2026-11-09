<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1>Empresas</h1><p>Clientes fiscales gestionados por el estudio</p></div>
  <a href="<?= site_url('empresas/nuevo') ?>" class="btn btn-primary">
    <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 4v12M4 10h12"/></svg>
    Nueva empresa
  </a>
</div>

<form method="get" class="filters">
  <select name="estado" class="select" onchange="this.form.submit()">
    <option value="">Todos los estados</option>
    <option value="activo" <?= $estado === 'activo' ? 'selected' : '' ?>>Activas</option>
    <option value="inactivo" <?= $estado === 'inactivo' ? 'selected' : '' ?>>Inactivas</option>
  </select>
  <input class="input" type="text" id="buscarEmpresaInput" name="q" value="<?= esc($q) ?>" placeholder="Buscar por nombre o RUC" style="min-width:220px" autocomplete="off">
  <button type="submit" class="btn btn-ghost btn-sm">Buscar</button>
  <?php if ($q !== '' || $estado !== ''): ?>
    <a href="<?= site_url('empresas') ?>" class="btn btn-ghost btn-sm">Limpiar</a>
  <?php endif; ?>
</form>

<?php
  // Links de orden: cada uno arma su propia URL preservando q/estado —
  // clic sobre la columna ya activa invierte la dirección, sobre la
  // otra columna arranca en ascendente.
  $urlOrden = static function (string $campo) use ($orden, $dir, $q, $estado): string {
    $nuevaDir = ($orden === $campo && $dir === 'asc') ? 'desc' : 'asc';

    return site_url('empresas') . '?' . http_build_query(array_filter([
      'orden'  => $campo,
      'dir'    => $nuevaDir,
      'q'      => $q ?: null,
      'estado' => $estado ?: null,
    ]));
  };
  $flecha = static fn (string $campo) => $orden === $campo ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
?>
<div class="filters" style="margin-top:-6px;margin-bottom:10px;color:var(--ink-500);font-size:13px">
  <span>Ordenar por:</span>
  <a href="<?= esc($urlOrden('iva_vto')) ?>" class="btn btn-ghost btn-sm" style="<?= $orden === 'iva_vto' ? 'font-weight:600;color:var(--ink-900)' : '' ?>">Vencimiento IVA<?= $flecha('iva_vto') ?></a>
  <a href="<?= esc($urlOrden('razon_social')) ?>" class="btn btn-ghost btn-sm" style="<?= $orden === 'razon_social' ? 'font-weight:600;color:var(--ink-900)' : '' ?>">Nombre<?= $flecha('razon_social') ?></a>
</div>

<div class="card" id="listaEmpresas">
  <?php if (empty($empresas)): ?>
    <div class="empty-note">
      <b><?= ($q !== '' || $estado !== '') ? 'Sin resultados' : 'Todavía no cargaste ninguna empresa' ?></b>
      <?= ($q !== '' || $estado !== '') ? 'Probá con otro filtro o buscá algo distinto.' : 'Creá la primera para empezar a trabajar.' ?>
    </div>
  <?php endif; ?>
  <?php foreach ($empresas as $e): $logoUrl = empresa_logo_url($e); $color = empresa_badge_css($e); ?>
    <a class="empresa-list-row" href="<?= site_url('empresas/' . $e['id']) ?>" data-filtro="<?= esc(mb_strtolower($e['razon_social'] . ' ' . ($e['ruc'] ?? '')), 'attr') ?>">
      <div class="mono-badge" style="width:38px;height:38px;font-size:14px;<?= $logoUrl ? 'background-image:url(' . esc($logoUrl, 'attr') . ')' : 'background:' . esc($color, 'attr') ?>">
        <?= $logoUrl ? '' : esc(empresa_iniciales($e['razon_social'])) ?>
      </div>
      <div class="meta"><b><?= esc($e['razon_social']) ?></b><small>RUC <?= esc($e['ruc'] ?: 'sin cargar') ?><?= $e['dv'] ? '-' . esc($e['dv']) : '' ?></small></div>
      <div style="display:flex;gap:4px">
        <?php if ($e['iva_afecto']): ?><span class="badge badge-neutral" title="Afecta a IVA">IVA</span><?php endif; ?>
        <?php if ($e['irp_afecto']): ?><span class="badge badge-neutral" title="Afecta a IRP">IRP</span><?php endif; ?>
        <?php if ($regimenLabel = empresa_regimen_renta_label($e['regimen_renta'] ?? null)): ?>
          <span class="badge badge-neutral" title="Régimen de renta"><?= esc($regimenLabel) ?></span>
        <?php endif; ?>
      </div>
      <span class="badge badge-neutral" title="Día de vencimiento IVA">
        <?= $e['iva_vto'] ? 'Vence día ' . esc($e['iva_vto']) : 'Sin vencimiento cargado' ?>
      </span>
      <span class="badge <?= $e['dj_mes_anterior_presentada'] ? 'badge-ok' : 'badge-danger' ?>" title="Declaración Jurada de <?= esc(periodo_legible($periodoAnterior)) ?>">
        <?= $e['dj_mes_anterior_presentada'] ? '✓ DJ ' . esc($periodoAnterior) : '✗ DJ ' . esc($periodoAnterior) ?>
      </span>
      <?php if ($e['estado'] === 'activo'): ?>
        <span class="badge badge-ok">Activa</span>
      <?php else: ?>
        <span class="badge badge-neutral">Inactiva</span>
      <?php endif; ?>
      <span class="btn btn-ghost btn-sm" style="margin-left:14px">Ingresar →</span>
    </a>
  <?php endforeach; ?>
  <?php if (! empty($empresas)): ?>
    <div class="empty-note" id="sinResultadosFiltro" hidden>
      <b>Sin resultados</b>Ninguna empresa coincide con lo que escribiste.
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  const input = document.getElementById('buscarEmpresaInput');
  const filas = document.querySelectorAll('#listaEmpresas .empresa-list-row');
  const sinResultados = document.getElementById('sinResultadosFiltro');

  if (! input || ! filas.length) return;

  // Filtrado instantáneo sobre lo que ya está en la página (sin ir al
  // servidor) — "Buscar" y Enter siguen andando como antes (recargan
  // con ?q=... y también filtran por estado/orden), esto es solo para
  // no tener que esperar un viaje al servidor mientras se escribe.
  const normalizar = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

  input.addEventListener('input', () => {
    const consulta = normalizar(input.value.trim());
    let visibles = 0;

    filas.forEach((fila) => {
      const coincide = consulta === '' || normalizar(fila.dataset.filtro).includes(consulta);
      // .empresa-list-row tiene `display:flex` por CSS (más específico
      // que la regla por defecto de [hidden]), así que el atributo
      // hidden solo no alcanza para ocultarla — hay que pisar display.
      fila.style.display = coincide ? '' : 'none';
      if (coincide) visibles++;
    });

    if (sinResultados) sinResultados.hidden = visibles > 0;
  });
})();
</script>
<?= $this->endSection() ?>
