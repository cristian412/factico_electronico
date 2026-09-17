<?php

namespace App\Libraries\Contabilidad;

use App\Models\Asiento;
use App\Models\AsientoDetalle;
use App\Models\Comprobante;
use App\Models\ConfiguracionContable;
use App\Models\ImputacionContable;

/**
 * Arma el asiento de un comprobante y lo guarda, si la configuración
 * contable de la empresa alcanza para resolverlo. Si falta algo (una
 * cuenta sin configurar, ninguna imputación para la categoría), no
 * revienta: el comprobante se guarda igual, sin asiento, y el motivo
 * queda en la respuesta para mostrarlo en pantalla.
 *
 * Las cuentas de IVA paraguayas van POR DENTRO del monto "gravado"
 * (no se suman aparte): IVA 10% = gravado_10 / 11, IVA 5% =
 * gravado_5 / 21 — así lo reportan las facturas reales (ver
 * Fase 4, prompt de OpenAiExtractor). El neto imputado se calcula
 * como gravado - iva, nunca por separado, para que el asiento cierre
 * exacto pase lo que pase con el redondeo.
 */
class AsientoGenerador
{
    /** @return array{ok: bool, asiento_id: ?int, motivo: ?string} */
    public function generarDesdeComprobante(array $comprobante): array
    {
        $empresaId = (int) $comprobante['empresa_id'];
        $esVenta   = in_array($comprobante['tipo_registro'], ['ventas', 'ingresos'], true);
        $esCredito = $comprobante['condicion_venta'] === 'credito';

        $config = model(ConfiguracionContable::class)->paraEmpresa($empresaId);

        $campoContrapartida = $esVenta
            ? ($esCredito ? 'cuenta_clientes_id' : 'cuenta_caja_id')
            : ($esCredito ? 'cuenta_proveedores_id' : 'cuenta_caja_id');

        $cuentaContrapartida = $config[$campoContrapartida] ?? null;

        if (! $cuentaContrapartida) {
            return $this->falla('Falta configurar la cuenta de ' . $this->nombreCuenta($campoContrapartida) . ' para esta empresa.');
        }

        // Cuenta por defecto del libro — el fallback de siempre. Desde
        // que el form de carga deja elegir una cuenta puntual por balde
        // (cuenta_grav_10_id/cuenta_grav_5_id/cuenta_exenta_id — "es una
        // mercadería o un bien de uso"), esa elección manual gana; si no
        // se eligió nada para un balde, cae acá. El neto ya NO es una
        // sola línea: hasta 3 (una por balde con monto > 0), cada una a
        // su propia cuenta — así una misma factura puede repartirse
        // entre Mercaderías y Bienes de Uso en un solo comprobante.
        $cuentaPorDefecto = model(ImputacionContable::class)->resolverCuenta($empresaId, $comprobante['tipo_registro']);

        $total = (int) $comprobante['total'];

        if ($total <= 0) {
            return $this->falla('El comprobante no tiene montos cargados.');
        }

        $gravado10 = (int) $comprobante['gravado_10'];
        $gravado5  = (int) $comprobante['gravado_5'];
        $exento    = (int) $comprobante['exento'];

        // el redondeo se hace acá una sola vez; el neto se deriva de esto
        // (nunca se recalcula aparte) para que el asiento cierre exacto.
        $iva10 = $gravado10 > 0 ? (int) round($gravado10 / 11) : 0;
        $iva5  = $gravado5 > 0 ? (int) round($gravado5 / 21) : 0;

        $baldes = [
            ['monto' => $gravado10 - $iva10, 'cuenta' => $comprobante['cuenta_grav_10_id'] ?? $cuentaPorDefecto],
            ['monto' => $gravado5 - $iva5, 'cuenta' => $comprobante['cuenta_grav_5_id'] ?? $cuentaPorDefecto],
            ['monto' => $exento, 'cuenta' => $comprobante['cuenta_exenta_id'] ?? $cuentaPorDefecto],
        ];

        // "[F8] Gast/Inv" de Starsoft — partir la compra entre gasto e
        // inversión (bien de uso) dentro de un mismo comprobante, elegido
        // a mano por importe + cuenta (no hay una única "cuenta de
        // inversión" por empresa: Rodados, Muebles y Útiles, Equipos...
        // son cuentas distintas según qué se compró). Se descuenta de
        // los baldes existentes en orden (10% primero, después 5%,
        // después exento) y se suma como un balde más — así el resto de
        // la lógica de abajo (líneas, IVA, retenciones) no se entera de
        // que existe, solo ve un balde extra.
        $montoInversion  = (int) ($comprobante['monto_inversion'] ?? 0);
        $cuentaInversion = $comprobante['cuenta_inversion_id'] ?? null;

        if ($montoInversion > 0) {
            if ($esVenta) {
                return $this->falla('El monto de inversión (activo fijo) no aplica a ventas/ingresos.');
            }
            if (! $cuentaInversion) {
                return $this->falla('Elegí una cuenta para el monto de inversión (activo fijo).');
            }

            $restante = $montoInversion;
            foreach ($baldes as &$balde) {
                if ($restante <= 0) {
                    break;
                }
                $descuento        = min($balde['monto'], $restante);
                $balde['monto']  -= $descuento;
                $restante        -= $descuento;
            }
            unset($balde);

            if ($restante > 0) {
                return $this->falla('El monto de inversión supera el neto imputable del comprobante.');
            }

            $baldes[] = ['monto' => $montoInversion, 'cuenta' => $cuentaInversion];
        }

        foreach ($baldes as $balde) {
            if ($balde['monto'] > 0 && ! $balde['cuenta']) {
                return $this->falla('No hay una cuenta de imputación configurada para "' . $comprobante['tipo_registro'] . '" en esta empresa (ni elegida a mano, ni por defecto del libro).');
            }
        }

        $campoIva10 = $esVenta ? 'cuenta_iva_debito_10_id' : 'cuenta_iva_credito_10_id';
        $campoIva5  = $esVenta ? 'cuenta_iva_debito_5_id' : 'cuenta_iva_credito_5_id';
        $cuentaIva10 = $config[$campoIva10] ?? null;
        $cuentaIva5  = $config[$campoIva5] ?? null;

        if (($iva10 > 0 && ! $cuentaIva10) || ($iva5 > 0 && ! $cuentaIva5)) {
            return $this->falla('Falta configurar una cuenta de IVA para esta empresa.');
        }

        // Retención de IVA/Renta: de carga manual (lo que diga el
        // comprobante de retención real, no se calcula solo). Quien la
        // sufre la anota a su favor (venta, activo); quien retiene la
        // anota a pagar (compra, pasivo) — por eso hay una cuenta
        // distinta según la dirección, igual que con IVA débito/crédito.
        $retIva   = (int) ($comprobante['retencion_iva'] ?? 0);
        $retRenta = (int) ($comprobante['retencion_renta'] ?? 0);

        if ($retIva + $retRenta > $total) {
            return $this->falla('Las retenciones no pueden superar el total del comprobante.');
        }

        $campoRetIva   = $esVenta ? 'cuenta_retencion_iva_ventas_id' : 'cuenta_retencion_iva_compras_id';
        $campoRetRenta = $esVenta ? 'cuenta_retencion_renta_ventas_id' : 'cuenta_retencion_renta_compras_id';

        $retenciones = [
            ['monto' => $retIva, 'cuenta' => $config[$campoRetIva] ?? null],
            ['monto' => $retRenta, 'cuenta' => $config[$campoRetRenta] ?? null],
        ];

        foreach ($retenciones as $retencion) {
            if ($retencion['monto'] > 0 && ! $retencion['cuenta']) {
                return $this->falla('Falta configurar una cuenta de retención para esta empresa (' . ($esVenta ? 'ventas' : 'compras') . ').');
            }
        }

        $lineas = $esVenta
            ? $this->lineasVenta($cuentaContrapartida, $baldes, $cuentaIva10, $iva10, $cuentaIva5, $iva5, $total, $retenciones)
            : $this->lineasCompra($cuentaContrapartida, $baldes, $cuentaIva10, $iva10, $cuentaIva5, $iva5, $total, $retenciones);

        if (array_sum(array_column($lineas, 'debe')) !== array_sum(array_column($lineas, 'haber'))) {
            return $this->falla('El asiento no cerró (debe ≠ haber) — revisá los montos del comprobante.');
        }

        return $this->guardar($comprobante, $lineas);
    }

