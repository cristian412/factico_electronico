<?php

namespace App\Commands;

use App\Libraries\Comprobantes\ImportadorMarangatu;
use App\Libraries\Integraciones\MarangatuClient;
use App\Libraries\TenantContext;
use App\Models\Empresa;
use App\Models\Usuario;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * Bot mensual de "comprobantes virtuales": para cada empresa con
 * `marangatu_imputacion_automatica` activo, procesa Compras y Ventas del
 * PERÍODO ANTERIOR al mes en que corre (pensado para cron el día 5 — ver
 * abajo) en dos pasos independientes:
 *
 *   1. Imputa (modo "Imputar todo") los comprobantes pendientes ante el SET hacia una
 *      o más obligaciones (MarangatuClient::imputarComprobantes) — esto es
 *      una acción de cumplimiento tributario real, independiente del paso 2
 *      (uno puede fallar sin afectar al otro). `marangatu_obligacion_imputacion`
 *      es OPCIONAL: si la empresa no la tiene configurada, el microservicio
 *      las detecta solas leyendo "Mi Perfil > Obligaciones" del RUC —
 *      TODAS las que estén activas (IVA General/IRP-RSP/IRE son checkboxes
 *      independientes en Marangatú, un contribuyente puede tener varias a
 *      la vez — ver _detectar_obligaciones_activas en el microservicio).
 *      Configurarla a mano sigue funcionando como override explícito (fuerza
 *      una sola); dejarla en "No Imputar" sigue salteando la imputación a
 *      propósito para esa empresa.
 *   2. Descarga el Excel real "Detalle de Comprobantes Registrados"
 *      (MarangatuClient::descargarExcelComprobantesRegistrados) y lo importa
 *      con el mismo ImportadorMarangatu que ya usa la pantalla manual
 *      "Importar Marangatú" — así los comprobantes (con Gravado 10%/5%, CDC,
 *      etc.) y sus asientos quedan en FACTICO sin que nadie tenga que bajar
 *      el archivo a mano. Va DESPUÉS de imputar: el Excel solo lista lo
 *      ya imputado (si no, lo recién imputado quedaba afuera).
 *
 * Un paso fallido para una empresa no aborta el resto — se loguea y sigue
 * con la siguiente combinación empresa/tipo. Todo intento (éxito o error)
 * queda en `marangatu_consultas` vía los propios métodos de MarangatuClient.
 *
 * Pensado para cron, UNA vez por mes, día 5 (margen para que los emisores
 * terminen de reportar el período recién cerrado antes de procesarlo):
 *
 *   0 7 5 * * php /ruta/a/factico_app/spark marangatu:procesar-comprobantes-virtuales >> writable/logs/marangatu-comprobantes-virtuales.log 2>&1
 */
class ProcesarComprobantesVirtualesMarangatu extends BaseCommand
{
    protected $group       = 'Factico';
    protected $name        = 'marangatu:procesar-comprobantes-virtuales';
    protected $description = 'Bot mensual: descarga e importa comprobantes virtuales de Marangatú y los imputa, para las empresas con imputación automática activada. Pensado para cron (1 vez por mes, día 5).';

    protected $usage   = 'marangatu:procesar-comprobantes-virtuales [--empresa ID] [--periodo AAAA-MM] [--sin-imputar] [--sin-aviso]';
    protected $options = [
        '--empresa'     => 'Procesa solo esta empresa (id), tenga o no activada la imputación automática.',
        '--periodo'     => 'Período AAAA-MM a procesar (por defecto, el mes anterior).',
        '--sin-imputar' => 'Solo descarga e importa el Excel; no imputa nada en Marangatú.',
        '--sin-aviso'   => 'No manda el email de aviso de errores (lo usa el botón del período, que muestra el log en vivo).',
    ];

    private const TIPOS_REGISTRO = ['COMPRAS', 'VENTAS'];

    /** @var list<array{empresa: string, contador_id: int, detalle: string}> */
    private array $fallos = [];

    public function run(array $params)
    {
        $empresaId  = CLI::getOption('empresa');
        $sinImputar = CLI::getOption('sin-imputar') !== null;
        $sinAviso   = CLI::getOption('sin-aviso') !== null;

        // Sin TenantContext todavía: necesitamos ver TODAS las empresas de
        // TODOS los contadores — se setea por empresa más abajo, mismo
        // patrón que ActualizarTimbradosMarangatu.
        $empresas = $empresaId
            ? model(Empresa::class)->where('id', (int) $empresaId)->findAll()
            : model(Empresa::class)->where('marangatu_imputacion_automatica', 1)->findAll();

        if (! $empresas) {
            CLI::write($empresaId ? "No existe la empresa {$empresaId}." : 'Ninguna empresa tiene activada la imputación automática de Marangatú.', 'yellow');

            return;
        }

        $periodoParam = CLI::getOption('periodo');
        if ($periodoParam !== null && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $periodoParam)) {
            CLI::error("Período inválido: {$periodoParam} (se espera AAAA-MM).");

            return EXIT_ERROR;
        }

