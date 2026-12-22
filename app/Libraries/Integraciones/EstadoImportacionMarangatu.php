<?php

namespace App\Libraries\Integraciones;

use App\Models\Comprobante;
use App\Models\MarangatuConsulta;
use App\Models\RetencionRecibida;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Resultado de la última importación automática de comprobantes virtuales
 * de Marangatú (cron mensual o botón del período fiscal) para un período:
 * el último intento de cada paso (Excel e imputación, de Compras y Ventas)
 * según `marangatu_consultas`. Lo muestra el período fiscal al entrar
 * (pedido 2026-12-10: "que aparezca si hubo error o fue satisfactoria").
 */
class EstadoImportacionMarangatu
{
    private const PASOS = [
        // Mismo orden en que corre el bot: primero se imputa y después se
        // baja el Excel (que solo trae lo ya imputado).
        'imputacion_compras' => 'Compras · imputación en Marangatú',
        'excel_COMPRAS'      => 'Compras · descarga e importación',
        'imputacion_ventas'  => 'Ventas · imputación en Marangatú',
        'excel_VENTAS'       => 'Ventas · descarga e importación',
        'excel_RETENCIONES'  => 'Retenciones recibidas · descarga e importación',
    ];

    /**
     * @return array{ok: bool, fecha: string, pasos: list<array{etiqueta: string, ok: bool, detalle: string, fecha: string}>}|null
     *               null si nunca se intentó importar ese período
     */
    public function delPeriodo(int $empresaId, string $periodo): ?array
    {
        $filas = model(MarangatuConsulta::class)
            ->where('empresa_id', $empresaId)
            ->whereIn('tipo', ['excel_comprobantes_registrados', 'imputacion_compras', 'imputacion_ventas'])
            ->orderBy('id', 'DESC')
            ->findAll(300);

        $ultimas = [];
        foreach ($filas as $fila) {
            $parametros = json_decode((string) $fila['parametros'], true) ?: [];
            $clave      = $this->clavePaso($fila['tipo'], $parametros);

            if ($clave === null || isset($ultimas[$clave]) || $this->periodoDe($fila['tipo'], $parametros) !== $periodo) {
                continue;
            }
            $ultimas[$clave] = $fila;
        }

        if (! $ultimas) {
            return null;
        }

        $pasos = [];
        $fecha = '';
        foreach (self::PASOS as $clave => $etiqueta) {
            if (! isset($ultimas[$clave])) {
                continue;
            }
            $fila    = $ultimas[$clave];
            $pasos[] = [
                'etiqueta' => $etiqueta,
                'ok'       => (bool) $fila['exitoso'],
                'detalle'  => $this->detalle($clave, $fila, $empresaId, $periodo),
                'fecha'    => $this->fechaLocal((string) $fila['created_at']),
            ];
            $fecha = max($fecha, (string) $fila['created_at']);
        }

        return [
            'ok'    => ! in_array(false, array_column($pasos, 'ok'), true),
            'fecha' => $this->fechaLocal($fecha),
            'pasos' => $pasos,
        ];
    }

    private function clavePaso(string $tipo, array $parametros): ?string
    {
        if ($tipo === 'excel_comprobantes_registrados') {
            $tipoRegistro = strtoupper((string) ($parametros['tipo_registro'] ?? ''));

            return in_array($tipoRegistro, ['COMPRAS', 'VENTAS', 'RETENCIONES'], true) ? 'excel_' . $tipoRegistro : null;
        }

        return $tipo;
    }

    /** AAAA-MM del paso: el Excel guarda fecha_desde (dd/mm/aaaa), la imputación anio/mes. */
    private function periodoDe(string $tipo, array $parametros): ?string
    {
        if ($tipo === 'excel_comprobantes_registrados') {
            return preg_match('#^\d{2}/(\d{2})/(\d{4})$#', (string) ($parametros['fecha_desde'] ?? ''), $m) ? "{$m[2]}-{$m[1]}" : null;
        }

        if (empty($parametros['anio']) || empty($parametros['mes'])) {
            return null;
        }

        return sprintf('%04d-%02d', (int) $parametros['anio'], (int) $parametros['mes']);
    }

    private function detalle(string $clave, array $fila, int $empresaId, string $periodo): string
    {
        $respuesta = (string) $fila['respuesta'];

        if (str_starts_with($clave, 'excel_')) {
            if (! $fila['exitoso']) {
                return $this->recortar($respuesta);
            }
            if ($clave === 'excel_RETENCIONES') {
                $retenciones = model(RetencionRecibida::class)->totalesDelPeriodo($empresaId, $periodo);

                return $retenciones['cantidad']
                    ? "{$retenciones['cantidad']} retención(es) en FACTICO, IVA Gs. " . number_format($retenciones['iva'], 0, ',', '.') . '.'
                    : 'No hay retenciones recibidas en el período.';
            }
            if (str_contains($respuesta, 'sin comprobantes')) {
                return 'Marangatú no tiene comprobantes registrados en el período.';
            }
            $cantidad = model(Comprobante::class)
                ->where('empresa_id', $empresaId)
                ->where('periodo', $periodo)
                ->where('tipo_registro', $clave === 'excel_COMPRAS' ? 'compras' : 'ventas')
                ->where('origen', 'marangatu')
                ->countAllResults();

            return "Excel descargado e importado: {$cantidad} comprobante(s) de Marangatú en FACTICO.";
        }

        $datos = json_decode($respuesta, true);
        if (! $fila['exitoso']) {
            return $this->recortar(is_string($datos) ? $datos : $respuesta);
        }
        if (! empty($datos['sin_obligacion_detectada'])) {
            return 'No se detectó ninguna obligación activa (IVA General/IRP-RSP/IRE): no se imputó nada.';
        }
        if (! empty($datos['sin_pendientes'])) {
            return 'Nada pendiente de imputar.';
        }

        $obligaciones = implode(', ', (array) ($datos['obligaciones_usadas'] ?? []));

        return 'Imputados ' . (int) ($datos['cantidad_comprobantes'] ?? 0) . ' comprobante(s)' . ($obligaciones !== '' ? " hacia {$obligaciones}" : '') . '.';
    }

    private function recortar(string $texto): string
    {
        $texto = trim($texto);

        return mb_strlen($texto) > 220 ? mb_substr($texto, 0, 220) . '…' : $texto;
    }

    /** created_at se guarda en UTC; se muestra en hora de Paraguay. */
    private function fechaLocal(string $utc): string
    {
        if ($utc === '') {
            return '';
        }

        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('America/Asuncion'))
            ->format('d/m/Y H:i');
    }
}
