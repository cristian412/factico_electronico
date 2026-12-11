<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($titulo ?? 'FACTICO') ?> · FACTICO</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/app.css') ?>">
</head>
<body>
<svg width="0" height="0" style="position:absolute">
  <defs>
    <linearGradient id="gradAccent" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0%" style="stop-color:var(--accent);stop-opacity:.32"/>
      <stop offset="100%" style="stop-color:var(--accent);stop-opacity:0"/>
    </linearGradient>
    <linearGradient id="gradWarn" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0%" style="stop-color:var(--warn-600);stop-opacity:.32"/>
      <stop offset="100%" style="stop-color:var(--warn-600);stop-opacity:0"/>
    </linearGradient>
  </defs>
</svg>

<?php
    $activeNav     = $activeNav ?? '';
    $empresaId     = $empresaActiva['id'] ?? null;
    $estudio       = model(\App\Models\Contador::class)->find(session()->get('contador_id'));
    $estudioNombre = $estudio['razon_social'] ?? 'Mi estudio';
    // Fuera de una empresa, el sidebar/header usan el color propio del
    // estudio (configurable en Estudio > Apariencia) en vez de un teal fijo.
    $accentColor  = isset($empresaActiva) ? empresa_color($empresaActiva) : contador_color($estudio);
    $accentColor2 = isset($empresaActiva) ? empresa_color_secundario($empresaActiva) : contador_color_secundario($estudio);

    // Fondo del sidebar: color + opacidad, con imagen opcional debajo como
    // velo. Tres niveles de fallback: lo que eligió ESTA empresa > lo que
    // eligió el estudio (Estudio > Apariencia) > el default de siempre.
    // Fuera de una empresa (o si la empresa no personalizó nada), es
    // exactamente lo mismo que antes de esta empresa existir.
    $sidebarBgHex    = (isset($empresaActiva) ? empresa_fondo_sidebar($empresaActiva) : null) ?? contador_fondo_sidebar($estudio);
    $sidebarFg       = sidebar_fg_para($sidebarBgHex);
    $sidebarOpacidad = (isset($empresaActiva) ? empresa_opacidad_sidebar($empresaActiva) : null) ?? contador_opacidad_sidebar($estudio);
    $sidebarImgUrl   = (isset($empresaActiva) ? empresa_imagen_sidebar_url($empresaActiva) : null) ?? contador_imagen_sidebar_url($estudio);
    $sidebarVelo     = color_rgba($sidebarBgHex, $sidebarOpacidad);

    if ($sidebarImgUrl) {
        $sidebarEstilo = "background-image: linear-gradient({$sidebarVelo}, {$sidebarVelo}), url('" . esc($sidebarImgUrl, 'attr') . "'); background-size: cover, cover; background-position: center, center;";
    } else {
        $sidebarEstilo = 'background:' . $sidebarVelo . ';';
    }