        [$periodo, $fechaDesde, $fechaHasta, $anio, $mes] = $periodoParam ? $this->datosPeriodo((string) $periodoParam) : $this->periodoAnterior();
        CLI::write("Procesando período {$periodo} ({$fechaDesde} a {$fechaHasta}) para " . count($empresas) . ' empresa(s)' . ($sinImputar ? ', SIN imputar' : '') . '...');

        $cliente           = new MarangatuClient();
        $importador        = new ImportadorMarangatu();
        $procesadas        = 0;
        $errores           = 0;

        foreach ($empresas as $empresa) {
            if (empty($empresa['marangatu_pass'])) {
                CLI::write("{$empresa['razon_social']}: sin clave de Marangatú cargada, se omite.", 'yellow');
                $this->fallos[] = ['empresa' => $empresa['razon_social'], 'contador_id' => (int) $empresa['contador_id'], 'detalle' => 'sin clave de Marangatú cargada, no se procesó'];

                continue;
            }

            if (! $sinImputar && $empresa['marangatu_obligacion_imputacion'] === 'no_imputar') {
                CLI::write("{$empresa['razon_social']}: obligación en 'No Imputar', se omite la imputación — igual se intenta traer el Excel.", 'yellow');
            }

            TenantContext::set((int) $empresa['contador_id']);

            try {
                foreach (self::TIPOS_REGISTRO as $tipoRegistro) {
                    $this->procesarTipoRegistro($empresa, $tipoRegistro, $periodo, $fechaDesde, $fechaHasta, $anio, $mes, $cliente, $importador, $sinImputar);
                }
                $procesadas++;
            } catch (Throwable $e) {
                log_message('error', 'ProcesarComprobantesVirtualesMarangatu(' . $empresa['id'] . '): ' . $e->getMessage());
                CLI::write("{$empresa['razon_social']}: EXCEPCIÓN — {$e->getMessage()}", 'red');
                $this->fallos[] = ['empresa' => $empresa['razon_social'], 'contador_id' => (int) $empresa['contador_id'], 'detalle' => 'EXCEPCIÓN — ' . $e->getMessage()];
                $errores++;
            } finally {
                TenantContext::clear();
            }
        }

        $resumen = "Listo: {$procesadas} empresa(s) procesada(s), {$errores} con excepción no controlada, " . count($this->fallos) . ' paso(s) con error.';
        CLI::write($resumen, $this->fallos ? 'yellow' : 'green');

        if ($this->fallos && ! $sinAviso) {
            $this->avisarFallos($periodo, $resumen);
        }

