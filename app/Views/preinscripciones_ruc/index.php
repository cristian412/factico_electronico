<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div>
    <h1>Preinscripciones RUC</h1>
    <p>Solicitudes de inscripción al RUC recibidas desde la app pública de carga de datos, pendientes de revisión.</p>
  </div>
  <a href="<?= site_url('integraciones/preinscripciones-ruc') ?>" class="btn btn-ghost">Configurar conexión</a>
</div>

<div class="card">
  <?= scaffold_tabla(
      $columnas,
      $filas,
      static fn (array $fila) => site_url('preinscripciones-ruc/' . $fila['id'])
  ) ?>
</div>

<?= $this->endSection() ?>
