<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<style>
  .marangatu-expandible > summary{ list-style:none; cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:12px; }
  .marangatu-expandible > summary::-webkit-details-marker{ display:none; }
  .marangatu-expandible > summary .marangatu-titulo{ display:flex; align-items:center; gap:8px; min-width:0; }
  .marangatu-chevron{ flex:none; transition:transform .15s ease; color:var(--ink-400); }
  .marangatu-expandible[open] > summary .marangatu-chevron{ transform:rotate(90deg); }
  .marangatu-expandible > summary.card-head{ background:var(--accent-soft); }
  .marangatu-ver-link{ font-size:11.5px; color:var(--ink-400); text-decoration:none; font-weight:600; white-space:nowrap; }
  .marangatu-ver-link:hover{ color:var(--accent); }
</style>

<?php
$etiquetasTipo = [
    'consulta_completa'        => 'Consulta completa',
    'cuenta_corriente'         => 'Cuenta corriente',
    'comprobantes_registrados' => 'Comprobantes registrados',
    'estado_cuenta'            => 'Estado de cuenta',
    'timbrados'                => 'Timbrados',
];
?>

<div class="page-head">
  <div>
    <h1><?= esc($etiquetasTipo[$consulta['tipo']] ?? $consulta['tipo']) ?></h1>
    <p><?= esc($empresa['razon_social']) ?> · <?= esc($consulta['created_at']) ?></p>
  </div>
  <a href="<?= site_url('empresas/' . $empresa['id'] . '/marangatu') ?>" class="btn btn-ghost">← Volver al historial</a>
</div>

<?php if (! $consulta['exitoso']): ?>
  <div class="alert alert-error">Esta consulta terminó con error: <?= esc(is_string($datos) ? $datos : json_encode($datos, JSON_UNESCAPED_UNICODE)) ?></div>