        return $this->fallos ? EXIT_ERROR : EXIT_SUCCESS;
    }

    /**
     * Manda por email a los usuarios "owner" de cada estudio afectado la
     * lista de pasos que fallaron — el cron corre desatendido y sin esto
     * nadie se entera (pasó el 2026-12-05: falló todo y no avisó nada).
     */
    private function avisarFallos(string $periodo, string $resumen): void
    {
        $porContador = [];
        foreach ($this->fallos as $fallo) {
            $porContador[$fallo['contador_id']][] = "• {$fallo['empresa']}: {$fallo['detalle']}";
        }

        foreach ($porContador as $contadorId => $lineas) {
            $owners = model(Usuario::class)
                ->where('contador_id', $contadorId)
                ->where('rol', 'owner')
                ->where('activo', 1)
                ->findAll();

            $mensaje = "El bot mensual de comprobantes virtuales de Marangatú (período {$periodo}) terminó con errores:\n\n"
                . implode("\n", $lineas)
                . "\n\n{$resumen}\n\nSe puede volver a correr por empresa con el botón \"Procesar comprobantes virtuales\" del período fiscal."
                . "\nLog completo en el servidor: writable/logs/marangatu-comprobantes-virtuales.log";

            foreach ($owners as $owner) {
                if (empty($owner['email'])) {
                    continue;
                }
                $email = \Config\Services::email();
                $email->setFrom(env('email.fromEmail', 'noreply@factico.com.py'), env('email.fromName', 'FACTICO'));
                $email->setTo($owner['email']);
                $email->setSubject("⚠️ FACTICO: el bot de comprobantes virtuales falló ({$periodo})");
                $email->setMessage($mensaje);
                $enviado = $email->send();
                CLI::write("Aviso de errores por email a {$owner['email']}: " . ($enviado ? 'enviado' : 'NO se pudo enviar'), $enviado ? 'green' : 'red');
                if (! $enviado) {
                    log_message('error', 'ProcesarComprobantesVirtualesMarangatu: no se pudo enviar el aviso a ' . $owner['email'] . ': ' . $email->printDebugger(['headers']));
                }
            }
        }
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
        ImportadorMarangatu $importador,
        bool $sinImputar = false
    ): void {
        $prefijo = "{$empresa['razon_social']} · {$tipoRegistro}";
        $fallo   = function (string $detalle) use ($empresa, $tipoRegistro): void {
            $this->fallos[] = ['empresa' => $empresa['razon_social'], 'contador_id' => (int) $empresa['contador_id'], 'detalle' => "{$tipoRegistro}: {$detalle}"];
        };

        // Paso 1: imputación real ante el SET. Va ANTES del Excel porque el
        // "Detalle de Comprobantes Registrados" solo lista lo ya imputado:
        // si se bajaba primero, los comprobantes recién imputados quedaban
        // afuera de FACTICO (pasó el 2026-12-14, empresa 25: "Imputados 6"
        // pero 0 cargados). Un fallo acá no impide intentar el Excel.
        // "No Imputar" explícito es la única forma de saltear esto a
        // propósito — dejarlo vacío lo deja en manos de la autodetección
        // del microservicio (null = "detectala sola").
        if (! $sinImputar && $empresa['marangatu_obligacion_imputacion'] !== 'no_imputar') {
            $obligacion = $empresa['marangatu_obligacion_imputacion'] ?: null;
            $imputacion = $cliente->imputarComprobantes($empresa, $tipoRegistro, $anio, $mes, $obligacion);

            if (! $imputacion['ok']) {
                CLI::write("{$prefijo}: ERROR al imputar — {$imputacion['error']}", 'red');
                $fallo("no se pudo imputar — {$imputacion['error']}");
            } elseif (! empty($imputacion['sin_obligacion_detectada'])) {
                CLI::write("{$prefijo}: no se detectó ninguna obligación (IVA General/IRP-RSP/IRE) activa para este RUC, no se imputó nada.", 'yellow');
            } elseif (! empty($imputacion['sin_pendientes'])) {
                CLI::write("{$prefijo}: sin comprobantes pendientes de imputación.", 'green');
            } else {
                $obligaciones = implode(', ', $imputacion['obligaciones_usadas'] ?? []);
                CLI::write("{$prefijo}: imputados {$imputacion['cantidad_comprobantes']} comprobante(s) hacia {$obligaciones} — {$imputacion['mensaje']}", 'green');
            }
        }

        // Paso 2: Excel -> ImportadorMarangatu (igual que la pantalla manual),
        // ya con lo recién imputado incluido.
        $descarga = $cliente->descargarExcelComprobantesRegistrados($empresa, $tipoRegistro, $fechaDesde, $fechaHasta);

        if (! $descarga['ok']) {
            CLI::write("{$prefijo}: ERROR al descargar el Excel — {$descarga['error']}", 'red');
            $fallo("no se pudo descargar el Excel — {$descarga['error']}");
        } elseif (! empty($descarga['sin_comprobantes'])) {
            CLI::write("{$prefijo}: Marangatú no tiene comprobantes registrados en el período, nada que importar.", 'green');
        } else {
            try {
                $resumen = $importador->importar($descarga['ruta'], (int) $empresa['id'], $periodo);
                CLI::write("{$prefijo}: {$resumen['nuevos']} nuevo(s), {$resumen['ya_existian']} ya existían, " . count($resumen['con_error']) . ' con error de fila.', 'green');
            } catch (Throwable $e) {
                log_message('error', "ProcesarComprobantesVirtualesMarangatu importar({$empresa['id']},{$tipoRegistro}): " . $e->getMessage());
                CLI::write("{$prefijo}: ERROR al importar el Excel descargado — {$e->getMessage()}", 'red');
                $fallo("no se pudo importar el Excel — {$e->getMessage()}");
            }
        }
    }

    /** @return array{0: string, 1: string, 2: string, 3: int, 4: int} [periodo AAAA-MM, fechaDesde DD/MM/YYYY, fechaHasta DD/MM/YYYY, año, mes] */
    private function periodoAnterior(): array
    {
        return $this->datosPeriodo((new \DateTimeImmutable('first day of last month'))->format('Y-m'));
    }

    /** @return array{0: string, 1: string, 2: string, 3: int, 4: int} */
    private function datosPeriodo(string $periodo): array
    {
        $primerDia = new \DateTimeImmutable($periodo . '-01');
        $ultimoDia = $primerDia->modify('last day of this month');

        return [
            $primerDia->format('Y-m'),
            $primerDia->format('d/m/Y'),
            $ultimoDia->format('d/m/Y'),
            (int) $primerDia->format('Y'),
            (int) $primerDia->format('n'),
        ];
    }
}
