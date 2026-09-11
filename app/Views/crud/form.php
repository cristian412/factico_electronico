<?= $this->include('layout/app_header', ['titulo' => $titulo]) ?>

<h1><?= esc($titulo) ?></h1>

<div class="card" style="max-width:640px;">
    <?= scaffold_form($campos, $valores, $accion) ?>
</div>

<?= $this->include('layout/app_footer') ?>
