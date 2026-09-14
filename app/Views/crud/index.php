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

<?= $this->endSection() ?>
