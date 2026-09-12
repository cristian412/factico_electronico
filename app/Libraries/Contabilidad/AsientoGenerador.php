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

        $cuentaImputada = model(ImputacionContable::class)->resolverCuenta($empresaId, $comprobante['tipo_registro'], $comprobante['categoria_id'] ?? null);

        if (! $cuentaImputada) {
            return $this->falla('No hay una cuenta de imputación configurada para "' . $comprobante['tipo_registro'] . '" en esta empresa.');
        }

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
        $neto  = ($gravado10 - $iva10) + ($gravado5 - $iva5) + $exento;

        $campoIva10 = $esVenta ? 'cuenta_iva_debito_10_id' : 'cuenta_iva_credito_10_id';
        $campoIva5  = $esVenta ? 'cuenta_iva_debito_5_id' : 'cuenta_iva_credito_5_id';
        $cuentaIva10 = $config[$campoIva10] ?? null;
        $cuentaIva5  = $config[$campoIva5] ?? null;

        if (($iva10 > 0 && ! $cuentaIva10) || ($iva5 > 0 && ! $cuentaIva5)) {
            return $this->falla('Falta configurar una cuenta de IVA para esta empresa.');
        }

        $lineas = $esVenta
            ? $this->lineasVenta($cuentaContrapartida, $cuentaImputada, $cuentaIva10, $iva10, $cuentaIva5, $iva5, $neto, $total)
            : $this->lineasCompra($cuentaContrapartida, $cuentaImputada, $cuentaIva10, $iva10, $cuentaIva5, $iva5, $neto, $total);

        if (array_sum(array_column($lineas, 'debe')) !== array_sum(array_column($lineas, 'haber'))) {
            return $this->falla('El asiento no cerró (debe ≠ haber) — revisá los montos del comprobante.');
        }

        return $this->guardar($comprobante, $lineas);
    }

    private function lineasCompra(int $cContrapartida, int $cImputada, ?int $cIva10, int $iva10, ?int $cIva5, int $iva5, int $neto, int $total): array
    {
        $lineas = [['cuenta_id' => $cImputada, 'debe' => $neto, 'haber' => 0]];

        if ($iva10 > 0) {
            $lineas[] = ['cuenta_id' => $cIva10, 'debe' => $iva10, 'haber' => 0];
        }
        if ($iva5 > 0) {
            $lineas[] = ['cuenta_id' => $cIva5, 'debe' => $iva5, 'haber' => 0];
        }

        $lineas[] = ['cuenta_id' => $cContrapartida, 'debe' => 0, 'haber' => $total];

        return $lineas;
    }

    private function lineasVenta(int $cContrapartida, int $cImputada, ?int $cIva10, int $iva10, ?int $cIva5, int $iva5, int $neto, int $total): array
    {
        $lineas = [['cuenta_id' => $cContrapartida, 'debe' => $total, 'haber' => 0]];
        $lineas[] = ['cuenta_id' => $cImputada, 'debe' => 0, 'haber' => $neto];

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
            'concepto'    => 'Comprobante ' . ($comprobante['numero_comprobante'] ?: ('#' . $comprobante['id'])) . ' — ' . $comprobante['razon_social'],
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
