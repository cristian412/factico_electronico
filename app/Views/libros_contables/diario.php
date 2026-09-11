<?= $this->include('layout/app_header') ?>

<p class="auth-eyebrow">Libro Diario</p>
<h1 style="margin-top:0;"><?= esc($cliente['razon_social']) ?></h1>
<?= $this->include('libros_contables/_nav') ?>

<?php if (empty($asientos)) : ?>
    <div class="card" style="margin-top:16px;">
        <p style="margin:0;">Todavía no hay asientos para este cliente.</p>
    </div>
<?php else : ?>
    <?php foreach ($asientos as $asiento) : ?>
        <div class="card" style="margin-top:14px;">
            <div style="display:flex;justify-content:space-between;font-size:13.5px;color:var(--ink-soft);margin-bottom:8px;">
                <span><strong style="color:var(--ink);">Asiento Nº <?= esc($asiento['numero']) ?></strong> — <?= esc($asiento['fecha']) ?></span>
            </div>
            <p style="margin-top:0;margin-bottom:10px;font-size:14px;"><?= esc($asiento['concepto']) ?></p>
            <table class="tabla-scaffold">
                <thead><tr><th>Cuenta</th><th>Debe</th><th>Haber</th></tr></thead>
                <tbody>
                    <?php foreach ($asiento['detalles'] as $linea) : $cuenta = $cuentas[$linea['cuenta_id']] ?? null; ?>
                        <tr>
                            <td class="mono"><?= esc($cuenta['codigo'] ?? '?') ?> — <?= esc($cuenta['nombre'] ?? '?') ?></td>
                            <td><?= $linea['debe'] > 0 ? number_format((float) $linea['debe'], 0, ',', '.') : '' ?></td>
                            <td><?= $linea['haber'] > 0 ? number_format((float) $linea['haber'], 0, ',', '.') : '' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?= $this->include('layout/app_footer') ?>
