<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1><?= esc($titulo) ?></h1></div>
  <a href="<?= site_url($ruta . '/nuevo') ?>" class="btn btn-primary">
    <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 4v12M4 10h12"/></svg>
    Nuevo
  </a>
</div>

<div class="card">
  <?php if (empty($filas)): ?>
    <div class="empty-note"><b>Todavía no hay nada acá</b>Los cobros que cargues van a aparecer en esta lista.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tabla-scaffold">
        <thead>
          <tr>
            <?php foreach ($columnas as $label): ?>
              <th><?= esc($label) ?></th>
            <?php endforeach; ?>
            <th>Factura electrónica</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($filas as $fila): ?>
            <tr>
              <?php foreach (array_keys($columnas) as $campo): ?>
                <td><?= esc((string) ($fila[$campo] ?? '')) ?></td>
              <?php endforeach; ?>
              <td>
                <?php if (! empty($fila['factura_emitida_en'])): ?>
                  <span class="badge badge-ok" title="CDC: <?= esc($fila['cdc'] ?? '') ?>">Emitida</span>
                <?php else: ?>
                  <?php if (! empty($fila['factura_error'])): ?>
                    <span class="badge badge-danger" title="<?= esc($fila['factura_error']) ?>">Error</span>
                  <?php endif; ?>
                  <form method="post" action="<?= site_url($ruta . '/' . $fila['id'] . '/emitir-factura') ?>" class="form-emitir-factura" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="empresa_id" value="<?= esc($_GET['empresa_id'] ?? '') ?>">
                    <button type="submit" class="btn btn-ghost btn-sm"><?= ! empty($fila['factura_error']) ? 'Reintentar' : 'Emitir factura' ?></button>
                  </form>
                <?php endif; ?>
              </td>
              <td><a class="btn btn-ghost btn-sm" href="<?= site_url($ruta . '/' . $fila['id'] . '/editar') ?>">Editar</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div id="modalEmision" class="modal-emision" hidden>
  <div class="modal-emision-caja">
    <div id="modalEmisionProgreso">
      <div class="modal-emision-spinner"></div>
      <p id="modalEmisionPaso">Iniciando...</p>
      <small>Esto puede tardar varios minutos. No cierres ni recargues esta pestaña.</small>
    </div>
    <div id="modalEmisionResultado" hidden>
      <div id="modalEmisionIcono" class="modal-emision-icono"></div>
      <p id="modalEmisionMensaje"></p>
    </div>
  </div>
</div>

<style>
  .modal-emision {
    position: fixed; inset: 0; background: rgba(20, 22, 20, .55);
    display: flex; align-items: center; justify-content: center; z-index: 1000;
  }
  .modal-emision[hidden] { display: none; }
  .modal-emision-caja {
    background: #fff; border-radius: 14px; padding: 32px 36px; max-width: 360px;
    text-align: center; box-shadow: 0 10px 40px rgba(0,0,0,.25);
  }
  .modal-emision-caja p { font-weight: 600; margin: 16px 0 8px; }
  .modal-emision-caja small { color: #767b76; }
  .modal-emision-spinner {
    width: 36px; height: 36px; margin: 0 auto; border-radius: 50%;
    border: 4px solid rgba(0,0,0,.1); border-top-color: var(--accent, #2c6e49);
    animation: modal-emision-girar 0.8s linear infinite;
  }
  @keyframes modal-emision-girar { to { transform: rotate(360deg); } }
  .modal-emision-icono { font-size: 40px; line-height: 1; font-weight: 700; }
  .modal-emision-icono.ok { color: #2c6e49; }
  .modal-emision-icono.error { color: #b3261e; }
  #modalEmisionResultado p { font-weight: 600; margin: 14px 0 0; }
</style>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var modal = document.getElementById('modalEmision');
  var progreso = document.getElementById('modalEmisionProgreso');
  var pasoEl = document.getElementById('modalEmisionPaso');
  var resultado = document.getElementById('modalEmisionResultado');
  var iconoEl = document.getElementById('modalEmisionIcono');
  var mensajeEl = document.getElementById('modalEmisionMensaje');
  var estadoUrl = '<?= site_url($ruta . '/estado-emision') ?>';

  function mostrarResultado(ok, mensaje) {
    progreso.hidden = true;
    resultado.hidden = false;
    iconoEl.textContent = ok ? '✓' : '✕';
    iconoEl.className = 'modal-emision-icono ' + (ok ? 'ok' : 'error');
    mensajeEl.textContent = mensaje;
  }

  document.querySelectorAll('.form-emitir-factura').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!confirm('Esto emite una Factura Electrónica REAL ante la DNIT. ¿Confirmar?')) {
        ev.preventDefault();
        return;
      }
      ev.preventDefault();

      progreso.hidden = false;
      resultado.hidden = true;
      pasoEl.textContent = 'Iniciando...';
      modal.hidden = false;

      var encuesta = setInterval(function () {
        fetch(estadoUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (data && data.paso && data.paso !== 'inactivo') {
              pasoEl.textContent = data.paso;
            }
          })
          .catch(function () {});
      }, 2000);

      fetch(form.action, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: new FormData(form),
      })
        .then(function (resp) { return resp.json(); })
        .then(function (data) {
          clearInterval(encuesta);
          mostrarResultado(!!data.ok, data.mensaje || (data.ok ? 'Factura emitida.' : 'No se pudo emitir la factura.'));
          setTimeout(function () {
            window.location.href = data.volverA || form.action;
          }, 2500);
        })
        .catch(function () {
          clearInterval(encuesta);
          modal.hidden = true;
          alert('No se pudo contactar al servicio de emisión. Intentá de nuevo.');
        });
    });
  });
})();
</script>
<?= $this->endSection() ?>
