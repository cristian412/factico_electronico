<?= $this->include('layout/app_header') ?>

<h1><?= esc($titulo) ?></h1>

<?php if ($ruta === 'clientes' && ! empty($valores['id'])) : ?>
    <p style="margin-top:-8px;"><a href="<?= site_url('clientes/' . $valores['id'] . '/cuentas') ?>">📒 Ver plan de cuentas de este cliente</a></p>
<?php endif; ?>

<div class="card" style="max-width:640px;">
<?php if (! empty($archivo)) : ?>
    <form action="<?= esc($accion) ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <?= scaffold_campos($campos, $valores) ?>

        <label for="campo_archivo">Archivo (PDF)</label>
        <input type="file" id="campo_archivo" name="archivo" accept="application/pdf">
        <?php if (! empty($valores['archivo'])) : ?>
            <p style="margin-top:6px;font-size:13px;">
                <a href="<?= site_url($ruta . '/' . $valores['id'] . '/archivo') ?>" target="_blank">Ver el PDF actual</a>
                — subí uno nuevo para reemplazarlo.
            </p>
        <?php endif; ?>

        <div style="margin-top:22px;"><button type="submit">Guardar</button></div>
    </form>
<?php else : ?>
    <?= scaffold_form($campos, $valores, $accion) ?>
<?php endif; ?>
</div>

<?= $this->include('layout/app_footer') ?>
