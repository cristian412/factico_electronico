<?php

namespace App\Commands;

use App\Libraries\Comprobantes\ImportadorMarangatu;
use App\Libraries\Comprobantes\ImportadorRetenciones;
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
 *      o más obligaciones (MarangatuClient::procesarComprobantesVirtuales) — esto es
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
 *      (también en procesarComprobantesVirtuales) y lo importa
 *      con el mismo ImportadorMarangatu que ya usa la pantalla manual
 *      "Importar Marangatú" — así los comprobantes (con Gravado 10%/5%, CDC,
 *      etc.) y sus asientos quedan en FACTICO sin que nadie tenga que bajar
 *      el archivo a mano. Va DESPUÉS de imputar: el Excel solo lista lo
 *      ya imputado (si no, lo recién imputado quedaba afuera).
 *
 *   3. Descarga el listado de retenciones recibidas ("Documentos Virtuales")
 *      y lo carga con ImportadorRetenciones: van a la casilla 52 de la DJ IVA.
 *
 * Todos los pasos de una empresa van en UNA sola sesión de Marangatú. Un
 * paso fallido no aborta el resto. Si lo que falla es el ingreso, no se
 * vuelve a intentar: se sigue con la próxima empresa, salvo que Marangatú
 * pida el Código de Seguridad (captcha) — ahí se corta la corrida entera,
 * porque seguir ingresando solo alarga el bloqueo. Todo intento (éxito o error)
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

    /** @var list<array{empresa: string, contador_id: int, detalle: string}> */
    private array $fallos = [];

    /** Marangatú pidió el Código de Seguridad: no se ingresa más en esta corrida. */
    private bool $pideCaptcha = false;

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

        $cliente           = $this->crearCliente();
        $importador        = new ImportadorMarangatu();
        $procesadas        = 0;
        $errores           = 0;

        foreach ($empresas as $empresa) {
            if ($this->pideCaptcha) {
                CLI::write("{$empresa['razon_social']}: no se procesó, Marangatú está pidiendo el Código de Seguridad.", 'yellow');
                $this->fallos[] = ['empresa' => $empresa['razon_social'], 'contador_id' => (int) $empresa['contador_id'], 'detalle' => 'no se procesó: Marangatú está pidiendo el Código de Seguridad'];

                continue;
            }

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
                $this->procesarEmpresa($empresa, $periodo, $fechaDesde, $fechaHasta, $anio, $mes, $cliente, $importador, $sinImputar);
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

    /** Aparte para poder simularlo en los tests. */
    protected function crearCliente(): MarangatuClient
    {
        return new MarangatuClient();
    }

    /** Mensaje claro para el error que impidió procesar la empresa; anota si Marangatú pide captcha. */
    private function errorDeSesion(string $error): string
    {
        if (preg_match('/c[oó]digo de seguridad/iu', $error)) {
            $this->pideCaptcha = true;

            return 'Marangatú está pidiendo el Código de Seguridad (captcha) para ingresar. No indica que la clave esté mal: suele pasar después de muchos ingresos seguidos. Se cortó acá para no empeorarlo; esperá un rato antes de reintentar.';
        }

        return $error;
    }

    private function procesarEmpresa(
        array $empresa,
        string $periodo,
        string $fechaDesde,
        string $fechaHasta,
        int $anio,
        int $mes,
        MarangatuClient $cliente,
        ImportadorMarangatu $importador,
        bool $sinImputar
    ): void {
        // "No Imputar" explícito es la única forma de saltear la imputación a
        // propósito — dejarlo vacío (null) lo deja en manos de la
        // autodetección del microservicio.
        $obligacion = $empresa['marangatu_obligacion_imputacion'] ?: null;
        $imputar    = ! $sinImputar && $obligacion !== 'no_imputar';

        $resultado = $cliente->procesarComprobantesVirtuales(
            $empresa,
            $fechaDesde,
            $fechaHasta,
            $anio,
            $mes,
            $imputar,
            $imputar ? $obligacion : null,
            // La pantalla del período lee estas líneas para la barra de progreso.
            static fn (string $paso, int $hechos, int $total) => CLI::write("[{$hechos}/{$total}] {$paso}...")
        );

        if (! $resultado['ok']) {
            $error = $this->errorDeSesion((string) ($resultado['error'] ?? 'Error desconocido'));
            CLI::write("{$empresa['razon_social']}: ERROR — {$error}", 'red');
            $this->anotarFallo($empresa, $error);

            return;
        }

        foreach ($resultado['pasos'] as $paso) {
            if ($paso['operacion'] === 'imputar') {
                $this->informarImputacion($empresa, $paso);
            } elseif ($paso['tipo_registro'] === 'RETENCIONES') {
                $this->importarRetenciones($empresa, $paso, $periodo);
            } else {
                $this->importarExcel($empresa, $paso, $periodo, $importador);
            }
        }
    }

    private function anotarFallo(array $empresa, string $detalle): void
    {
        $this->fallos[] = ['empresa' => $empresa['razon_social'], 'contador_id' => (int) $empresa['contador_id'], 'detalle' => $detalle];
    }

    private function informarImputacion(array $empresa, array $paso): void
    {
        $prefijo = "{$empresa['razon_social']} · {$paso['tipo_registro']}";

        if (empty($paso['ok'])) {
            CLI::write("{$prefijo}: ERROR al imputar — {$paso['error']}", 'red');
            $this->anotarFallo($empresa, "{$paso['tipo_registro']}: no se pudo imputar — {$paso['error']}");
        } elseif (! empty($paso['sin_obligacion_detectada'])) {
            CLI::write("{$prefijo}: no se detectó ninguna obligación (IVA General/IRP-RSP/IRE) activa para este RUC, no se imputó nada.", 'yellow');
        } elseif (! empty($paso['sin_pendientes'])) {
            CLI::write("{$prefijo}: sin comprobantes pendientes de imputación.", 'green');
        } else {
            $obligaciones = implode(', ', $paso['obligaciones_usadas'] ?? []);
            CLI::write("{$prefijo}: imputados {$paso['cantidad_comprobantes']} comprobante(s) hacia {$obligaciones} — {$paso['mensaje']}", 'green');
        }
    }

    /** Excel -> ImportadorMarangatu (igual que la pantalla manual), ya con lo recién imputado incluido. */
    private function importarExcel(array $empresa, array $paso, string $periodo, ImportadorMarangatu $importador): void
    {
        $prefijo = "{$empresa['razon_social']} · {$paso['tipo_registro']}";

        if (empty($paso['ok'])) {
            CLI::write("{$prefijo}: ERROR al descargar el Excel — {$paso['error']}", 'red');
            $this->anotarFallo($empresa, "{$paso['tipo_registro']}: no se pudo descargar el Excel — {$paso['error']}");

            return;
        }
        if (! empty($paso['sin_comprobantes'])) {
            CLI::write("{$prefijo}: Marangatú no tiene comprobantes registrados en el período, nada que importar.", 'green');

            return;
        }

        try {
            $resumen = $importador->importar($paso['ruta'], (int) $empresa['id'], $periodo);
            CLI::write("{$prefijo}: {$resumen['nuevos']} nuevo(s), {$resumen['ya_existian']} ya existían, " . count($resumen['con_error']) . ' con error de fila.', 'green');
        } catch (Throwable $e) {
            log_message('error', "ProcesarComprobantesVirtualesMarangatu importar({$empresa['id']},{$paso['tipo_registro']}): " . $e->getMessage());
            CLI::write("{$prefijo}: ERROR al importar el Excel descargado — {$e->getMessage()}", 'red');
            $this->anotarFallo($empresa, "{$paso['tipo_registro']}: no se pudo importar el Excel — {$e->getMessage()}");
        }
    }

    /** Una fila que no se entiende es un fallo: lo que falte sale de menos en la declaración. */
    private function importarRetenciones(array $empresa, array $paso, string $periodo): void
    {
        $prefijo = "{$empresa['razon_social']} · RETENCIONES";

        if (empty($paso['ok'])) {
            CLI::write("{$prefijo}: ERROR al descargar el listado — {$paso['error']}", 'red');
            $this->anotarFallo($empresa, "RETENCIONES: no se pudo descargar el listado — {$paso['error']}");

            return;
        }
        if (! empty($paso['sin_comprobantes'])) {
            CLI::write("{$prefijo}: no hay retenciones recibidas en el período.", 'green');

            return;
        }

        try {
            $resumen = (new ImportadorRetenciones())->importar($paso['ruta'], (int) $empresa['id'], $periodo);
        } catch (Throwable $e) {
            log_message('error', "ProcesarComprobantesVirtualesMarangatu importar({$empresa['id']},RETENCIONES): " . $e->getMessage());
            CLI::write("{$prefijo}: ERROR al importar el listado — {$e->getMessage()}", 'red');
            $this->anotarFallo($empresa, "RETENCIONES: no se pudo importar el listado — {$e->getMessage()}");

            return;
        }

        CLI::write("{$prefijo}: {$resumen['nuevas']} nueva(s), {$resumen['ya_existian']} ya existían, {$resumen['anuladas']} anulada(s). IVA retenido: Gs. " . number_format($resumen['iva'], 0, ',', '.') . '.', 'green');
        foreach ($resumen['con_error'] as $error) {
            CLI::write("{$prefijo}: ERROR en la fila {$error['fila']} — {$error['motivo']}", 'red');
            $this->anotarFallo($empresa, "RETENCIONES: fila {$error['fila']} sin importar — {$error['motivo']}");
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