    /** @param list<array{monto: int, cuenta: ?int}> $baldes */
    private function lineasImputadas(array $baldes, string $ladoDebe): array
    {
        $lineas = [];

        foreach ($baldes as $balde) {
            if ($balde['monto'] <= 0) {
                continue;
            }

            $lineas[] = $ladoDebe === 'debe'
                ? ['cuenta_id' => $balde['cuenta'], 'debe' => $balde['monto'], 'haber' => 0]
                : ['cuenta_id' => $balde['cuenta'], 'debe' => 0, 'haber' => $balde['monto']];
        }

        return $lineas;
    }

    /** @param list<array{monto: int, cuenta: ?int}> $baldes @param list<array{monto: int, cuenta: ?int}> $retenciones */
    private function lineasCompra(int $cContrapartida, array $baldes, ?int $cIva10, int $iva10, ?int $cIva5, int $iva5, int $total, array $retenciones): array
    {
        $lineas = $this->lineasImputadas($baldes, 'debe');

        if ($iva10 > 0) {
            $lineas[] = ['cuenta_id' => $cIva10, 'debe' => $iva10, 'haber' => 0];
        }
        if ($iva5 > 0) {
            $lineas[] = ['cuenta_id' => $cIva5, 'debe' => $iva5, 'haber' => 0];
        }

        // el neto que realmente se paga es el total MENOS lo retenido —
        // lo retenido se lo queda el proveedor como crédito, la empresa
        // se lo queda como deuda a pagar a la SET (ver arriba).
        $totalRetenido = array_sum(array_column($retenciones, 'monto'));
        $lineas[]      = ['cuenta_id' => $cContrapartida, 'debe' => 0, 'haber' => $total - $totalRetenido];
        $lineas        = array_merge($lineas, $this->lineasImputadas($retenciones, 'haber'));

        return $lineas;
    }