?>
<div class="shell" id="shell" style="--accent: <?= esc($accentColor, 'attr') ?>; --accent-2: <?= esc($accentColor2, 'attr') ?>">
  <!-- ============ SIDEBAR ============ -->
  <aside class="sidebar" style="<?= $sidebarEstilo ?> --sidebar-fg: <?= esc($sidebarFg, 'attr') ?>;">
    <a href="<?= site_url('/') ?>" class="sb-brand">
      <svg class="mark" viewBox="0 0 28 28" fill="none"><rect width="28" height="28" rx="7" fill="currentColor" fill-opacity=".12"/><path d="M8 20V8h5.2c2.4 0 3.9 1.2 3.9 3.2 0 1.4-.8 2.4-2 2.8 1.5.35 2.4 1.5 2.4 3 0 2.2-1.6 3-4.1 3H8Zm2.7-7h2.1c1 0 1.6-.5 1.6-1.4 0-.85-.6-1.3-1.6-1.3h-2.1V13Zm0 4.6h2.3c1.1 0 1.8-.5 1.8-1.5s-.7-1.4-1.8-1.4h-2.3v2.9Z" fill="currentColor"/></svg>
      <span class="word">FACTICO</span>
    </a>
    <nav class="sb-scroll">
      <div class="sb-groupname">Estudio</div>
      <a class="nav-item <?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('/') ?>">
        <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="6" height="6" rx="1.2"/><rect x="11" y="3" width="6" height="6" rx="1.2"/><rect x="3" y="11" width="6" height="6" rx="1.2"/><rect x="11" y="11" width="6" height="6" rx="1.2"/></svg>
        <span class="sb-label">Dashboard</span>
      </a>
      <a class="nav-item <?= $activeNav === 'empresas' ? 'active' : '' ?>" href="<?= site_url('empresas') ?>">
        <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 17V4.6c0-.6.4-1 1-1h6c.6 0 1 .4 1 1V17"/><path d="M12 9h3.4c.6 0 1 .4 1 1v7"/><path d="M4 17h13.4"/><path d="M6.5 6.5h1M6.5 9.5h1M6.5 12.5h1M9.5 6.5h1M9.5 9.5h1M9.5 12.5h1"/></svg>
        <span class="sb-label">Empresas</span>
      </a>
      <a class="nav-item <?= $activeNav === 'integraciones' ? 'active' : '' ?>" href="<?= site_url('integraciones/telegram') ?>">
        <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 15l3-6 3 3 3-5 3 4"/><rect x="2.5" y="2.5" width="15" height="15" rx="2.5"/></svg>
        <span class="sb-label">Integraciones</span>
      </a>
      <a class="nav-item <?= $activeNav === 'preinscripciones-ruc' ? 'active' : '' ?>" href="<?= site_url('preinscripciones-ruc') ?>">
        <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="10" cy="7" r="3"/><path d="M4.5 17c0-3 2.5-5.5 5.5-5.5S15.5 14 15.5 17"/></svg>
        <span class="sb-label">Preinscripciones RUC</span>
      </a>
      <a class="nav-item <?= $activeNav === 'apariencia' ? 'active' : '' ?>" href="<?= site_url('estudio/apariencia') ?>">
        <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="10" cy="10" r="6.5"/><path d="M10 3.5a6.5 6.5 0 0 1 0 13c-1.2 0-1.8-.7-1.8-1.6 0-.5.2-.8.2-1.3 0-.7-.5-1.1-1.2-1.1H6a2.5 2.5 0 0 1-2.5-2.5A6.5 6.5 0 0 1 10 3.5Z" fill="currentColor" fill-opacity=".18" stroke="none"/><circle cx="7" cy="8" r=".9" fill="currentColor" stroke="none"/><circle cx="10.5" cy="6.5" r=".9" fill="currentColor" stroke="none"/><circle cx="13" cy="9" r=".9" fill="currentColor" stroke="none"/></svg>
        <span class="sb-label">Apariencia</span>
      </a>
      <?php if (session()->get('rol') === 'owner'): ?>
        <a class="nav-item <?= $activeNav === 'usuarios' ? 'active' : '' ?>" href="<?= site_url('estudio/usuarios') ?>">
          <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="7" cy="6.5" r="2.5"/><path d="M2.5 16.5c0-2.8 2-4.5 4.5-4.5s4.5 1.7 4.5 4.5"/><circle cx="14.5" cy="7" r="2"/><path d="M12.5 12.2c1.9.2 3.3 1.7 3.3 4"/></svg>
          <span class="sb-label">Usuarios</span>
        </a>
      <?php endif; ?>

      <?php if ($empresaActiva ?? null): ?>
        <div class="sb-groupname">Empresa activa</div>
        <a class="empresa-card" href="<?= site_url('empresas/' . $empresaId) ?>">
          <?php $logoUrl = empresa_logo_url($empresaActiva); ?>
          <div class="mono-badge" style="<?= $logoUrl ? 'background-image:url(' . esc($logoUrl, 'attr') . ')' : '' ?>; width:32px; height:32px; font-size:12px;">
            <?= $logoUrl ? '' : esc(empresa_iniciales($empresaActiva['razon_social'])) ?>
          </div>
          <div class="meta"><b><?= esc($empresaActiva['razon_social']) ?></b><small>RUC <?= esc($empresaActiva['ruc'] ?? '—') ?></small></div>
        </a>

        <a class="nav-item <?= $activeNav === 'panel' ? 'active' : '' ?>" href="<?= site_url('empresas/' . $empresaId) ?>">
          <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="6" height="6" rx="1.2"/><rect x="11" y="3" width="6" height="6" rx="1.2"/><rect x="3" y="11" width="6" height="6" rx="1.2"/><rect x="11" y="11" width="6" height="6" rx="1.2"/></svg>
          <span class="sb-label">Resumen</span>
        </a>
        <a class="nav-item <?= $activeNav === 'comprobantes' ? 'active' : '' ?>" href="<?= site_url('comprobantes') . '?empresa_id=' . $empresaId ?>">
          <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 2.5h10v15l-2-1.3-1.6 1.3-1.6-1.3-1.6 1.3-1.6-1.3-1.6 1.3v-15Z"/><path d="M7.2 6.5h5.6M7.2 9.3h5.6M7.2 12.1h3.4"/></svg>
          <span class="sb-label">Comprobantes</span>
        </a>
        <a class="nav-item <?= $activeNav === 'periodo-fiscal' ? 'active' : '' ?>" href="<?= site_url('empresas/' . $empresaId . '/periodo/' . date('Y-m', strtotime('first day of last month'))) ?>">
          <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="4" width="14" height="13" rx="1.5"/><path d="M3 7.5h14M6.5 2.5v3M13.5 2.5v3"/><path d="M6.5 11l1.8 1.8L11 10"/></svg>
          <span class="sb-label">Período fiscal</span>
        </a>
        <a class="nav-item <?= $activeNav === 'documentos' ? 'active' : '' ?>" href="<?= site_url('documentos') . '?empresa_id=' . $empresaId ?>">
          <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 2.5h6l3 3v12h-9Z"/><path d="M12 2.5v3h3"/></svg>
          <span class="sb-label">Documentos</span>
        </a>
        <a class="nav-item <?= $activeNav === 'cobros' ? 'active' : '' ?>" href="<?= site_url('cobros') . '?empresa_id=' . $empresaId ?>">
          <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="7.2" cy="12.5" r="4.3"/><circle cx="12.8" cy="7.5" r="4.3"/></svg>
          <span class="sb-label">Cobros</span>
        </a>

        <?php $contabAbierta = in_array($activeNav, ['cuentas', 'configuracion-contable', 'diario', 'mayor', 'balance', 'resultados'], true); ?>
        <div class="nav-item accordion <?= $contabAbierta ? 'open' : '' ?>" data-target="contabBody">
          <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 4.2c0-.6.5-1 1.4-1.2C7 2.6 8.7 3 10 3.9c1.3-.9 3-1.3 4.6-.9.9.2 1.4.6 1.4 1.2v10.6c0 .6-.5.9-1.4.7-1.6-.4-3.3 0-4.6.9-1.3-.9-3-1.3-4.6-.9-.9.2-1.4-.1-1.4-.7Z"/><path d="M10 3.9v10.9"/></svg>
          <span class="sb-label">Contabilidad</span>
          <svg class="sb-chevron" width="14" height="14" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 4l6 6-6 6"/></svg>
        </div>
        <div class="accordion-body" id="contabBody" <?= $contabAbierta ? '' : 'hidden' ?>>
          <a class="nav-item <?= $activeNav === 'cuentas' ? 'active' : '' ?>" href="<?= site_url('empresas/' . $empresaId . '/cuentas') ?>">Plan de cuentas</a>
          <a class="nav-item <?= $activeNav === 'configuracion-contable' ? 'active' : '' ?>" href="<?= site_url('empresas/' . $empresaId . '/configuracion-contable') ?>">Configuración de carga</a>
          <a class="nav-item <?= $activeNav === 'diario' ? 'active' : '' ?>" href="<?= site_url('empresas/' . $empresaId . '/libro-diario') ?>">Libro diario</a>
          <a class="nav-item <?= $activeNav === 'mayor' ? 'active' : '' ?>" href="<?= site_url('empresas/' . $empresaId . '/libro-mayor') ?>">Libro mayor</a>
          <a class="nav-item <?= $activeNav === 'balance' ? 'active' : '' ?>" href="<?= site_url('empresas/' . $empresaId . '/balance') ?>">Balance</a>
          <a class="nav-item <?= $activeNav === 'resultados' ? 'active' : '' ?>" href="<?= site_url('empresas/' . $empresaId . '/resultados') ?>">Estado de resultados</a>
        </div>

        <a class="nav-item <?= $activeNav === 'timbrados' ? 'active' : '' ?>" href="<?= site_url('empresas/' . $empresaId . '/timbrados') ?>">
          <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="4" width="14" height="12" rx="1.5"/><path d="M3 8h14M6.5 11.5h3"/></svg>
          <span class="sb-label">Timbrados</span>
        </a>
        <a class="nav-item <?= $activeNav === 'marangatu' ? 'active' : '' ?>" href="<?= site_url('empresas/' . $empresaId . '/marangatu') ?>">
          <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="9" cy="9" r="6"/><path d="M13.3 13.3 17 17"/></svg>
          <span class="sb-label">Marangatú</span>
        </a>
        <a class="nav-item <?= $activeNav === 'config-empresa' ? 'active' : '' ?>" href="<?= site_url('empresas/' . $empresaId . '/editar') ?>">
          <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="10" cy="10" r="2.6"/><path d="M10 3v1.6M10 15.4V17M17 10h-1.6M4.6 10H3M14.7 5.3l-1.1 1.1M6.4 13.6l-1.1 1.1M14.7 14.7l-1.1-1.1M6.4 6.4 5.3 5.3"/></svg>
          <span class="sb-label">Configuración</span>
        </a>
      <?php endif; ?>
    </nav>
  </aside>

  <!-- ============ HEADER ============ -->
  <header class="topbar">
    <button class="icon-btn" id="toggleSb" type="button" title="Colapsar menú">
      <svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 5h14M3 10h14M3 15h10"/></svg>
    </button>
    <div class="crumb">
      <span class="studio"><?= esc($estudioNombre ?? 'Mi estudio') ?></span>
      <?php if ($empresaActiva ?? null): ?>
        <span class="sep">/</span>
        <div class="empresa-chip">
          <div class="mono-badge" style="<?= $logoUrl ? 'background-image:url(' . esc($logoUrl, 'attr') . ')' : '' ?>">
            <?= $logoUrl ? '' : esc(empresa_iniciales($empresaActiva['razon_social'])) ?>
          </div>
          <span><?= esc($empresaActiva['razon_social']) ?></span>
        </div>
      <?php endif; ?>
    </div>
    <div class="topbar-right">
      <a href="<?= site_url('logout') ?>" class="user-pill">
        <div class="avatar"><?= esc(strtoupper(mb_substr((string) session()->get('nombre'), 0, 2))) ?></div>
        <div class="who"><b><?= esc(session()->get('nombre')) ?></b><small><?= esc(session()->get('rol')) ?> · salir</small></div>
      </a>
    </div>
  </header>

  <!-- ============ MAIN ============ -->
  <main class="content">
    <?= $this->include('partials/flash') ?>
    <?php if (session()->get('email_verificado') === false) : ?>
      <div class="alert alert-error">
        Todavía no verificaste tu email. Revisá tu correo (y la carpeta de spam), o
        <a href="<?= site_url('reenviar-verificacion') ?>">pedí que te lo reenviemos</a>.
      </div>
    <?php endif; ?>
    <?= $this->renderSection('content') ?>
  </main>
</div>

<script src="<?= base_url('assets/js/app.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
