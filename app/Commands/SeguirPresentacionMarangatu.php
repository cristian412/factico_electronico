<?php

namespace App\Commands;

use App\Libraries\Integraciones\MarangatuClient;
use App\Libraries\TenantContext;
use App\Models\Empresa;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * Sigue hasta el final una presentación ya iniciada en Marangatú (DJ IVA o
 * talón RG 90) y guarda su resultado y su PDF. Lo lanza en segundo plano
 * PeriodoFiscalController al iniciarla: antes solo se guardaba si el
 * navegador seguía consultando, y al cerrar la ventana quedaba presentada
 * sin documento en FACTICO.
 *
 * Solo consulta el estado del trabajo: no ingresa a Marangatú ni presenta
 * nada. Puede correr a la par del navegador (ver MarangatuClient::unaVez).
 */
class SeguirPresentacionMarangatu extends BaseCommand
{
    protected $group       = 'Factico';
    protected $name        = 'marangatu:seguir-presentacion';
    protected $description = 'Espera el resultado de una presentación ya iniciada en Marangatú y guarda su documento.';
    protected $usage       = 'marangatu:seguir-presentacion --tipo dj_iva|talon --empresa ID --periodo AAAA-MM --job ID [--usuario ID]';
    protected $options     = [
        '--tipo'    => 'dj_iva o talon.',
        '--empresa' => 'Id de la empresa.',
        '--periodo' => 'Período AAAA-MM.',
        '--job'     => 'job_id que devolvió el microservicio al iniciar.',
        '--usuario' => 'Id del usuario que la inició (queda en el documento).',
    ];

    private const LIMITE_SEGUNDOS = 1800;
    private const FALLOS_SEGUIDOS = 12;

    protected int $pausaSegundos = 5;

    public function run(array $params)
    {
        $tipo    = (string) CLI::getOption('tipo');
        $periodo = (string) CLI::getOption('periodo');
        $jobId   = (string) CLI::getOption('job');
        $empresa = model(Empresa::class)->find((int) CLI::getOption('empresa'));

        if (! in_array($tipo, ['dj_iva', 'talon'], true) || ! $empresa || $jobId === '' || ! preg_match('/^\d{4}-\d{2}$/', $periodo)) {
            CLI::error('Parámetros inválidos. Uso: ' . $this->usage);

            return EXIT_ERROR;
        }

        TenantContext::set((int) $empresa['contador_id']);
        $cliente = $this->crearCliente((int) CLI::getOption('usuario') ?: null);
        $this->soltarConexionDb();

        $etiqueta = date('Y-m-d H:i:s') . " {$tipo} empresa {$empresa['id']} {$periodo} job {$jobId}";
        $limite   = time() + self::LIMITE_SEGUNDOS;
        $fallos   = 0;
        $error    = 'no terminó a tiempo';

        try {
            while (time() < $limite) {
                $estado = $tipo === 'dj_iva'
                    ? $cliente->obtenerEstadoPresentacionDjIva($empresa, $jobId, $periodo)
                    : $cliente->obtenerEstadoPresentacionTalon($empresa, $jobId, $periodo);

                if (empty($estado['ok'])) {
                    // Un corte de red aislado no debe perder el documento.
                    $error = (string) ($estado['error'] ?? 'error desconocido');
                    if (++$fallos >= self::FALLOS_SEGUIDOS) {
                        break;
                    }
                } else {
                    $fallos = 0;
                    if (in_array($estado['estado'] ?? null, ['completo', 'error'], true)) {
                        CLI::write("{$etiqueta}: {$estado['estado']}, documento " . ($estado['resultado']['documento_id'] ?? 'ninguno'));

                        return EXIT_SUCCESS;
                    }
                }

                sleep($this->pausaSegundos);
            }
        } finally {
            TenantContext::clear();
        }

        log_message('error', "SeguirPresentacionMarangatu {$etiqueta}: se dejó de seguir — {$error}. Verificar en Marangatú si quedó presentada.");
        CLI::write("{$etiqueta}: se dejó de seguir — {$error}");

        return EXIT_ERROR;
    }

    /** Aparte para poder simularlo en los tests. */
    protected function crearCliente(?int $usuarioId): MarangatuClient
    {
        return new MarangatuClient(null, $usuarioId);
    }

    /**
     * La presentación tarda minutos y el MySQL de producción corta las
     * conexiones ociosas a los 60 s: se cierra ahora y CodeIgniter la vuelve
     * a abrir sola en la primera consulta, al guardar el resultado.
     */
    protected function soltarConexionDb(): void
    {
        Database::connect()->close();
    }
}
