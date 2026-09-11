<?php $filasConMovimiento = array_values(array_filter($filas, static fn ($f) => $f['asignable'] && ($f['suma_debe'] > 0 || $f['suma_haber'] > 0))); ?>
<?= $this->include('layout/app_header') ?>

<p class="auth-eyebrow">Balance de Sumas y Saldos</p>
<h1 style="margin-top:0;"><?= esc($cliente['razon_social']) ?></h1>
<?= $this->include('libros_contables/_nav') ?>

<?php if (empty($filasConMovimiento)) : ?>
    <div class="card" style="margin-top:16px;">
        <p style="margin:0;">Todavía no hay movimientos para este cliente.</p>
    </div>
<?php else : ?>
    <div class="card" style="margin-top:16px;padding:0;overflow:hidden;">
        <table class="tabla-scaffold" style="border:none;border-radius:0;">
            <thead><tr><th>Cuenta</th><th>Debe</th><th>Haber</th><th>Saldo</th></tr></thead>
            <tbody>
                <?php $totalDebe = $totalHaber = 0; ?>
                <?php foreach ($filasConMovimiento as $f) : $totalDebe += $f['suma_debe']; $totalHaber += $f['suma_haber']; ?>
                    <tr>
                        <td class="mono"><?= esc($f['codigo']) ?> — <?= esc($f['nombre']) ?></td>
                        <td><?= number_format((float) $f['suma_debe'], 0, ',', '.') ?></td>
                        <td><?= number_format((float) $f['suma_haber'], 0, ',', '.') ?></td>
                        <td><?= number_format((float) $f['saldo'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="font-weight:600;background:var(--surface-sunken);">
                    <td>Totales</td>
                    <td><?= number_format((float) $totalDebe, 0, ',', '.') ?></td>
                    <td><?= number_format((float) $totalHaber, 0, ',', '.') ?></td>
                    <td><?= $totalDebe === $totalHaber ? '✓ cuadra' : '⚠ no cuadra' ?></td>
                </tr>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?= $this->include('layout/app_footer') ?>
