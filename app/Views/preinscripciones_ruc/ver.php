<?= $this->extend('layout/shell') ?>

<?php
$generales   = $datos['generales'] ?? [];
$domicilio   = $datos['domicilio'] ?? [];
$operaciones = $datos['operaciones'] ?? [];
?>

<?= $this->section('content') ?>

<div class="page-head">
  <div>
    <h1><?= esc(trim(($fila['nombres'] ?? '') . ' ' . ($fila['apellidos'] ?? '')) ?: 'Preinscripción #' . $fila['id']) ?></h1>
    <p><?= esc($fila['tipo_documento']) ?> <?= esc($fila['numero_documento']) ?> · recibido <?= esc($fila['created_at']) ?></p>
  </div>
  <a href="<?= site_url('preinscripciones-ruc') ?>" class="btn btn-ghost">Volver</a>
</div>

<div class="card" style="max-width:720px;">
  <p class="auth-eyebrow">Avance del trámite</p>
  <?php if ($fila['estado'] === 'rechazado') : ?>
    <div class="alert alert-error">Rechazado<?= $fila['observacion'] ? ' — ' . esc($fila['observacion']) : '' ?></div>
  <?php else :
    $claves = array_keys($pasosEnOrden);
    $indiceActual = array_search($fila['estado'], $claves, true);
    $indiceActual = $indiceActual === false ? 0 : $indiceActual;
  ?>
    <div style="display:flex;gap:4px;margin-top:8px;">
      <?php foreach ($claves as $i => $clave) : ?>
        <div style="flex:1;height:6px;border-radius:3px;background:<?= $i <= $indiceActual ? 'var(--accent)' : 'var(--line-subtle)' ?>;" title="<?= esc($pasosEnOrden[$clave]) ?>"></div>
      <?php endforeach; ?>
    </div>
    <p style="margin-top:8px;font-size:14px;color:var(--ink-soft);">
      Paso <?= $indiceActual + 1 ?> de <?= count($claves) ?>: <b><?= esc($pasosEnOrden[$fila['estado']] ?? $fila['estado']) ?></b>
    </p>
  <?php endif; ?>
</div>

<div class="card" style="max-width:720px;margin-top:20px;">
  <p class="auth-eyebrow">Estado</p>
  <form method="post" action="<?= site_url('preinscripciones-ruc/' . $fila['id'] . '/estado') ?>">
    <?= csrf_field() ?>
    <select name="estado" class="select">
      <?php foreach ($estados as $valor => $label) : ?>
        <option value="<?= esc($valor) ?>" <?= $fila['estado'] === $valor ? 'selected' : '' ?>><?= esc($label) ?></option>
      <?php endforeach; ?>
    </select>
    <textarea name="observacion" class="input" placeholder="Observación (opcional)" style="width:100%;margin-top:8px;min-height:70px;"><?= esc($fila['observacion'] ?? '') ?></textarea>
    <button type="submit" class="btn btn-primary" style="margin-top:8px;">Guardar</button>
  </form>
</div>

<div class="card" style="max-width:720px;margin-top:20px;">
  <p class="auth-eyebrow">Documentos adjuntos</p>
  <div style="display:flex;gap:16px;flex-wrap:wrap;">
    <?php if ($fila['cedula_archivo']) : ?>
      <a href="<?= site_url('preinscripciones-ruc/' . $fila['id'] . '/archivo/cedula') ?>" target="_blank">
        <img src="<?= site_url('preinscripciones-ruc/' . $fila['id'] . '/archivo/cedula') ?>" alt="Cédula" style="max-width:280px;border-radius:8px;border:1px solid var(--line-subtle);">
      </a>
    <?php endif; ?>
    <?php if ($fila['selfie_archivo']) : ?>
      <a href="<?= site_url('preinscripciones-ruc/' . $fila['id'] . '/archivo/selfie') ?>" target="_blank">
        <img src="<?= site_url('preinscripciones-ruc/' . $fila['id'] . '/archivo/selfie') ?>" alt="Selfie" style="max-width:280px;border-radius:8px;border:1px solid var(--line-subtle);">
      </a>
    <?php endif; ?>
  </div>
</div>

