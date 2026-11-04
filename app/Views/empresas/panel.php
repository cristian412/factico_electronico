<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<?php $logoUrl = empresa_logo_url($empresa); $color = empresa_badge_css($empresa); ?>

<div class="page-head">
  <div style="display:flex;align-items:center;gap:14px">
    <div class="mono-badge" style="width:50px;height:50px;font-size:18px;<?= $logoUrl ? 'background-image:url(' . esc($logoUrl, 'attr') . ')' : 'background:' . esc($color, 'attr') ?>">
      <?= $logoUrl ? '' : esc(empresa_iniciales($empresa['razon_social'])) ?>
    </div>
    <div>
      <h1><?= esc($empresa['razon_social']) ?></h1>
      <p>
        RUC <?= esc($empresa['ruc'] ?: 'sin cargar') ?><?= $empresa['dv'] ? '-' . esc($empresa['dv']) : '' ?>
        · <?= $empresa['estado'] === 'activo' ? '<span class="badge badge-ok">Activa</span>' : '<span class="badge badge-neutral">Inactiva</span>' ?>
      </p>
    </div>
  </div>
  <div style="display:flex;gap:8px">
    <button type="button" class="btn btn-primary" id="btnAbrirConsultaMarangatu" <?= empty($empresa['ruc']) || empty($empresa['marangatu_pass']) ? 'disabled title="Cargá el RUC y la clave de Marangatú en Editar empresa → Portales fiscales"' : '' ?>>
      <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="9" r="6.5"/><path d="M13.5 13.5 17 17"/></svg>
      Consultar Marangatú
    </button>
    <a href="<?= site_url('empresas/' . $empresa['id'] . '/editar') ?>" class="btn btn-ghost">
      <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M13.5 3.5 16 6l-9 9-3 .5.5-3Z"/></svg>
      Editar
    </a>
  </div>
</div>

<div class="kpi-row">
  <div class="kpi">
    <div class="eyebrow">Vencimiento IVA</div>
    <?php if ($proximoVtoIva): ?>
      <div class="value"><?= esc($proximoVtoIva->format('d/m/Y')) ?></div>
      <div class="delta">día <?= esc($empresa['iva_vto']) ?> de cada mes</div>
    <?php else: ?>
      <div class="value">—</div>
      <div class="delta">no afecta a IVA o sin día cargado</div>
    <?php endif; ?>
  </div>
  <div class="kpi">
    <div class="eyebrow">Comprobantes · este mes</div>
    <div class="value"><?= $comprobantesMes ?></div>
    <div class="delta">cargados en el período actual</div>
  </div>
  <div class="kpi">
    <div class="eyebrow">Cobros · este mes</div>
    <div class="value num">Gs. <?= number_format($cobrosMes, 0, ',', '.') ?></div>
    <div class="delta">recibidos de esta empresa</div>
  </div>
  <div class="kpi">
    <div class="eyebrow">Documentos</div>
    <div class="value"><?= $documentosTotal ?></div>
    <div class="delta">total cargados</div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h3>Datos de la empresa</h3></div>
    <div class="table-wrap">
      <table>
        <tbody>
          <tr><td class="strong">Razón social</td><td><?= esc($empresa['razon_social']) ?></td></tr>
          <tr><td class="strong">RUC</td><td><?= esc($empresa['ruc'] ?: '—') ?><?= $empresa['dv'] ? '-' . esc($empresa['dv']) : '' ?></td></tr>
          <tr><td class="strong">Teléfono</td><td><?= esc($empresa['telefono'] ?: '—') ?></td></tr>
          <tr><td class="strong">Correo</td><td><?= esc($empresa['correo'] ?: '—') ?></td></tr>
          <tr><td class="strong">Afecto a IVA</td><td><?= $empresa['iva_afecto'] ? 'Sí' : 'No' ?></td></tr>
          <tr><td class="strong">Afecto a IRP</td><td><?= $empresa['irp_afecto'] ? 'Sí' : 'No' ?></td></tr>
          <tr><td class="strong">IRP - Responsabilidad sustituta</td><td><?= $empresa['irp_rsp_afecto'] ? 'Sí' : 'No' ?></td></tr>
          <tr><td class="strong">Régimen de renta</td><td><?= esc(empresa_regimen_renta_label($empresa['regimen_renta'] ?? null) ?? 'Ninguno') ?></td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h3>Accesos rápidos</h3></div>
    <div>
      <a class="empresa-list-row" href="<?= site_url('comprobantes') . '?empresa_id=' . $empresa['id'] ?>">
        <div class="meta"><b>Comprobantes</b><small>Compras y ventas cargados</small></div>
        <span class="btn btn-ghost btn-sm">Ver →</span>
      </a>
      <a class="empresa-list-row" href="<?= site_url('empresas/' . $empresa['id'] . '/periodo/' . date('Y-m', strtotime('first day of last month'))) ?>">
        <div class="meta"><b>Período fiscal</b><small>Marangatú, registros SET</small></div>
        <span class="btn btn-ghost btn-sm">Ver →</span>
      </a>
      <a class="empresa-list-row" href="<?= site_url('documentos') . '?empresa_id=' . $empresa['id'] ?>">
        <div class="meta"><b>Documentos</b><small>Archivos de la empresa</small></div>
        <span class="btn btn-ghost btn-sm">Ver →</span>
      </a>
      <a class="empresa-list-row" href="<?= site_url('cobros') . '?empresa_id=' . $empresa['id'] ?>">
        <div class="meta"><b>Cobros</b><small>Pagos recibidos por los honorarios</small></div>
        <span class="btn btn-ghost btn-sm">Ver →</span>
      </a>
      <a class="empresa-list-row" href="<?= site_url('empresas/' . $empresa['id'] . '/timbrados') ?>">
        <div class="meta"><b>Timbrados</b><small>Numeración autorizada por la SET</small></div>
        <span class="btn btn-ghost btn-sm">Ver →</span>
      </a>
    </div>
  </div>