<?php elseif ($consulta['tipo'] === 'consulta_completa'): ?>
  <?php
  $secciones = [
      'datos_basicos'            => 'Datos Básicos del Contribuyente',
      'declaraciones'            => 'Últimas Declaraciones (12 meses)',
      'declaraciones_informativas' => 'Declaraciones Informativas (12 meses)',
      'cuenta_corriente_resumen' => 'Cuenta Corriente · Resumen',
      'cuenta_corriente_estado'  => 'Cuenta Corriente · Estado Detallado',
      'timbrados'                => 'Timbrados Preimpresos (últimos 5 años)',
      'certificado_cumplimiento' => 'Certificado de Cumplimiento Tributario',
  ];
  $subseccionesDatosBasicos = [
      'resumen_y_domicilio'          => 'Resumen y Domicilio',
      'generales'                    => 'Generales',
      'relaciones'                   => 'Relaciones',
      'obligaciones'                 => 'Obligaciones',
      'actividades_economicas'       => 'Actividades Económicas',
      'porcentajes_actividades'      => 'Porcentajes',
      'establecimientos'             => 'Establecimientos',
      'terceros_que_me_representan'  => 'Terceros que me representan',
      'terceros_autorizados_por_mi'  => 'Terceros autorizados por mí',
      'actividad_aduanera'           => 'Actividad Aduanera',
  ];

  $declaracionesFilas = $datos['declaraciones']['datos']['declaraciones'] ?? [];
  $ultimaIva = marangatu_fila_mas_reciente($declaracionesFilas, 'fecha_declaracion', static fn ($f) => str_contains(strtoupper($f['formulario'] ?? ''), 'IVA'));

  $informativasFilas = $datos['declaraciones_informativas']['datos']['declaraciones'] ?? [];
  $ultimaInformativa = marangatu_fila_mas_reciente($informativasFilas, 'periodo');

  $timbradosFilas = $datos['timbrados']['datos']['timbrados'] ?? [];
  $ultimoTimbrado = marangatu_fila_mas_reciente($timbradosFilas, 'fecha_registro');
  ?>

  <?php
  $linkIva = $ultimaIva ? marangatu_url_absoluta((string) ($ultimaIva['url_detalle'] ?? '')) : null;
  $linkInformativa = $ultimaInformativa ? marangatu_url_absoluta((string) ($ultimaInformativa['urlDocumento'] ?? '')) : null;
  $linkTimbrado = $ultimoTimbrado ? marangatu_url_absoluta((string) ($ultimoTimbrado['url_detalle'] ?? '')) : null;
  ?>
  <div class="kpi-row">
    <div class="kpi">
      <div class="eyebrow">Última Declaración IVA</div>
      <?php if ($ultimaIva): ?>
        <div class="value"><?= esc($ultimaIva['periodo'] ?? '—') ?></div>
        <div class="delta">
          Presentada <?= esc($ultimaIva['fecha_declaracion'] ?? '—') ?> · <?= esc($ultimaIva['estado'] ?? '—') ?>
          <?php if ($linkIva): ?> · <a href="<?= esc($linkIva, 'attr') ?>" target="_blank" rel="noopener" class="marangatu-ver-link">ver →</a><?php endif; ?>
        </div>
      <?php else: ?>
        <div class="value">—</div>
        <div class="delta">Sin declaraciones de IVA en los últimos 12 meses</div>
      <?php endif; ?>
    </div>
    <div class="kpi">
      <div class="eyebrow">Última Declaración Informativa</div>
      <?php if ($ultimaInformativa): ?>
        <?php $periodoFmt = preg_match('#^(\d{4})(\d{2})$#', (string) ($ultimaInformativa['periodo'] ?? ''), $m) ? $m[2] . '/' . $m[1] : ($ultimaInformativa['periodo'] ?? '—'); ?>
        <div class="value"><?= esc($periodoFmt) ?></div>
        <div class="delta">
          <?= esc($ultimaInformativa['formulario'] ?? '—') ?> · <?= esc($ultimaInformativa['fechaDeclaracion'] ?? '—') ?>
          <?php if ($linkInformativa): ?> · <a href="<?= esc($linkInformativa, 'attr') ?>" target="_blank" rel="noopener" class="marangatu-ver-link">ver →</a><?php endif; ?>
        </div>
      <?php else: ?>
        <div class="value">—</div>
        <div class="delta">Sin declaraciones informativas en los últimos 12 meses</div>
      <?php endif; ?>
    </div>
    <div class="kpi">
      <div class="eyebrow">Último Timbrado</div>
      <?php if ($ultimoTimbrado): ?>
        <div class="value"><?= esc($ultimoTimbrado['timbrado'] ?? '—') ?></div>
        <div class="delta<?= ($ultimoTimbrado['dias_para_vencer'] ?? null) !== null && $ultimoTimbrado['dias_para_vencer'] <= 60 ? ' warn' : '' ?>">
          <?= esc($ultimoTimbrado['estado'] ?? '—') ?> · vence <?= esc($ultimoTimbrado['fecha_fin_vigencia'] ?? '—') ?>
          <?php if ($linkTimbrado): ?> · <a href="<?= esc($linkTimbrado, 'attr') ?>" target="_blank" rel="noopener" class="marangatu-ver-link">ver →</a><?php endif; ?>
        </div>
      <?php else: ?>
        <div class="value">—</div>
        <div class="delta">Sin timbrados registrados</div>
      <?php endif; ?>
    </div>
  </div>

  <?php foreach ($secciones as $clave => $etiqueta): ?>
    <?php $seccion = $datos[$clave] ?? null; ?>
    <details class="card marangatu-expandible" style="margin-bottom:16px">
      <summary class="card-head">
        <span class="marangatu-titulo">
          <h3 style="margin:0"><?= esc($etiqueta) ?></h3>
          <?php if ($seccion && empty($seccion['ok'])): ?>
            <span class="badge badge-danger">Error</span>
          <?php endif; ?>
        </span>
        <svg class="marangatu-chevron" width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 4l6 6-6 6"/></svg>
      </summary>

      <div style="padding:16px 18px">
        <?php if (! $seccion): ?>
          <p class="hint">No se intentó esta sección.</p>
        <?php elseif (empty($seccion['ok'])): ?>
          <p class="hint">No se pudo traer: <?= esc($seccion['error'] ?? 'error desconocido') ?></p>
        <?php elseif ($clave === 'datos_basicos'): ?>
          <?php foreach ($subseccionesDatosBasicos as $subclave => $subetiqueta): ?>
            <?php $sub = $seccion['datos'][$subclave] ?? null; ?>
            <details class="marangatu-expandible" style="margin:8px 0;border:1px solid var(--line);border-radius:var(--radius-s);padding:0 12px">
              <summary style="padding:10px 0;font-weight:600">
                <span class="marangatu-titulo">
                  <?= esc($subetiqueta) ?>
                  <?php if ($sub && empty($sub['ok'])): ?><span class="badge badge-danger">Error</span><?php endif; ?>
                </span>
                <svg class="marangatu-chevron" width="14" height="14" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 4l6 6-6 6"/></svg>
              </summary>
              <div style="padding-bottom:12px">
                <?php if (! $sub): ?>
                  <p class="hint">No se intentó.</p>
                <?php elseif (empty($sub['ok'])): ?>
                  <p class="hint">No se pudo traer: <?= esc($sub['error'] ?? 'error desconocido') ?></p>
                <?php else: ?>
                  <?= marangatu_render_valor($sub['datos'] ?? null) ?>
                <?php endif; ?>
              </div>
            </details>
          <?php endforeach; ?>
        <?php else: ?>
          <?= marangatu_render_valor($seccion['datos'] ?? null) ?>
        <?php endif; ?>
      </div>
    </details>
  <?php endforeach; ?>
<?php else: ?>
  <details class="card marangatu-expandible">
    <summary class="card-head">
      <span class="marangatu-titulo"><h3 style="margin:0">Datos extraídos</h3></span>
      <svg class="marangatu-chevron" width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 4l6 6-6 6"/></svg>
    </summary>
    <div style="padding:16px 18px">
      <?= marangatu_render_valor($datos) ?>
    </div>
  </details>
<?php endif; ?>

<?= $this->endSection() ?>
