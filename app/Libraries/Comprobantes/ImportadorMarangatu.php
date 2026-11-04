<?php

namespace App\Libraries\Comprobantes;

use App\Libraries\Contabilidad\AsientoGenerador;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\TipoComprobante;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Importa la planilla "Detalle de Comprobantes Registrados" que se
 * descarga de Marangatú (hoja `Datos`, encabezados en español) —
 * formato real confirmado con un archivo de ejemplo real. Cada fila
 * es una factura electrónica ya oficial de la SET (sin OCR de por
 * medio), así que entra directamente `aprobado` — ver la nota de
 * `estado_verificacion` en la migración AddVerificacionAComprobantes.
 *
 * "Integración con lo físico" (punto 6 del pedido): si ya existe un
 * comprobante con el mismo timbrado + número (cargado a mano o por el
 * lote de PDF), no se duplica — se completa su `cdc` si le faltaba y
 * se cuenta como "ya existía".
 */
class ImportadorMarangatu
{
    private const COLUMNAS_ESPERADAS = [
        'RUC del Informante', 'RUC / Nº de Identificacion del Informado', 'Tipo de Identificación del Informado',
        'Nombre o Razón Social del Informado', 'Tipo de Registro', 'Tipo de Comprobante', 'Fecha de Emisión',
        'Periodo de Emisión', 'Condicion de la Operacion', 'Operación en Moneda Extranjera',
        'Timbrado del Comprobante', 'Numero de Comprobante', 'CDC', 'Monto Gravado 10%', 'Monto Gravado 5%',
        'Monto No Gravado / Exento', 'Imputa IVA', 'Imputa IRE', 'Imputa IRP', 'No Imputar', 'Origen de la Información',
    ];

    /**
     * El export de Ventas de Marangatú nombra estas dos columnas distinto
     * al de Compras (mismo dato, mismo lugar en la planilla) — bug real
     * reportado: "Importar Marangatú" andaba perfecto con Compras pero
     * reventaba con "no tiene la columna Fecha de Emisión" apenas se
     * probaba con Ventas. Se normaliza el encabezado ANTES de validar
     * COLUMNAS_ESPERADAS, así el resto del importador (que sigue
     * buscando por el nombre de Compras) no se entera de la diferencia.
     */
    private const ALIAS_ENCABEZADOS = [
        'Fecha de Emision' => 'Fecha de Emisión', // Ventas: sin tilde
        'Periodo'          => 'Periodo de Emisión', // Ventas: nombre corto
    ];

    private const IDENTIFICADOR_TIPO = ['RUC' => 'ruc', 'CÉDULA' => 'cedula', 'CEDULA' => 'cedula', 'CI' => 'cedula'];
    private const TIPO_REGISTRO      = ['COMPRAS' => 'compras', 'VENTAS' => 'ventas'];
    private const CONDICION_VENTA    = ['CONTADO' => 'contado', 'CRÉDITO' => 'credito', 'CREDITO' => 'credito'];

    /** @return array{nuevos: int, ya_existian: int, con_error: list<array{fila: int, motivo: string}>} */
    public function importar(string $rutaArchivo, int $empresaId, string $periodo): array
    {
        $empresa = model(Empresa::class)->find($empresaId);

        if (! $empresa) {
            throw new \RuntimeException('Empresa no encontrada.');
        }

        $hoja = IOFactory::load($rutaArchivo)->getSheetByName('Datos');

        if (! $hoja) {
            throw new \RuntimeException('El archivo no tiene una hoja "Datos" — ¿es el export correcto de Marangatú?');
        }

        $filas       = $hoja->toArray(null, true, false, false);
        $encabezados = array_map(
            static fn (string $h) => self::ALIAS_ENCABEZADOS[$h] ?? $h,
            array_map('trim', array_shift($filas) ?? [])
        );
        $col = array_flip($encabezados);

        foreach (self::COLUMNAS_ESPERADAS as $esperada) {
            if (! isset($col[$esperada])) {
                throw new \RuntimeException('El archivo no tiene la columna esperada "' . $esperada . '" — el formato de Marangatú puede haber cambiado.');
            }
        }

        $rucInformante = trim((string) ($filas[0][$col['RUC del Informante']] ?? ''));

        if ($rucInformante !== '' && $rucInformante !== $empresa['ruc']) {
            throw new \RuntimeException("Este archivo es del RUC {$rucInformante}, pero la empresa activa es RUC {$empresa['ruc']}. No se importó nada.");
        }

        $resumen = ['nuevos' => 0, 'ya_existian' => 0, 'con_error' => []];

        foreach ($filas as $i => $fila) {
            $numeroFila = $i + 2; // +1 por el header, +1 porque las filas de Excel arrancan en 1

            if (implode('', $fila) === '') {
                continue;
            }

            try {
                $this->importarFila($fila, $col, $empresaId, $periodo, $resumen);
            } catch (\Throwable $e) {
                $resumen['con_error'][] = ['fila' => $numeroFila, 'motivo' => $e->getMessage()];
            }
        }

        return $resumen;
    }

