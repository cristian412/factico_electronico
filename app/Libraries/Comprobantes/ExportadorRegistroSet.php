<?php

namespace App\Libraries\Comprobantes;

use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\TipoComprobante;

/**
 * Genera el "Registro" que Marangatú espera para declarar a mano los
 * comprobantes que el SET no tiene ya por su cuenta — papel físico
 * (autoimpresor/preimpreso). Los `electronico` (vienen de la propia
 * Marangatú, ver ImportadorMarangatu) y los `virtual` (KUDE) el SET ya
 * los tiene: volver a declararlos duplicaría el registro, así que
 * quedan afuera del archivo (confirmado con Cristian, 2026-09-18).
 *
 * Formato de las 18 columnas por línea (tab-separado) confirmado contra
 * factico legacy — ci3-app/views/clientes/procesar.php y los catálogos
 * cod_ / com_ de legacy/esquema.sql: los 4 primeros códigos van como
 * el ID numérico de esas tablas, los últimos 5 flags van como 'S'/'N'
 * literal (así es como legacy arma la fila, no es un capricho).
 */
class ExportadorRegistroSet
{
    private const TIPO_REGISTRO      = ['ventas' => 1, 'compras' => 2, 'ingresos' => 3, 'egresos' => 4];
    private const IDENTIFICADOR_TIPO = ['ruc' => 11, 'cedula' => 12];
    private const CONDICION_VENTA    = ['contado' => 1, 'credito' => 2];

    /** Medios de generación que el SET ya tiene por su cuenta — no van en el Registro. */
    private const MEDIO_GENERACION_EXCLUIDO = ['virtual', 'electronico'];

    /** Catálogo oficial SET de tipo de comprobante — mismos códigos que factico legacy (cod_tipo_comprobante). */
    private const TIPO_COMPROBANTE = [
        'AUTOFACTURA'                                                                 => 101,
        'BOLETA DE TRANSPORTE PÚBLICO DE PASAJEROS'                                   => 102,
        'BOLETA DE VENTA'                                                             => 103,
        'BOLETA RESIMPLE'                                                             => 104,
        'BOLETOS DE LOTERÍAS, JUEGOS DE AZAR'                                         => 105,
        'BOLETO O TICKET DE TRANSPORTE AÉREO'                                         => 106,
        'DESPACHO DE IMPORTACIÓN'                                                     => 107,
        'ENTRADA A ESPECTÁCULOS PÚBLICOS'                                             => 108,
        'FACTURA'                                                                     => 109,
        'NOTA DE CRÉDITO'                                                             => 110,
        'NOTA DE DÉBITO'                                                              => 111,
        'TICKET MÁQUINA REGISTRADORA'                                                 => 112,
        'COMPROBANTE DE EGRESOS POR COMPRAS A CRÉDITO'                                => 201,
        'COMPROBANTE DEL EXTERIOR LEGALIZADO'                                         => 202,
        'COMPROBANTE DE INGRESO POR VENTAS A CRÉDITO'                                 => 203,
        'COMPROBANTE DE INGRESOS ENTIDADES PÚBLICAS, RELIGIOSAS O DE BENEFICIO PÚBLICO' => 204,
        'EXTRACTO DE CUENTA – BILLETAJE ELECTRÓNICO'                                  => 205,
        'EXTRACTO DE CUENTA DE IPS'                                                   => 206,
        'EXTRACTO DE CUENTA TC/TD'                                                    => 207,
        'LIQUIDACIÓN DE SALARIO'                                                      => 208,
        'OTROS COMPROBANTES DE EGRESOS'                                               => 209,
        'OTROS COMPROBANTES DE INGRESOS'                                              => 210,
        'TRANSFERENCIAS O GIROS BANCARIOS/ BOLETA DE DEPÓSITO'                        => 211,
    ];

    /** Condición para habilitar el botón de descarga: no debe quedar ningún comprobante pendiente de verificación en el período. */
    public function listoParaDescargar(int $empresaId, string $periodo): bool
    {
        return model(Comprobante::class)
            ->where('empresa_id', $empresaId)
            ->where('periodo', $periodo)
            ->where('estado_verificacion', 'pendiente')
            ->countAllResults() === 0;
    }

    /**
     * Arma el .zip en un archivo temporal y devuelve su ruta — el
     * caller (PeriodoFiscalController) lo manda al navegador y lo borra.
     */
    public function generarZip(int $empresaId, string $periodo): string
    {
        $empresa = model(Empresa::class)->find($empresaId);

        if (! $empresa) {
            throw new \RuntimeException('Empresa no encontrada.');
        }

        $nombreBase = $this->nombreBase($empresa, $periodo);
        $txt        = $this->generarTxt($empresaId, $periodo);

        $carpeta = WRITEPATH . 'uploads/registro-set';
        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }
        $rutaZip = $carpeta . '/' . $nombreBase . '-' . bin2hex(random_bytes(4)) . '.zip';

