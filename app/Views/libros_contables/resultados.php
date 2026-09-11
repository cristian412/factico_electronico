<?= $this->include('layout/app_header') ?>

<p class="auth-eyebrow">Estado de Resultados</p>
<h1 style="margin-top:0;"><?= esc($cliente['razon_social']) ?></h1>
<?= $this->include('libros_contables/_nav') ?>

<?php if (empty($ingresos) && empty($egresos)) : ?>
    <div class="card" style="margin-top:16px;">
        <p style="margin:0;">Todavía no hay movimientos de ingresos o egresos para este cliente.</p>
    </div>
<?php else : ?>
    <div class="card" style="margin-top:16px;max-width:560px;">
        <p class="auth-eyebrow">Ingresos</p>
        <?php foreach ($ingresos as $f) : ?>
            <div style="display:flex;justify-content:space-between;font-size:14px;padding:4px 0;">
                <span class="mono"><?= esc($f['codigo']) ?> — <?= esc($f['nombre']) ?></span>
                <span><?= number_format((float) $f['saldo'], 0, ',', '.') ?></span>
            </div>
        <?php endforeach; ?>
        <div style="display:flex;justify-content:space-between;font-weight:600;padding-top:8px;margin-top:8px;border-top:1px solid var(--line);">
            <span>Total Ingresos</span><span><?= number_format((float) $totalIngresos, 0, ',', '.') ?></span>
        </div>
    </div>

    <div class="card" style="margin-top:16px;max-width:560px;">
        <p class="auth-eyebrow">Egresos</p>
        <?php foreach ($egresos as $f) : ?>
            <div style="display:flex;justify-content:space-between;font-size:14px;padding:4px 0;">
                <span class="mono"><?= esc($f['codigo']) ?> — <?= esc($f['nombre']) ?></span>
                <span><?= number_format((float) $f['saldo'], 0, ',', '.') ?></span>
            </div>
        <?php endforeach; ?>
        <div style="display:flex;justify-content:space-between;font-weight:600;padding-top:8px;margin-top:8px;border-top:1px solid var(--line);">
            <span>Total Egresos</span><span><?= number_format((float) $totalEgresos, 0, ',', '.') ?></span>
        </div>
    </div>

    <div class="card" style="margin-top:16px;max-width:560px;background:var(--accent-soft);border-color:var(--accent);">
        <div style="display:flex;justify-content:space-between;font-weight:700;font-size:16px;">
            <span><?= $resultado >= 0 ? 'Utilidad del ejercicio' : 'Pérdida del ejercicio' ?></span>
            <span><?= number_format((float) abs($resultado), 0, ',', '.') ?> Gs.</span>
        </div>
    </div>
<?php endif; ?>

<?= $this->include('layout/app_footer') ?>
