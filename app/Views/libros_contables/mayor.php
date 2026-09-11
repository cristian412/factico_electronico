<?= $this->include('layout/app_header') ?>

<p class="auth-eyebrow">Libro Mayor</p>
<h1 style="margin-top:0;"><?= esc($cliente['razon_social']) ?></h1>
<?= $this->include('libros_contables/_nav') ?>

<?php if (empty($porCuenta)) : ?>
    <div class="card" style="margin-top:16px;">
        <p style="margin:0;">Todavía no hay movimientos para este cliente.</p>
    </div>
<?php else : ?>
    <?php foreach ($porCuenta as $cuenta) : ?>
        <div class="card" style="margin-top:14px;">
            <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                <strong class="mono"><?= esc($cuenta['codigo']) ?> — <?= esc($cuenta['nombre']) ?></strong>
                <span style="font-size:13.5px;color:var(--ink-soft);">Saldo: <strong style="color:var(--ink);"><?= number_format((float) $cuenta['saldo'], 0, ',', '.') ?> Gs.</strong></span>
            </div>
            <table class="tabla-scaffold">
                <thead><tr><th>Fecha</th><th>Nº</th><th>Concepto</th><th>Debe</th><th>Haber</th><th>Saldo</th></tr></thead>
                <tbody>
                    <?php foreach ($cuenta['movimientos'] as $m) : ?>
                        <tr>
                            <td><?= esc($m['fecha']) ?></td>
                            <td><?= esc($m['numero']) ?></td>
                            <td><?= esc($m['asiento_concepto']) ?></td>
                            <td><?= $m['debe'] > 0 ? number_format((float) $m['debe'], 0, ',', '.') : '' ?></td>
                            <td><?= $m['haber'] > 0 ? number_format((float) $m['haber'], 0, ',', '.') : '' ?></td>
                            <td><?= number_format((float) $m['saldo_acumulado'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?= $this->include('layout/app_footer') ?>