    /** @param list<array{monto: int, cuenta: ?int}> $baldes @param list<array{monto: int, cuenta: ?int}> $retenciones */
    private function lineasVenta(int $cContrapartida, array $baldes, ?int $cIva10, int $iva10, ?int $cIva5, int $iva5, int $total, array $retenciones): array
    {
        // el neto que realmente se cobra es el total MENOS lo retenido —
        // lo retenido queda a favor de la empresa como crédito contra la SET.
        $totalRetenido = array_sum(array_column($retenciones, 'monto'));
        $lineas        = [['cuenta_id' => $cContrapartida, 'debe' => $total - $totalRetenido, 'haber' => 0]];
        $lineas        = array_merge($lineas, $this->lineasImputadas($retenciones, 'debe'));
        $lineas        = array_merge($lineas, $this->lineasImputadas($baldes, 'haber'));

        if ($iva10 > 0) {
            $lineas[] = ['cuenta_id' => $cIva10, 'debe' => 0, 'haber' => $iva10];
        }
        if ($iva5 > 0) {
            $lineas[] = ['cuenta_id' => $cIva5, 'debe' => 0, 'haber' => $iva5];
        }

        return $lineas;
    }

    private function guardar(array $comprobante, array $lineas): array
    {
        $db = db_connect();
        $db->transStart();

        $asientos  = model(Asiento::class);
        $asientoId = $asientos->insert([
            'empresa_id'  => $comprobante['empresa_id'],
            'numero'      => $asientos->siguienteNumero((int) $comprobante['empresa_id']),
            'fecha'       => $comprobante['fecha_emision'],
            'concepto'    => ! empty($comprobante['concepto'])
                ? $comprobante['concepto']
                : 'Comprobante ' . ($comprobante['numero_comprobante'] ?: ('#' . $comprobante['id'])) . ' — ' . $comprobante['razon_social'],
            'origen_tipo' => 'comprobante',
            'origen_id'   => $comprobante['id'],
        ], true);

        $detalles = model(AsientoDetalle::class);
        foreach ($lineas as $linea) {
            $detalles->insert($linea + ['asiento_id' => $asientoId]);
        }

        model(Comprobante::class)->skipValidation(true)->update($comprobante['id'], ['asiento_id' => $asientoId]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->falla('Error de base de datos al generar el asiento.');
        }

        return ['ok' => true, 'asiento_id' => $asientoId, 'motivo' => null];
    }

    private function nombreCuenta(string $campo): string
    {
        return [
            'cuenta_caja_id'        => 'caja',
            'cuenta_clientes_id'    => 'clientes',
            'cuenta_proveedores_id' => 'proveedores',
        ][$campo] ?? $campo;
    }

    private function falla(string $motivo): array
    {
        return ['ok' => false, 'asiento_id' => null, 'motivo' => $motivo];
    }
}
