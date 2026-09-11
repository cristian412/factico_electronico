<p style="margin-top:-8px;display:flex;gap:14px;flex-wrap:wrap;font-size:14px;">
    <a href="<?= site_url('clientes/' . $cliente['id'] . '/cuentas') ?>">Plan de cuentas</a>
    <a href="<?= site_url('clientes/' . $cliente['id'] . '/configuracion-contable') ?>">Configuración</a>
    <a href="<?= site_url('clientes/' . $cliente['id'] . '/libro-diario') ?>">Libro Diario</a>
    <a href="<?= site_url('clientes/' . $cliente['id'] . '/libro-mayor') ?>">Libro Mayor</a>
    <a href="<?= site_url('clientes/' . $cliente['id'] . '/balance') ?>">Balance</a>
    <a href="<?= site_url('clientes/' . $cliente['id'] . '/resultados') ?>">Estado de Resultados</a>
    <a href="<?= site_url('clientes') ?>" style="color:var(--ink-faint);">← Clientes</a>
</p>