</div>

<?= csrf_field() ?>

<!-- ============ modal: Consultar Marangatú (progreso en vivo) ============ -->
<dialog id="dialogConsultaMarangatu" style="border:none;border-radius:10px;padding:0;max-width:460px;width:90%">
  <div style="padding:20px">
    <h3 style="margin-top:0">Consultar Marangatú</h3>
    <div id="consultaMarangatuIntro">
      <p class="hint">
        Trae de una sola vez: datos básicos del contribuyente, últimas declaraciones, cuenta corriente,
        timbrados preimpresos (últimos 5 años, todos los estados) y certificado de cumplimiento tributario.
        Es un login real contra Marangatú y puede tardar más de un minuto.
      </p>
      <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end">
        <button type="button" class="btn btn-ghost" data-cerrar-dialog="dialogConsultaMarangatu">Cancelar</button>
        <button type="button" class="btn btn-primary" id="btnIniciarConsultaMarangatu">Consultar</button>
      </div>
    </div>

    <div id="consultaMarangatuProgresoWrap" style="display:none">
      <p class="hint" id="consultaMarangatuPaso">Iniciando…</p>
      <div style="background:var(--paper-100);border-radius:999px;height:10px;overflow:hidden;margin:14px 0">
        <div id="consultaMarangatuBarra" style="background:var(--accent);height:100%;width:0%;transition:width .4s ease"></div>
      </div>
      <p class="hint" id="consultaMarangatuEta" style="color:var(--ink-400)">Esto puede tardar más de un minuto. No cierres esta ventana.</p>
      <div id="consultaMarangatuErrorWrap" class="alert alert-error" style="display:none;margin-top:14px"></div>
    </div>
  </div>
