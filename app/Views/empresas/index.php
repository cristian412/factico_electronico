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
  <input class="input" type="text" name="q" value="<?= esc($q) ?>" placeholder="Buscar por nombre o RUC" style="min-width:220px">
  <button type="submit" class="btn btn-ghost btn-sm">Buscar</button>
  <?php if ($q !== '' || $estado !== ''): ?>
    <a href="<?= site_url('empresas') ?>" class="btn btn-ghost btn-sm">Limpiar</a>
  <?php endif; ?>
</form>

<div class="card">
  <?php if (empty($empresas)): ?>
    <div class="empty-note">
      <b><?= ($q !== '' || $estado !== '') ? 'Sin resultados' : 'Todavía no cargaste ninguna empresa' ?></b>
      <?= ($q !== '' || $estado !== '') ? 'Probá con otro filtro o buscá algo distinto.' : 'Creá la primera para empezar a trabajar.' ?>
    </div>
  <?php endif; ?>
  <?php foreach ($empresas as $e): $logoUrl = empresa_logo_url($e); $color = empresa_badge_css($e); ?>
    <a class="empresa-list-row" href="<?= site_url('empresas/' . $e['id'] . '/editar') ?>">
      <div class="mono-badge" style="width:38px;height:38px;font-size:14px;<?= $logoUrl ? 'background-image:url(' . esc($logoUrl, 'attr') . ')' : 'background:' . esc($color, 'attr') ?>">
        <?= $logoUrl ? '' : esc(empresa_iniciales($e['razon_social'])) ?>
      </div>
      <div class="meta"><b><?= esc($e['razon_social']) ?></b><small>RUC <?= esc($e['ruc'] ?: 'sin cargar') ?><?= $e['dv'] ? '-' . esc($e['dv']) : '' ?></small></div>
      <?php if ($e['estado'] === 'activo'): ?>
        <span class="badge badge-ok">Activa</span>
      <?php else: ?>
        <span class="badge badge-neutral">Inactiva</span>
      <?php endif; ?>
      <span class="btn btn-ghost btn-sm" style="margin-left:14px">Ingresar →</span>
    </a>
  <?php endforeach; ?>
</div>

<?= $this->endSection() ?>
