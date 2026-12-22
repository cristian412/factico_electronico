<?php

namespace App\Libraries\Comprobantes;

use App\Models\Empresa;
use App\Models\RetencionRecibida;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;

/**
 * Importa el Excel "Documentos Virtuales" de Marangatú (Ver retenciones
 * recibidas): las retenciones de IVA que le hicieron a la empresa, que se
 * descuentan del IVA a pagar (casilla 52 del Formulario 120).
 *
 * Volver a subir el mismo archivo no duplica: actualiza lo que cambió y
 * borra las que Marangatú ya no da por aceptadas (anuladas).
 */
class ImportadorRetenciones
{
    private const COLUMNAS_ESPERADAS = [
        'Tipo', 'Estado', 'Fecha de Anulación', 'Comprobante', 'RUC Informante', 'Informante', 'RUC Informado',
        'Fecha Emisión', 'Total Renta', 'Comprobante Venta', 'Timbrado', 'Retenido IVA',
    ];

    /** ¿Es el listado de retenciones y no el de comprobantes registrados? */
    public static function reconoce(string $rutaArchivo): bool
    {
        $hoja = IOFactory::load($rutaArchivo)->getSheetByName('Datos');
        if (! $hoja) {
            return false;
        }

        $encabezados = array_map(static fn ($h) => trim((string) $h), $hoja->toArray(null, true, false, false)[0] ?? []);

        return in_array('Retenido IVA', $encabezados, true) && in_array('RUC Informado', $encabezados, true);
    }

    /** @return array{nuevas: int, ya_existian: int, anuladas: int, iva: int, con_error: list<array{fila: int, motivo: string}>} */
    public function importar(string $rutaArchivo, int $empresaId, string $periodo): array
    {
        $empresa = model(Empresa::class)->find($empresaId);
        if (! $empresa) {
            throw new \RuntimeException('Empresa no encontrada.');
        }

        $filas = IOFactory::load($rutaArchivo)->getSheetByName('Datos')->toArray(null, true, false, false);
        $col   = array_flip(array_map(static fn ($h) => trim((string) $h), array_shift($filas) ?? []));

        foreach (self::COLUMNAS_ESPERADAS as $esperada) {
            if (! isset($col[$esperada])) {
                throw new \RuntimeException('El listado de retenciones no tiene la columna esperada "' . $esperada . '" — el formato de Marangatú puede haber cambiado.');
            }
        }

        $filas = array_filter($filas, static fn ($f) => implode('', $f) !== '');

        // todo el archivo tiene que ser de esta empresa: si no, no se toca nada
        foreach ($filas as $fila) {
            $ruc = self::rucSinDv($fila[$col['RUC Informado']] ?? '');
            if ($ruc !== self::rucSinDv($empresa['ruc'])) {
                throw new \RuntimeException("Este archivo tiene retenciones hechas al RUC {$ruc}, pero la empresa activa es RUC {$empresa['ruc']}. No se importó nada.");
            }
        }

        $resumen = ['nuevas' => 0, 'ya_existian' => 0, 'anuladas' => 0, 'iva' => 0, 'con_error' => []];

        foreach ($filas as $i => $fila) {
            try {
                $this->importarFila($fila, $col, $empresaId, $periodo, $resumen);
            } catch (\Throwable $e) {
                $resumen['con_error'][] = ['fila' => $i + 2, 'motivo' => $e->getMessage()];
            }
        }

        return $resumen;
    }

    private function importarFila(array $fila, array $col, int $empresaId, string $periodo, array &$resumen): void
    {
        $valor = static fn (string $columna) => trim((string) ($fila[$col[$columna]] ?? ''));

        if (! str_starts_with(mb_strtoupper($valor('Tipo')), 'RETENCI')) {
            throw new \RuntimeException('No es una retención ("' . $valor('Tipo') . '") — no se importó.');
        }

        $fecha       = $this->fecha($fila[$col['Fecha Emisión']] ?? null);
        $periodoFila = substr($fecha, 0, 7);
        if ($periodoFila !== $periodo) {
            throw new \RuntimeException("La retención es del período {$periodoFila}, se esperaba {$periodo} — no se importó.");
        }

        $numero = $valor('Comprobante');
        if ($numero === '') {
            throw new \RuntimeException('La retención no tiene número de comprobante — no se importó.');
        }

        $clave = [
            'empresa_id' => $empresaId,
            'agente_ruc' => self::rucSinDv($valor('RUC Informante')),
            'timbrado'   => $valor('Timbrado'),
            'numero'     => $numero,
        ];

        $retenciones = model(RetencionRecibida::class);
        $existente   = $retenciones->where($clave)->first();

        if (mb_strtoupper($valor('Estado')) !== 'ACEPTADO' || $valor('Fecha de Anulación') !== '') {
            if ($existente) {
                $retenciones->delete($existente['id']);
            }
            $resumen['anuladas']++;

            return;
        }

        $datos = $clave + [
            'periodo'           => $periodoFila,
            'fecha_emision'     => $fecha,
            'agente_nombre'     => mb_substr($valor('Informante'), 0, 200) ?: null,
            'comprobante_venta' => $valor('Comprobante Venta') ?: null,
            'iva'               => $this->monto($fila[$col['Retenido IVA']] ?? null, 'Retenido IVA'),
            'renta'             => $this->monto($fila[$col['Total Renta']] ?? null, 'Total Renta'),
        ];

        if ($existente) {
            $retenciones->update($existente['id'], $datos);
            $resumen['ya_existian']++;
        } else {
            $retenciones->insert($datos);
            $resumen['nuevas']++;
        }
        $resumen['iva'] += $datos['iva'];
    }

    private static function rucSinDv($ruc): string
    {
        return explode('-', trim((string) $ruc))[0];
    }

    /** Marangatú manda la fecha como número de Excel; por las dudas se acepta también DD/MM/AAAA. */
    private function fecha($valor): string
    {
        if (is_numeric($valor)) {
            return FechaExcel::excelToDateTimeObject((float) $valor)->format('Y-m-d');
        }
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})#', trim((string) $valor), $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }

        throw new \RuntimeException('Fecha de emisión no reconocida: "' . $valor . '".');
    }

    /** Un monto que no se entiende es un error, nunca un 0 silencioso: termina en la declaración. */
    private function monto($valor, string $columna): int
    {
        if ($valor === null || trim((string) $valor) === '') {
            return 0;
        }
        if (! is_numeric($valor) || $valor < 0) {
            throw new \RuntimeException("Monto no reconocido en \"{$columna}\": \"{$valor}\".");
        }

        return (int) round((float) $valor);
    }
}
