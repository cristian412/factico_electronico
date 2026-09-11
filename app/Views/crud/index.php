<?= $this->include('layout/app_header', ['titulo' => $titulo]) ?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;">
    <h1 style="margin:0;"><?= esc($titulo) ?></h1>
    <a href="<?= site_url($ruta . '/nuevo') ?>" class="btn">+ Nuevo</a>
</div>

<?= scaffold_tabla(
    $columnas,
    $filas,
    static fn (array $fila) => site_url($ruta . '/' . $fila['id'] . '/editar')
) ?>

<?= $this->include('layout/app_footer') ?>