<div class="card" style="max-width:720px;margin-top:20px;">
  <p class="auth-eyebrow">Datos generales</p>
  <table class="tabla-scaffold">
    <tr><td>Documento</td><td><?= esc(($generales['tipoDocumento'] ?? '') . ' ' . ($generales['numeroDocumento'] ?? '')) ?></td></tr>
    <tr><td>Fecha de nacimiento</td><td><?= esc($generales['fechaNacimiento'] ?? '—') ?></td></tr>
    <tr><td>Nombre de fantasía</td><td><?= esc($generales['nombreFantasia'] ?? '—') ?></td></tr>
    <tr><td>Correo principal</td><td><?= esc($generales['correoPrincipal'] ?? '—') ?></td></tr>
    <tr><td>Correo solicitante</td><td><?= esc($generales['correoSolicitante'] ?? '—') ?></td></tr>
  </table>
</div>

<div class="card" style="max-width:720px;margin-top:20px;">
  <p class="auth-eyebrow">Domicilio fiscal</p>
  <table class="tabla-scaffold">
    <tr><td>Dirección</td><td><?= esc(trim(($domicilio['tipoDireccion'] ?? '') . ' ' . ($domicilio['nombreDireccion'] ?? '') . ' ' . ($domicilio['numeroInmueble'] ?? ''))) ?></td></tr>
    <tr><td>Barrio</td><td><?= esc($domicilio['barrioId'] ?? '—') ?></td></tr>
    <tr><td>Referencias</td><td><?= esc($domicilio['referencias'] ?? '—') ?></td></tr>
    <tr><td>Celular</td><td><?= esc(($domicilio['telefonoCelular']['prefijo'] ?? '') . ' ' . ($domicilio['telefonoCelular']['numero'] ?? '')) ?></td></tr>
    <tr><td>Ubicación</td>
      <td>
        <?php if (($domicilio['lat'] ?? null) !== null) : ?>
          <a href="https://www.openstreetmap.org/?mlat=<?= esc($domicilio['lat']) ?>&mlon=<?= esc($domicilio['lng']) ?>&zoom=17" target="_blank">
            <?= esc($domicilio['lat']) ?>, <?= esc($domicilio['lng']) ?>
          </a>
        <?php else : ?>
          —
        <?php endif; ?>
      </td>
    </tr>
  </table>
</div>

<div class="card" style="max-width:720px;margin-top:20px;">
  <p class="auth-eyebrow">Operaciones</p>
  <table class="tabla-scaffold">
    <tr><td>Actividades</td>
      <td>
        <?php foreach (($operaciones['actividades'] ?? []) as $a) : ?>
          <?= esc($a['actividadNombre'] ?? '') ?><?= ! empty($a['principal']) ? ' (Principal)' : '' ?><br>
        <?php endforeach; ?>
      </td>
    </tr>
    <tr><td>Mes de cierre</td><td><?= esc($operaciones['mesCierre'] ?? '—') ?></td></tr>
    <tr><td>Exportador</td><td><?= isset($operaciones['exportador']) ? ($operaciones['exportador'] ? 'Sí' : 'No') : '—' ?></td></tr>
    <tr><td>Obligaciones</td>
      <td>
        <?php foreach (($operaciones['obligaciones'] ?? []) as $o) : ?>
          <?= esc($o['codigo'] ?? '') ?><br>
        <?php endforeach; ?>
      </td>
    </tr>
  </table>
</div>

<?php if (! empty($fila['clave_marangatu_cifrada'])) : ?>
<div class="card" style="max-width:720px;margin-top:20px;">
  <p class="auth-eyebrow">Clave de Marangatú del contribuyente</p>
  <p style="font-size:13px;color:var(--ink-soft);">Cargada por el contribuyente para que gestiones el trámite en su nombre. Se guarda cifrada; solo se descifra al pedirla acá.</p>
  <button type="button" class="btn btn-ghost" onclick="verClaveMarangatu(<?= (int) $fila['id'] ?>)">Ver contraseña</button>
  <p id="claveMarangatuResultado" style="font-family:monospace;margin-top:8px;"></p>
</div>
<script>
async function verClaveMarangatu(id) {
  const res = await fetch(`<?= site_url('preinscripciones-ruc') ?>/${id}/clave-marangatu`);
  const data = await res.json();
  document.getElementById('claveMarangatuResultado').textContent = data.clave || '(no se pudo obtener)';
}
</script>
<?php endif; ?>

<details style="max-width:720px;margin-top:20px;">
  <summary style="cursor:pointer;color:var(--ink-soft);">Ver JSON completo</summary>
  <pre style="white-space:pre-wrap;background:var(--surface-sunken);padding:12px;border-radius:8px;font-size:12px;"><?= esc(json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
</details>

<?= $this->endSection() ?>