    private function importarFila(array $fila, array $col, int $empresaId, string $periodoEsperado, array &$resumen): void
    {
        $valor = static fn (string $columna) => trim((string) ($fila[$col[$columna]] ?? ''));

        $periodoFila = $this->periodoAAaaaMm($valor('Periodo de Emisión'));

        if ($periodoFila !== $periodoEsperado) {
            throw new \RuntimeException("La fila es del período {$periodoFila}, se esperaba {$periodoEsperado} — no se importó.");
        }

        $identificadorTipo = self::IDENTIFICADOR_TIPO[strtoupper($valor('Tipo de Identificación del Informado'))] ?? null;
        if (! $identificadorTipo) {
            throw new \RuntimeException('Tipo de identificación no reconocido: "' . $valor('Tipo de Identificación del Informado') . '".');
        }

        $tipoRegistro = self::TIPO_REGISTRO[strtoupper($valor('Tipo de Registro'))] ?? null;
        if (! $tipoRegistro) {
            throw new \RuntimeException('Tipo de registro no reconocido: "' . $valor('Tipo de Registro') . '".');
        }

        $nombreTipoComprobante = $valor('Tipo de Comprobante');
        $tipoComprobante       = model(TipoComprobante::class)->where('nombre', $nombreTipoComprobante)->first();
        if (! $tipoComprobante) {
            throw new \RuntimeException('Tipo de comprobante no encontrado en el catálogo: "' . $nombreTipoComprobante . '".');
        }

        $timbrado          = $valor('Timbrado del Comprobante');
        $numeroComprobante = $valor('Numero de Comprobante');
        $cdc               = $valor('CDC') ?: null;

        $comprobanteModel = model(Comprobante::class);
        $existente        = $comprobanteModel
            ->where('empresa_id', $empresaId)
            ->where('timbrado', $timbrado)
            ->where('numero_comprobante', $numeroComprobante)
            ->first();

        if ($existente) {
            if (empty($existente['cdc']) && $cdc) {
                $comprobanteModel->skipValidation(true)->update($existente['id'], ['cdc' => $cdc]);
            }
            $resumen['ya_existian']++;

            return;
        }

        $comprobanteId = $comprobanteModel->insert([
            'empresa_id'          => $empresaId,
            'tipo_comprobante_id' => (int) $tipoComprobante['id'],
            'tipo_registro'       => $tipoRegistro,
            'origen'              => 'marangatu',
            'estado_verificacion' => 'aprobado',
            'lote_id'             => null,
            'cdc'                 => $cdc,
            'identificador_tipo'  => $identificadorTipo,
            'identificador'       => $valor('RUC / Nº de Identificacion del Informado'),
            'razon_social'        => $valor('Nombre o Razón Social del Informado'),
            'fecha_emision'       => $this->fechaAYyyyMmDd($valor('Fecha de Emisión')),
            'periodo'             => $periodoFila,
            'timbrado'            => $timbrado ?: null,
            'numero_comprobante'  => $numeroComprobante ?: null,
            'condicion_venta'     => self::CONDICION_VENTA[strtoupper($valor('Condicion de la Operacion'))] ?? 'contado',
            'medio_generacion'    => 'electronico',
            'moneda_extranjera'   => $this->esSi($valor('Operación en Moneda Extranjera')),
            'gravado_10'          => (int) round((float) $valor('Monto Gravado 10%')),
            'gravado_5'           => (int) round((float) $valor('Monto Gravado 5%')),
            'exento'              => (int) round((float) $valor('Monto No Gravado / Exento')),
            'afecta_iva'          => $this->esSi($valor('Imputa IVA')),
            'afecta_ire'          => $this->esSi($valor('Imputa IRE')),
            'afecta_irp'          => $this->esSi($valor('Imputa IRP')),
            'no_imputa'           => $this->esSi($valor('No Imputar')),
        ], true);

        $comprobante = $comprobanteModel->find($comprobanteId);
        (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $resumen['nuevos']++;
    }

    /** Las columnas SI/NO de Comprobante son TINYINT — mismo criterio que ManejaCamposTrait para checkboxes. */
    private function esSi(string $valor): int
    {
        return strtoupper(trim($valor)) === 'SI' ? 1 : 0;
    }

    /** DD/MM/YYYY -> YYYY-MM-DD */
    private function fechaAYyyyMmDd(string $ddmmyyyy): string
    {
        $partes = explode('/', $ddmmyyyy);

        if (count($partes) !== 3) {
            return date('Y-m-d');
        }

        return sprintf('%04d-%02d-%02d', (int) $partes[2], (int) $partes[1], (int) $partes[0]);
    }

    /** MM/YYYY (formato de Marangatú) -> YYYY-MM (formato interno) — ¡orden invertido! */
    private function periodoAAaaaMm(string $mmYyyy): string
    {
        $partes = explode('/', $mmYyyy);

        if (count($partes) !== 2) {
            return $mmYyyy;
        }

        return sprintf('%04d-%02d', (int) $partes[1], (int) $partes[0]);
    }
}
