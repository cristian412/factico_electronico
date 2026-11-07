<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1><?= esc($titulo) ?></h1></div>
  <a href="<?= esc($botonNuevoUrl ?? site_url($ruta . '/nuevo')) ?>" class="btn btn-primary">
    <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 4v12M4 10h12"/></svg>
    <?= esc($botonNuevo ?? 'Nuevo') ?>
  </a>
</div>

<div class="card">
  <?= scaffold_tabla(
      $columnas,
      $filas,
      static fn (array $fila) => site_url($ruta . '/' . $fila['id'] . '/editar')
  ) ?>
</div>

<?php if (($totalPaginas ?? 1) > 1): ?>
  <?php $paginaUrl = static fn (int $p): string => site_url($ruta) . '?' . http_build_query(array_merge($_GET, ['pagina' => $p])); ?>
  <div class="filters" style="justify-content:center;margin-top:10px">
    <?php if ($pagina > 1): ?>
      <a class="btn btn-ghost btn-sm" href="<?= esc($paginaUrl($pagina - 1)) ?>">← Anterior</a>
    <?php endif; ?>
    <span style="color:var(--ink-500);font-size:13px">Página <?= (int) $pagina ?> de <?= (int) $totalPaginas ?> (<?= (int) $total ?> en total)</span>
    <?php if ($pagina < $totalPaginas): ?>
      <a class="btn btn-ghost btn-sm" href="<?= esc($paginaUrl($pagina + 1)) ?>">Siguiente →</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
