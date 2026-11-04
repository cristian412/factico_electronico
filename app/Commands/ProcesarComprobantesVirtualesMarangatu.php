<?php

namespace App\Commands;

use App\Libraries\Comprobantes\ImportadorMarangatu;
use App\Libraries\Integraciones\MarangatuClient;
use App\Libraries\TenantContext;
use App\Models\Empresa;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * Bot mensual de "comprobantes virtuales": para cada empresa con
 * `marangatu_imputacion_automatica` activo Y una `marangatu_obligacion_imputacion`
 * elegida, procesa Compras y Ventas del PERÍODO ANTERIOR al mes en que corre
 * (pensado para cron el día 5 — ver abajo) en dos pasos independientes:
 *
 *   1. Descarga el Excel real "Detalle de Comprobantes Registrados"
 *      (MarangatuClient::descargarExcelComprobantesRegistrados) y lo importa
 *      con el mismo ImportadorMarangatu que ya usa la pantalla manual
 *      "Importar Marangatú" — así los comprobantes (con Gravado 10%/5%, CDC,
 *      etc.) y sus asientos quedan en FACTICO sin que nadie tenga que bajar
 *      el archivo a mano.
 *   2. Imputa (modo "Imputar todo") esos comprobantes ante el SET hacia la
 *      obligación configurada (MarangatuClient::imputarComprobantes) — esto
 *      es una acción de cumplimiento tributario real, independiente del
 *      paso 1 (uno puede fallar sin afectar al otro).
 *
 * Un paso fallido para una empresa no aborta el resto — se loguea y sigue
 * con la siguiente combinación empresa/tipo. Todo intento (éxito o error)
 * queda en `marangatu_consultas` vía los propios métodos de MarangatuClient.
 *
 * Pensado para cron, UNA vez por mes, día 5 (margen para que los emisores
 * terminen de reportar el período recién cerrado antes de procesarlo):
 *
 *   0 7 5 * * php /ruta/a/factico_app/spark marangatu:procesar-comprobantes-virtuales >> writable/logs/marangatu-comprobantes-virtuales.log 2>&1
 *
 * ADVERTENCIA (ver docblock de imputar_comprobantes_virtuales() en el
 * microservicio): el paso de imputación automática está escrito contra el
 * flujo real de Marangatú pero sin un segundo recorrido en vivo completo —
 * antes de depender de este cron sin supervisión, correrlo una vez a mano
 * (`php spark marangatu:procesar-comprobantes-virtuales`) contra una
 * empresa real con comprobantes pendientes y revisar el log y
 * `marangatu_consultas`.
 */
class ProcesarComprobantesVirtualesMarangatu extends BaseCommand
{
    protected $group       = 'Factico';
    protected $name        = 'marangatu:procesar-comprobantes-virtuales';
    protected $description = 'Bot mensual: descarga e importa comprobantes virtuales de Marangatú y los imputa, para las empresas con imputación automática activada. Pensado para cron (1 vez por mes, día 5).';

    private const TIPOS_REGISTRO = ['COMPRAS', 'VENTAS'];