        $zip = new \ZipArchive();
        if ($zip->open($rutaZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('No se pudo crear el archivo .zip.');
        }
        $zip->addFromString($nombreBase . '.txt', $txt);
        $zip->close();

        return $rutaZip;
    }

    public function nombreArchivo(array $empresa, string $periodo): string
    {
        return $this->nombreBase($empresa, $periodo) . '.zip';
    }

    /**
     * RUC (sin dígito verificador) + período MM+AAAA (orden invertido,
     * mismo criterio que legacy) + versión fija — no incrementamos la
     * versión si se vuelve a descargar después de cargar más
     * comprobantes (pedido explícito: no complicar esa parte por ahora).
     */
    private function nombreBase(array $empresa, string $periodo): string
    {
        $mesAnio = substr($periodo, 5, 2) . substr($periodo, 0, 4);

        return $empresa['ruc'] . '_REG_' . $mesAnio . '_V0001';
    }

    private function generarTxt(int $empresaId, string $periodo): string
    {
        $comprobantes = model(Comprobante::class)
            ->where('empresa_id', $empresaId)
            ->where('periodo', $periodo)
            ->where('estado_verificacion', 'aprobado')
            ->whereNotIn('medio_generacion', self::MEDIO_GENERACION_EXCLUIDO)
            ->orderBy('fecha_emision')
            ->findAll();

        // Marangatú rechaza el archivo entero si la fecha de emisión de
        // CUALQUIER línea no cae dentro del mes del período informado
        // ("La fecha de emisión del comprobante no corresponde al
        // periodo informado") — bug real reportado, causa: un comprobante
        // con `periodo` y `fecha_emision` inconsistentes entre sí (ej.
        // cargado en el lote de agosto pero con fecha real de
        // septiembre). Mejor frenar ACÁ, antes de generar un archivo que
        // la SET va a rechazar igual, y decir exactamente cuál corregir.
        $inconsistentes = [];
        foreach ($comprobantes as $c) {
            if (substr((string) $c['fecha_emision'], 0, 7) !== $periodo) {
                $inconsistentes[] = "{$c['razon_social']} (comprobante {$c['numero_comprobante']}, fecha {$c['fecha_emision']})";
            }
        }

        if ($inconsistentes) {
            throw new \RuntimeException(
                'Estos comprobantes tienen la fecha de emisión fuera del mes del período — corregilos antes de descargar el Registro SET (Marangatú rechaza el archivo entero si alguno no coincide): '
                . implode('; ', $inconsistentes)
            );
        }

        $nombresTipoComprobante = model(TipoComprobante::class)->paraSelect();

        $lineas = [];
        foreach ($comprobantes as $c) {
            $lineas[] = $this->linea($c, $nombresTipoComprobante);
        }

        return implode('', $lineas);
    }

    private function linea(array $c, array $nombresTipoComprobante): string
    {
        $nombreTipoComprobante = strtoupper((string) ($nombresTipoComprobante[$c['tipo_comprobante_id']] ?? ''));

        // Marangatú espera el RUC pelado, sin el "-DV" (que sí usa el
        // resto del sistema, ver ConsultaContraparte) — con el guión
        // adentro, su importador tira "For input string" al tratar de
        // parsearlo como número. explode()[0] también es inofensivo
        // para una Cédula sin guión: devuelve el string entero tal cual.
        $rucSinDv = explode('-', (string) $c['identificador'], 2)[0];

        $campos = [
            self::TIPO_REGISTRO[$c['tipo_registro']] ?? '',
            self::IDENTIFICADOR_TIPO[$c['identificador_tipo']] ?? '',
            $rucSinDv,
            $c['razon_social'],
            self::TIPO_COMPROBANTE[$nombreTipoComprobante] ?? '',
            date('d/m/Y', strtotime((string) $c['fecha_emision'])),
            $c['timbrado'],
            $c['numero_comprobante'],
            $c['gravado_10'],
            $c['gravado_5'],
            $c['exento'],
            $c['total'],
            self::CONDICION_VENTA[$c['condicion_venta']] ?? '',
            $c['moneda_extranjera'] ? 'S' : 'N',
            $c['afecta_iva'] ? 'S' : 'N',
            $c['afecta_ire'] ? 'S' : 'N',
            $c['afecta_irp'] ? 'S' : 'N',
            $c['no_imputa'] ? 'S' : 'N',
        ];

        return implode("\t", $campos) . "\n";
    }
}
