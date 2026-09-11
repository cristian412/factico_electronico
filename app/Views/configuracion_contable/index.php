<?= $this->include('layout/app_header') ?>

<p class="auth-eyebrow">Configuración contable</p>
<h1 style="margin-top:0;"><?= esc($cliente['razon_social']) ?></h1>
<p style="margin-top:-8px;">
    <a href="<?= site_url('clientes/' . $cliente['id'] . '/cuentas') ?>">Plan de cuentas</a> ·
    <a href="<?= site_url('clientes') ?>">← Volver a Clientes</a>
</p>

<?php if (empty($opcionesCuenta)) : ?>
    <div class="callout warn card" style="margin-top:16px;border-left:4px solid var(--brick);">
        <p style="margin:0;">Este cliente todavía no tiene <strong>cuentas asignables</strong> en su plan de cuentas. Cargalas primero para poder configurar nada acá.</p>
    </div>
<?php else : ?>

    <div class="card" style="max-width:640px;margin-top:16px;">
        <h2 style="font-size:1.05rem;margin-top:0;">Cuentas por defecto</h2>
        <p style="font-size:13.5px;color:var(--ink-soft);margin-top:-6px;">
            La mitad fija de cada asiento — a qué cuenta va la caja/banco, los proveedores, el IVA...
        </p>
        <form action="<?= site_url('clientes/' . $cliente['id'] . '/configuracion-contable') ?>" method="post">
            <?= csrf_field() ?>
            <?= scaffold_campos($campos, $valores) ?>
            <div style="margin-top:22px;"><button type="submit">Guardar</button></div>
        </form>
    </div>

    <div class="card" style="max-width:640px;margin-top:20px;">
        <h2 style="font-size:1.05rem;margin-top:0;">Imputación por categoría</h2>
        <p style="font-size:13.5px;color:var(--ink-soft);margin-top:-6px;">
            Ej.: Compras → Servicios va a "Gastos de Administración", Compras → Mercaderías va a "Costo de Mercaderías". Dejá la categoría en blanco para fijar el default de ese libro.
        </p>

        <?php if (! empty($imputaciones)) : ?>
            <table class="tabla-scaffold" style="margin-bottom:18px;">
                <thead><tr><th>Libro</th><th>Categoría</th><th>Cuenta</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($imputaciones as $imp) : ?>
                        <tr>
                            <td><?= esc($tiposRegistro[$imp['tipo_registro']] ?? $imp['tipo_registro']) ?></td>
                            <td><?= esc($imp['categoria_nombre']) ?></td>
                            <td><?= esc($imp['cuenta_nombre']) ?></td>
                            <td>
                                <form action="<?= site_url('clientes/' . $cliente['id'] . '/configuracion-contable/imputaciones/' . $imp['id'] . '/eliminar') ?>" method="post" onsubmit="return confirm('¿Eliminar esta imputación?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" style="background:transparent;color:var(--brick);padding:2px 8px;">✕</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <form action="<?= site_url('clientes/' . $cliente['id'] . '/configuracion-contable/imputaciones') ?>" method="post">
            <?= csrf_field() ?>
            <label for="campo_tipo_registro">Libro</label>
            <select id="campo_tipo_registro" name="tipo_registro" required>
                <?php foreach ($tiposRegistro as $valor => $label) : ?>
                    <option value="<?= esc($valor, 'attr') ?>"><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="campo_categoria_id">Categoría (opcional — vacío = default del libro)</label>
            <select id="campo_categoria_id" name="categoria_id">
                <option value="">— Default del libro —</option>
                <?php foreach ($opcionesCategoria as $valor => $label) : ?>
                    <option value="<?= esc((string) $valor, 'attr') ?>"><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="campo_cuenta_id">Cuenta</label>
            <select id="campo_cuenta_id" name="cuenta_id" required>
                <option value="">Seleccioná...</option>
                <?php foreach ($opcionesCuenta as $valor => $label) : ?>
                    <option value="<?= esc((string) $valor, 'attr') ?>"><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>

            <div style="margin-top:22px;"><button type="submit">Agregar imputación</button></div>
        </form>
    </div>
<?php endif; ?>

<?= $this->include('layout/app_footer') ?>
