<?= $this->include('layout/app_header') ?>

<h1>Bot de Telegram</h1>
<p style="color:var(--ink-soft);max-width:60ch;">
    El bot captura facturas por foto y las carga directo en Comprobantes. Para usarlo, vinculá tu chat de Telegram una vez.
</p>

<div class="card" style="max-width:520px;margin-top:20px;">
    <p class="auth-eyebrow">Paso 1 — vincular</p>
    <?php if (! empty($contador['codigo_vinculacion'])) : ?>
        <p>Mandale esto al bot desde Telegram:</p>
        <p style="font-family:monospace;font-size:20px;background:var(--surface-sunken);padding:10px 14px;border-radius:6px;display:inline-block;">
            /start <?= esc($contador['codigo_vinculacion']) ?>
        </p>
    <?php else : ?>
        <p style="color:var(--ink-soft);">Todavía no generaste un código.</p>
    <?php endif; ?>

    <form action="<?= site_url('integraciones/telegram/generar-codigo') ?>" method="post" style="margin-top:16px;">
        <?= csrf_field() ?>
        <button type="submit"><?= empty($contador['codigo_vinculacion']) ? 'Generar código' : 'Generar uno nuevo' ?></button>
    </form>
    <p style="margin-top:10px;font-size:13px;color:var(--ink-faint);">
        El mismo código sirve para vincular el chat de todo tu equipo — no hace falta uno por persona.
    </p>
</div>

<div class="card" style="max-width:520px;margin-top:20px;">
    <p class="auth-eyebrow">Paso 2 — usar</p>
    <p style="font-size:14px;color:var(--ink-soft);">
        Ya vinculado, en el chat: <code>/ruc 1234567-8</code> para elegir el cliente, elegís el libro, y le mandás la foto de la factura.
    </p>
</div>

<div class="card" style="max-width:520px;margin-top:20px;">
    <p class="auth-eyebrow">Chats vinculados</p>
    <?php if (empty($chats)) : ?>
        <p style="color:var(--ink-faint);font-size:14px;">Ninguno todavía.</p>
    <?php else : ?>
        <ul style="margin:0;padding-left:18px;font-size:14px;">
            <?php foreach ($chats as $chat) : ?>
                <li><?= esc($chat['telegram_nombre'] ?: 'Sin nombre') ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?= $this->include('layout/app_footer') ?>
