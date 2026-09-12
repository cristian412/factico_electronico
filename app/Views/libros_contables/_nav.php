<p style="margin-top:-8px;display:flex;gap:14px;flex-wrap:wrap;font-size:14px;">
    <a href="<?= site_url('empresas/' . $empresa['id'] . '/cuentas') ?>">Plan de cuentas</a>
    <a href="<?= site_url('empresas/' . $empresa['id'] . '/configuracion-contable') ?>">Configuración</a>
    <a href="<?= site_url('empresas/' . $empresa['id'] . '/libro-diario') ?>">Libro Diario</a>
    <a href="<?= site_url('empresas/' . $empresa['id'] . '/libro-mayor') ?>">Libro Mayor</a>
    <a href="<?= site_url('empresas/' . $empresa['id'] . '/balance') ?>">Balance</a>
    <a href="<?= site_url('empresas/' . $empresa['id'] . '/resultados') ?>">Estado de Resultados</a>
    <a href="<?= site_url('empresas') ?>" style="color:var(--ink-faint);">← Empresas</a>
</p>
