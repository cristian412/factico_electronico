<?= $this->extend('layout/shell') ?>

<?= $this->section('content') ?>

<div class="page-head">
  <div><h1>Configuración de carga de comprobantes</h1><p><?= esc($empresa['razon_social']) ?> — reglas de negocio que usa "Cargar comprobante" para esta empresa</p></div>
</div>

<form action="<?= site_url('empresas/' . $empresa['id'] . '/configuracion-contable/defaults') ?>" method="post">
  <?= csrf_field() ?>

  <div class="card" style="max-width:680px;margin-bottom:20px">
    <div class="card-head"><h3>Pantalla de carga de comprobantes</h3></div>
    <div class="form-panel">
      <div class="field-grid">
        <?= scaffold_campos($camposPantalla, $valoresDefaults) ?>
      </div>
    </div>
  </div>

  <div class="card" style="max-width:680px;margin-bottom:20px">
    <div class="card-head"><h3>Valores por defecto para carga rápida</h3></div>
    <div class="form-panel">
      <p class="hint" style="margin:-6px 0 14px">Se usan para precargar cada comprobante nuevo de esta empresa — se pueden ajustar comprobante por comprobante igual.</p>
      <div class="field-grid">
        <?= scaffold_campos($camposDefaults, $valoresDefaults) ?>
      </div>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar</button></div>
  </div>
</form>

