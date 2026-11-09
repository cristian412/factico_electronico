<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1>Documentos</h1><p>Declaraciones juradas, rectificativas, CCT, constancias y recibos de pago archivados por empresa y período</p></div>
  <a href="<?= site_url('documentos/nuevo') ?>" class="btn btn-primary">
    <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 4v12M4 10h12"/></svg>
    Nuevo documento
  </a>
</div>

<form method="get" class="filters">
  <select name="empresa_id" class="select" onchange="this.form.submit()">
    <option value="">Todas las empresas</option>
    <?php foreach ($empresas as $id => $nombre): ?>
      <option value="<?= esc($id) ?>" <?= (string) $empresaIdFiltro === (string) $id ? 'selected' : '' ?>><?= esc($nombre) ?></option>
    <?php endforeach; ?>
  </select>
  <input class="input" type="text" name="q" value="<?= esc($q) ?>" placeholder="Buscar por tipo (ej: Declaración Jurada, Rectificativa, CCT...)" style="min-width:300px" autocomplete="off">
  <button type="submit" class="btn btn-ghost btn-sm">Buscar</button>
  <?php if ($q !== '' || $empresaIdFiltro): ?>
    <a href="<?= site_url('documentos') ?>" class="btn btn-ghost btn-sm">Limpiar</a>
  <?php endif; ?>
</form>

<div class="card">
  <?= scaffold_tabla(
      $columnas,
      $filas,
      static fn (array $fila) => site_url($ruta . '/' . $fila['id'] . '/editar')
  ) ?>
</div>

<?= $this->endSection() ?>