    public function run(array $params)
    {
        // Sin TenantContext todavía: necesitamos ver TODAS las empresas de
        // TODOS los contadores — se setea por empresa más abajo, mismo
        // patrón que ActualizarTimbradosMarangatu.
        $empresas = model(Empresa::class)
            ->where('marangatu_imputacion_automatica', 1)
            ->findAll();

        if (! $empresas) {
            CLI::write('Ninguna empresa tiene activada la imputación automática de Marangatú.', 'yellow');

            return;
        }

        [$periodo, $fechaDesde, $fechaHasta, $anio, $mes] = $this->periodoAnterior();
        CLI::write("Procesando período {$periodo} ({$fechaDesde} a {$fechaHasta}) para " . count($empresas) . ' empresa(s)...');

        $cliente           = new MarangatuClient();
        $importador        = new ImportadorMarangatu();
        $procesadas        = 0;
        $errores           = 0;

        foreach ($empresas as $empresa) {
            if (empty($empresa['marangatu_pass'])) {
                CLI::write("{$empresa['razon_social']}: sin clave de Marangatú cargada, se omite.", 'yellow');

                continue;
            }

            if (empty($empresa['marangatu_obligacion_imputacion']) || $empresa['marangatu_obligacion_imputacion'] === 'no_imputar') {
                CLI::write("{$empresa['razon_social']}: sin obligación de imputación configurada (o 'No Imputar'), se omite la imputación — igual se intenta traer el Excel.", 'yellow');
            }

            TenantContext::set((int) $empresa['contador_id']);

            try {
                foreach (self::TIPOS_REGISTRO as $tipoRegistro) {
                    $this->procesarTipoRegistro($empresa, $tipoRegistro, $periodo, $fechaDesde, $fechaHasta, $anio, $mes, $cliente, $importador);
                }
                $procesadas++;
            } catch (Throwable $e) {
                log_message('error', 'ProcesarComprobantesVirtualesMarangatu(' . $empresa['id'] . '): ' . $e->getMessage());
                CLI::write("{$empresa['razon_social']}: EXCEPCIÓN — {$e->getMessage()}", 'red');
                $errores++;
            } finally {
                TenantContext::clear();
            }
        }

        CLI::write("Listo: {$procesadas} empresa(s) procesada(s), {$errores} con excepción no controlada.", $errores > 0 ? 'yellow' : 'green');
    }

    private function procesarTipoRegistro(
        array $empresa,
        string $tipoRegistro,
        string $periodo,
        string $fechaDesde,
        string $fechaHasta,
        int $anio,
        int $mes,
        MarangatuClient $cliente,
        ImportadorMarangatu $importador
    ): void {
        $prefijo = "{$empresa['razon_social']} · {$tipoRegistro}";

        // Paso 1: Excel -> ImportadorMarangatu (igual que la pantalla manual).
        $descarga = $cliente->descargarExcelComprobantesRegistrados($empresa, $tipoRegistro, $fechaDesde, $fechaHasta);

        if (! $descarga['ok']) {
            CLI::write("{$prefijo}: ERROR al descargar el Excel — {$descarga['error']}", 'red');
        } else {
            try {
                $resumen = $importador->importar($descarga['ruta'], (int) $empresa['id'], $periodo);
                CLI::write("{$prefijo}: {$resumen['nuevos']} nuevo(s), {$resumen['ya_existian']} ya existían, " . count($resumen['con_error']) . ' con error de fila.', 'green');
            } catch (Throwable $e) {
                log_message('error', "ProcesarComprobantesVirtualesMarangatu importar({$empresa['id']},{$tipoRegistro}): " . $e->getMessage());
                CLI::write("{$prefijo}: ERROR al importar el Excel descargado — {$e->getMessage()}", 'red');
            }
        }

        // Paso 2: imputación real ante el SET (independiente del paso 1).
        if (empty($empresa['marangatu_obligacion_imputacion']) || $empresa['marangatu_obligacion_imputacion'] === 'no_imputar') {
            return;
        }

        $imputacion = $cliente->imputarComprobantes($empresa, $tipoRegistro, $anio, $mes, $empresa['marangatu_obligacion_imputacion']);

        if (! $imputacion['ok']) {
            CLI::write("{$prefijo}: ERROR al imputar — {$imputacion['error']}", 'red');
        } elseif (! empty($imputacion['sin_pendientes'])) {
            CLI::write("{$prefijo}: sin comprobantes pendientes de imputación.", 'green');
        } else {
            CLI::write("{$prefijo}: imputados {$imputacion['cantidad_comprobantes']} comprobante(s) — {$imputacion['mensaje']}", 'green');
        }
    }

    /** @return array{0: string, 1: string, 2: string, 3: int, 4: int} [periodo AAAA-MM, fechaDesde DD/MM/YYYY, fechaHasta DD/MM/YYYY, año, mes] */
    private function periodoAnterior(): array
    {
        $primerDiaMesAnterior = new \DateTimeImmutable('first day of last month');
        $ultimoDiaMesAnterior = new \DateTimeImmutable('last day of last month');

        return [
            $primerDiaMesAnterior->format('Y-m'),
            $primerDiaMesAnterior->format('d/m/Y'),
            $ultimoDiaMesAnterior->format('d/m/Y'),
            (int) $primerDiaMesAnterior->format('Y'),
            (int) $primerDiaMesAnterior->format('n'),
        ];
    }
}
