<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div>
    <h1>Preinscripciones RUC</h1>
    <p>Conectá la app pública de carga de datos (factico-ruc-intake) para que las solicitudes lleguen directo acá.</p>
  </div>
</div>

<div class="card" style="max-width:640px;">
  <p class="auth-eyebrow">Clave de conexión</p>
  <?php if (! empty($contador['api_key_preinscripciones'])) : ?>
    <p>Pegá esto como <code>NEXT_PUBLIC_FACTICO_PREINSCRIPCIONES_API_KEY</code> en la configuración de la app en Vercel:</p>
    <p style="font-family:monospace;font-size:14px;background:var(--surface-sunken);padding:10px 14px;border-radius:6px;word-break:break-all;">
        <?= esc($contador['api_key_preinscripciones']) ?>
    </p>
  <?php else : ?>
    <p style="color:var(--ink-soft);">Todavía no generaste una clave.</p>
  <?php endif; ?>

  <form action="<?= site_url('integraciones/preinscripciones-ruc/generar-clave') ?>" method="post" style="margin-top:16px;">
    <?= csrf_field() ?>
    <button type="submit"><?= empty($contador['api_key_preinscripciones']) ? 'Generar clave' : 'Generar una nueva (invalida la anterior)' ?></button>
  </form>
</div>

<div class="card" style="max-width:640px;margin-top:20px;">
  <p class="auth-eyebrow">Endpoint</p>
  <p style="font-family:monospace;font-size:13px;background:var(--surface-sunken);padding:10px 14px;border-radius:6px;word-break:break-all;">
    POST <?= esc(site_url('preinscripciones-ruc/recibir')) ?>
  </p>
  <p style="font-size:13px;color:var(--ink-soft);">
    Header <code>X-Api-Key</code> con la clave de arriba, body <code>multipart/form-data</code> con <code>solicitud</code> (JSON), <code>cedula</code> y <code>selfie</code> (archivos).
  </p>
</div>

<?= $this->endSection() ?>
