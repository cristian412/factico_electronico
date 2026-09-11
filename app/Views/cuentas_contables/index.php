<?= $this->include('layout/app_header') ?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
    <div>
        <p class="auth-eyebrow">Plan de cuentas</p>
        <h1 style="margin:0;"><?= esc($cliente['razon_social']) ?></h1>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= site_url('clientes/' . $cliente['id'] . '/configuracion-contable') ?>" class="btn" style="background:var(--surface-sunken);color:var(--ink);">Configuración contable</a>
        <a href="<?= site_url('clientes/' . $cliente['id'] . '/cuentas/nuevo') ?>" class="btn">+ Nueva cuenta</a>
    </div>
</div>
<p style="margin-top:0;"><a href="<?= site_url('clientes') ?>">← Volver a Clientes</a></p>

<?php if (empty($cuentas)) : ?>
    <div class="card" style="margin-top:20px;">
        <p>Este cliente todavía no tiene plan de cuentas.</p>
        <form action="<?= site_url('clientes/' . $cliente['id'] . '/cuentas/plantilla') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit">Cargar plantilla inicial</button>
        </form>
        <p style="font-size:13px;color:var(--ink-faint);margin-top:10px;margin-bottom:0;">
            Arma un esqueleto base (Activo, Pasivo, Patrimonio, Ingresos, Egresos) para no empezar de cero — después lo editás a gusto.
        </p>
    </div>
<?php else : ?>
    <div class="card" style="margin-top:14px;padding:0;overflow:hidden;">
        <table class="tabla-scaffold" style="border:none;border-radius:0;">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Naturaleza</th>
                    <th>Asignable</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cuentas as $cuenta) : ?>
                    <tr data-href="<?= site_url('clientes/' . $cliente['id'] . '/cuentas/' . $cuenta['id'] . '/editar') ?>">
                        <td class="mono"><?= esc($cuenta['codigo']) ?></td>
                        <td style="padding-left:<?= (max(1, (int) $cuenta['nivel']) - 1) * 18 ?>px;<?= $cuenta['asignable'] ? '' : 'font-weight:600;color:var(--ink-faint);text-transform:uppercase;font-size:12.5px;letter-spacing:.03em;' ?>">
                            <?= esc($cuenta['nombre']) ?>
                        </td>
                        <td><?= $cuenta['naturaleza'] === 'deudora' ? 'Deudora' : 'Acreedora' ?></td>
                        <td><?= $cuenta['asignable'] ? 'Sí' : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <script>document.querySelectorAll(".tabla-scaffold tr[data-href]").forEach(function(tr){tr.addEventListener("click",function(){location.href=tr.dataset.href;});});</script>
<?php endif; ?>

<?= $this->include('layout/app_footer') ?>