</dialog>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  const btnAbrir   = document.getElementById('btnAbrirConsultaMarangatu');
  const dialog     = document.getElementById('dialogConsultaMarangatu');
  const intro      = document.getElementById('consultaMarangatuIntro');
  const progresoW  = document.getElementById('consultaMarangatuProgresoWrap');
  const btnIniciar = document.getElementById('btnIniciarConsultaMarangatu');
  const pasoTexto  = document.getElementById('consultaMarangatuPaso');
  const barra      = document.getElementById('consultaMarangatuBarra');
  const etaTexto   = document.getElementById('consultaMarangatuEta');
  const errorWrap  = document.getElementById('consultaMarangatuErrorWrap');
  const empresaId  = <?= (int) $empresa['id'] ?>;
  const csrfInput  = document.querySelector('input[name="<?= esc(csrf_token()) ?>"]');

  if (!btnAbrir) return;

  let csrfActual = csrfInput ? csrfInput.value : '';
  let inicioMs   = null;
  let cancelado  = false;

  btnAbrir.addEventListener('click', () => {
    cancelado = false;
    intro.style.display = '';
    progresoW.style.display = 'none';
    errorWrap.style.display = 'none';
    dialog.showModal();
  });

  dialog.addEventListener('close', () => { cancelado = true; });

  function formatoEta(segundos) {
    if (segundos < 60) return `~${Math.max(1, Math.round(segundos))}s restantes`;
    return `~${Math.round(segundos / 60)} min restantes`;
  }

  function actualizarProgreso(estado) {
    const totales     = estado.pasos_totales || 6;
    const completados = estado.pasos_completados || 0;
    const pct = Math.round((completados / totales) * 100);
    barra.style.width = pct + '%';
    pasoTexto.textContent = estado.paso_actual || 'Procesando…';

    if (completados > 0 && inicioMs) {
      const transcurridoS = (Date.now() - inicioMs) / 1000;
      const restanteS = (transcurridoS / completados) * (totales - completados);
      etaTexto.textContent = formatoEta(restanteS) + ' (aproximado)';
    }
  }

  async function iniciarPolling(jobId) {
    if (cancelado) return;

    let estado;
    try {
      const r = await fetch(`<?= site_url('empresas/' . $empresa['id'] . '/consultar-marangatu/estado') ?>/${jobId}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      estado = await r.json();
    } catch (err) {
      if (!cancelado) setTimeout(() => iniciarPolling(jobId), 3000);
      return;
    }

    if (!estado.ok) {
      errorWrap.style.display = '';
      errorWrap.textContent = estado.error || 'No se pudo consultar el estado.';
      return;
    }

    if (estado.estado === 'completo') {
      barra.style.width = '100%';
      pasoTexto.textContent = 'Consulta completa';
      etaTexto.textContent = '';
      window.location.href = `<?= site_url('empresas/' . $empresa['id'] . '/consultar-marangatu/resultado') ?>/${jobId}`;
      return;
    }

    if (estado.estado === 'error') {
      errorWrap.style.display = '';
      errorWrap.textContent = estado.error || 'La consulta terminó con error.';
      return;
    }

    actualizarProgreso(estado);
    if (!cancelado) setTimeout(() => iniciarPolling(jobId), 3000);
  }

  btnIniciar.addEventListener('click', async () => {
    intro.style.display = 'none';
    progresoW.style.display = '';
    errorWrap.style.display = 'none';
    barra.style.width = '0%';
    pasoTexto.textContent = 'Iniciando sesión en Marangatú…';
    etaTexto.textContent = 'Esto puede tardar más de un minuto. No cierres esta ventana.';
    inicioMs = Date.now();

    try {
      const r = await fetch(`<?= site_url('empresas/' . $empresa['id'] . '/consultar-marangatu/iniciar') ?>`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          '<?= esc(csrf_header()) ?>': csrfActual,
        },
      });
      const res = await r.json();
      if (res.csrf_token) csrfActual = res.csrf_token;

      if (!res.ok) {
        errorWrap.style.display = '';
        errorWrap.textContent = res.error || 'No se pudo iniciar la consulta.';
        return;
      }

      iniciarPolling(res.job_id);
    } catch (err) {
      errorWrap.style.display = '';
      errorWrap.textContent = 'Error de red iniciando la consulta.';
    }
  });

  document.querySelectorAll('[data-cerrar-dialog]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById(btn.dataset.cerrarDialog).close();
    });
  });
})();
</script>
<?= $this->endSection() ?>