<div class="card" style="max-width:680px;margin-bottom:20px">
  <div class="card-head"><h3>Timbrados de venta</h3></div>
  <div style="padding:18px 22px">
    <p class="hint" style="margin:0 0 14px">Timbrado, vigencia y numeración de los comprobantes de venta — el próximo número sale solo al cargar una venta de este tipo (ver "Cargar comprobante").</p>
    <?php if (empty($timbrados)): ?>
      <div class="empty-note"><b>Todavía no hay timbrados cargados</b>Sin uno configurado, la numeración de ventas sigue siendo manual.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Tipo de comprobante</th><th>Timbrado</th><th>Vigencia</th><th>Próximo número</th></tr></thead>
          <tbody>
            <?php foreach ($timbrados as $t): ?>
              <tr>
                <td><?= esc($t['tipo_comprobante']) ?></td>
                <td class="strong"><?= esc($t['timbrado']) ?></td>
                <td><?= esc($t['fecha_inicio_vigencia'] ?: '—') ?> a <?= esc($t['fecha_fin_vigencia'] ?: '—') ?></td>
                <td><?= esc($t['proximo_numero_formato']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
  <div class="form-actions"><a href="<?= site_url('empresas/' . $empresa['id'] . '/timbrados') ?>" class="btn btn-primary">Gestionar timbrados</a></div>
</div>

<?php if (empty($opcionesCuenta)): ?>
  <div class="card">
    <div class="empty-note">
      <b>Esta empresa todavía no tiene cuentas asignables</b>
      Cargá primero su <a href="<?= site_url('empresas/' . $empresa['id'] . '/cuentas') ?>" style="color:var(--ink-700)">plan de cuentas</a> para poder configurar esto.
    </div>
  </div>
<?php else: ?>

  <?php
    // Filas de la tabla de Compras: (nombre del campo) => [label, lado
    // del asiento en el Debe/Haber]. "cuenta_compras" no es una cuenta
    // fija de ConfiguracionContable, sino la imputación por defecto del
    // libro (ImputacionContable, fusionada acá desde "Cuenta por
    // defecto por libro" — ver ConfiguracionContableController).
    $comprasCuenta = ['cuenta_compras' => ['label' => 'Cuenta', 'valor' => $imputacionesPorLibro['compras'] ?? '', 'lado' => 'debe']];
    // Precarga de "Cuenta de inversión" en un comprobante nuevo (activo
    // fijo, campo "Monto inversión" en Cargar comprobante) — no es LA
    // cuenta de inversión de la empresa (varía según qué se compró:
    // Rodados, Muebles y Útiles, Equipos...), es solo la más usual para
    // no elegirla a mano siempre; la cuenta puntual del comprobante
    // siempre puede cambiarla, igual que el resto de esta card.
    $comprasInversion = ['default_cuenta_inversion_id' => ['label' => 'Cuenta de inversión', 'valor' => $empresa['default_cuenta_inversion_id'] ?? '', 'lado' => 'debe']];
    $comprasFormaPago = [
      'Contado' => [
        'cuenta_caja_id'   => 'Efectivo',
        'cuenta_bancos_id' => 'Cheque',
      ],
      'Crédito' => [
        'cuenta_proveedores_id'          => 'Factura Crédito',
        'cuenta_documentos_por_pagar_id' => 'Pagaré',
      ],
    ];
    $comprasIva = [
      'cuenta_iva_credito_10_id' => 'IVA 10%',
      'cuenta_iva_credito_5_id'  => 'IVA 5%',
    ];
    $comprasRetenciones = [
      'cuenta_retencion_iva_compras_id'   => 'Retención IVA a pagar',
      'cuenta_retencion_renta_compras_id' => 'Retención Renta a pagar',
    ];
    $selectCuenta = static fn (string $nombre, $valorActual): string => cuenta_picker($nombre, $valorActual, $opcionesCuenta);
  ?>
  <form action="<?= site_url('empresas/' . $empresa['id'] . '/configuracion-contable/compras') ?>" method="post">
    <?= csrf_field() ?>

    <div class="card" style="max-width:680px;margin-bottom:20px">
      <div class="card-head"><h3>Compras</h3></div>
      <div style="padding:6px 22px 0">
        <p class="hint" style="margin:0 0 10px">A qué cuenta va cada compra según cómo se pagó. La cuenta puntual elegida al cargar el comprobante siempre gana sobre esto (ver "Cargar comprobante").</p>
      </div>
      <div class="table-wrap">
        <table class="tabla-cuentas-config">
          <thead><tr><th></th><th>Valores por defecto</th><th>Debe</th><th>Haber</th></tr></thead>
          <tbody>
            <?php foreach ($comprasCuenta as $nombre => $fila): ?>
              <tr>
                <td class="strong"><?= esc($fila['label']) ?></td>
                <td><?= $selectCuenta($nombre, $fila['valor']) ?></td>
                <td class="marca"><?= $fila['lado'] === 'debe' ? 'x' : '' ?></td>
                <td class="marca"><?= $fila['lado'] === 'haber' ? 'x' : '' ?></td>
              </tr>
            <?php endforeach; ?>
            <?php foreach ($comprasInversion as $nombre => $fila): ?>
              <tr>
                <td class="strong" title="Precarga el campo 'Cuenta de inversión' al cargar un comprobante con monto de inversión (activo fijo) — se puede cambiar comprobante por comprobante, según qué se haya comprado.">Cuenta de inversión</td>
                <td><?= $selectCuenta($nombre, $fila['valor']) ?></td>
                <td class="marca"><?= $fila['lado'] === 'debe' ? 'x' : '' ?></td>
                <td class="marca"><?= $fila['lado'] === 'haber' ? 'x' : '' ?></td>
              </tr>
            <?php endforeach; ?>

            <tr class="grupo-row"><td colspan="4">Forma de Pago</td></tr>
            <?php foreach ($comprasFormaPago as $subgrupo => $campos): ?>
              <tr class="subgrupo-row"><td colspan="4"><?= esc($subgrupo) ?></td></tr>
              <?php foreach ($campos as $nombre => $label): ?>
                <tr>
                  <td class="indent"><?= esc($label) ?></td>
                  <td><?= $selectCuenta($nombre, $valores[$nombre] ?? '') ?></td>
                  <td class="marca"></td>
                  <td class="marca">x</td>
                </tr>
              <?php endforeach; ?>
            <?php endforeach; ?>

            <?php foreach ($comprasIva as $nombre => $label): ?>
              <tr>
                <td class="strong"><?= esc($label) ?></td>
                <td><?= $selectCuenta($nombre, $valores[$nombre] ?? '') ?></td>
                <td class="marca">x</td>
                <td class="marca"></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div style="padding:14px 22px 4px;border-top:1px solid var(--line)">
        <p class="hint" style="margin:0 0 10px">Retenciones que la empresa practica al pagar (agente de retención) — quedan a pagar a la SET.</p>
      </div>
      <div class="table-wrap">
        <table class="tabla-cuentas-config">
          <tbody>
            <?php foreach ($comprasRetenciones as $nombre => $label): ?>
              <tr>
                <td class="strong"><?= esc($label) ?></td>
                <td><?= $selectCuenta($nombre, $valores[$nombre] ?? '') ?></td>
                <td class="marca"></td>
                <td class="marca">x</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar</button></div>
    </div>
  </form>

  <?php
    // Espejo de $comprasCuenta/$comprasFormaPago/... más arriba, pero
    // Debe/Haber invertidos: una venta acredita la Cuenta y el IVA
    // Débito, y debita la contrapartida (Caja/Bancos/Clientes/
    // Documentos por cobrar) y las retenciones a favor.
    $ventaCuenta = ['cuenta_ventas' => ['label' => 'Cuenta', 'valor' => $imputacionesPorLibro['ventas'] ?? '', 'lado' => 'haber']];
    $ventaFormaPago = [
      'Contado' => [
        'cuenta_caja_id'   => 'Efectivo',
        'cuenta_bancos_id' => 'Cheque',
      ],
      'Crédito' => [
        'cuenta_clientes_id'              => 'Factura Crédito',
        'cuenta_documentos_por_cobrar_id' => 'Pagaré',
      ],
    ];
    $ventaIva = [
      'cuenta_iva_debito_10_id' => 'IVA 10%',
      'cuenta_iva_debito_5_id'  => 'IVA 5%',
    ];
    $ventaRetenciones = [
      'cuenta_retencion_iva_ventas_id'   => 'Retención IVA a favor',
      'cuenta_retencion_renta_ventas_id' => 'Retención Renta a favor',
    ];
  ?>
  <form action="<?= site_url('empresas/' . $empresa['id'] . '/configuracion-contable/venta') ?>" method="post">
    <?= csrf_field() ?>

    <div class="card" style="max-width:680px;margin-bottom:20px">
      <div class="card-head"><h3>Ventas</h3></div>
      <div style="padding:6px 22px 0">
        <p class="hint" style="margin:0 0 10px">A qué cuenta va cada venta según cómo se cobró. La cuenta puntual elegida al cargar el comprobante siempre gana sobre esto (ver "Cargar comprobante").</p>
      </div>
      <div class="table-wrap">
        <table class="tabla-cuentas-config">
          <thead><tr><th></th><th>Valores por defecto</th><th>Debe</th><th>Haber</th></tr></thead>
          <tbody>
            <?php foreach ($ventaCuenta as $nombre => $fila): ?>
              <tr>
                <td class="strong"><?= esc($fila['label']) ?></td>
                <td><?= $selectCuenta($nombre, $fila['valor']) ?></td>
                <td class="marca"><?= $fila['lado'] === 'debe' ? 'x' : '' ?></td>
                <td class="marca"><?= $fila['lado'] === 'haber' ? 'x' : '' ?></td>
              </tr>
            <?php endforeach; ?>

            <tr class="grupo-row"><td colspan="4">Forma de Pago</td></tr>
            <?php foreach ($ventaFormaPago as $subgrupo => $campos): ?>
              <tr class="subgrupo-row"><td colspan="4"><?= esc($subgrupo) ?></td></tr>
              <?php foreach ($campos as $nombre => $label): ?>
                <tr>
                  <td class="indent"><?= esc($label) ?></td>
                  <td><?= $selectCuenta($nombre, $valores[$nombre] ?? '') ?></td>
                  <td class="marca">x</td>
                  <td class="marca"></td>
                </tr>
              <?php endforeach; ?>
            <?php endforeach; ?>

            <?php foreach ($ventaIva as $nombre => $label): ?>
              <tr>
                <td class="strong"><?= esc($label) ?></td>
                <td><?= $selectCuenta($nombre, $valores[$nombre] ?? '') ?></td>
                <td class="marca"></td>
                <td class="marca">x</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div style="padding:14px 22px 4px;border-top:1px solid var(--line)">
        <p class="hint" style="margin:0 0 10px">Retenciones que sufre la empresa al cobrar (le retiene el cliente) — quedan a favor contra la SET.</p>
      </div>
      <div class="table-wrap">
        <table class="tabla-cuentas-config">
          <tbody>
            <?php foreach ($ventaRetenciones as $nombre => $label): ?>
              <tr>
                <td class="strong"><?= esc($label) ?></td>
                <td><?= $selectCuenta($nombre, $valores[$nombre] ?? '') ?></td>
                <td class="marca">x</td>
                <td class="marca"></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar</button></div>
    </div>
  </form>

  <div class="card" style="max-width:680px">
    <div class="card-head"><h3>Cuenta por defecto por libro</h3></div>
    <form action="<?= site_url('empresas/' . $empresa['id'] . '/configuracion-contable/imputaciones') ?>" method="post">
      <?= csrf_field() ?>
      <div class="form-panel">
        <p class="hint" style="margin:-6px 0 14px">A qué cuenta del plan de cuentas va cada libro cuando no se elige una cuenta puntual al cargar el comprobante (ver "Cuenta (gravado 10%/5%/exento)" en Cargar comprobante — esa elección manual siempre gana). Dejá un libro en blanco para que ese asiento no se genere hasta configurarlo.</p>
        <div class="field-grid">
          <?php foreach ($tiposRegistro as $tipo => $label): ?>
            <div class="field">
              <label for="campo_cuenta_<?= esc($tipo, 'attr') ?>" title="<?= esc($label) ?>"><?= esc($label) ?></label>
              <?= cuenta_picker('cuenta_' . $tipo, $imputacionesPorLibro[$tipo] ?? null, $opcionesCuenta) ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar</button></div>
    </form>
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
