<?php

namespace App\Commands;

use App\Libraries\Integraciones\MarangatuClient;
use App\Libraries\TenantContext;
use App\Models\Empresa;
use App\Models\TimbradoMarangatu;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * Refresca el cache de timbrados activos (`timbrados_marangatu`) de todas
 * las empresas que tengan clave de Marangatú cargada — pensado para cron,
 * UNA vez por día (cada login real tarda ~25-40s, así que con muchas
 * empresas esto puede tardar varios minutos; no tiene sentido correrlo
 * más seguido que eso, los timbrados no cambian de un día para el otro):
 *
 *   0 6 * * * php /ruta/a/factico_app/spark marangatu:actualizar-timbrados >> writable/logs/marangatu-timbrados.log 2>&1
 *
 * El dashboard (Dashboard::timbradosPorVencer()) lee directo de la tabla
 * cacheada — nunca dispara un login en vivo al cargar la página.
 */
class ActualizarTimbradosMarangatu extends BaseCommand
{
    protected $group       = 'Factico';
    protected $name        = 'marangatu:actualizar-timbrados';
    protected $description = 'Refresca el cache de timbrados activos por empresa consultando Marangatú. Pensado para cron (1 vez por día).';

    public function run(array $params)
    {
        // Sin TenantContext todavía: necesitamos ver TODAS las empresas de
        // TODOS los contadores, no solo uno — se setea por empresa más abajo.
        $empresas = model(Empresa::class)->findAll();

        $cliente      = new MarangatuClient();
        $cacheModel   = model(TimbradoMarangatu::class);
        $actualizadas = 0;
        $errores      = 0;

        foreach ($empresas as $empresa) {
            if (empty($empresa['marangatu_pass'])) {
                continue;
            }

            TenantContext::set((int) $empresa['contador_id']);

            try {
                $resultado = $cliente->consultarTimbrados($empresa);

                if (! $resultado['ok']) {
                    CLI::write("{$empresa['razon_social']}: ERROR — {$resultado['error']}", 'red');
                    $errores++;
                    continue;
                }

                $timbrados = $resultado['resultado']['timbrados'] ?? [];

                // Reemplaza el cache completo de esta empresa (simple y
                // correcto: un timbrado que ya no está ACTIVO desaparece solo).
                $cacheModel->where('empresa_id', $empresa['id'])->delete();

                $guardados = 0;
                foreach ($timbrados as $t) {
                    $fechaFin = $this->aFechaMysql($t['fecha_fin_vigencia'] ?? null);
                    if (! $fechaFin || empty($t['timbrado'])) {
                        continue; // fila sin lo mínimo indispensable: se descarta
                    }

                    $cacheModel->insert([
                        'empresa_id'            => (int) $empresa['id'],
                        'timbrado'               => (int) $t['timbrado'],
                        'ruc'                    => $t['ruc'] ?? $empresa['ruc'],
                        'numero_autorizacion'    => $t['numero_autorizacion'] ?? null,
                        'fecha_inicio_vigencia'  => $this->aFechaMysql($t['fecha_inicio_vigencia'] ?? null),
                        'fecha_fin_vigencia'     => $fechaFin,
                        'estado'                 => $t['estado'] ?? 'ACTIVO',
                        'actualizado_at'         => date('Y-m-d H:i:s'),
                    ]);
                    $guardados++;
                }

                CLI::write("{$empresa['razon_social']}: {$guardados} timbrado(s) activo(s)", 'green');
                $actualizadas++;
            } catch (Throwable $e) {
                log_message('error', 'ActualizarTimbradosMarangatu(' . $empresa['id'] . '): ' . $e->getMessage());
                CLI::write("{$empresa['razon_social']}: EXCEPCIÓN — {$e->getMessage()}", 'red');
                $errores++;
            } finally {
                TenantContext::clear();
            }
        }

        CLI::write("Listo: {$actualizadas} empresa(s) actualizada(s), {$errores} con error.", $errores > 0 ? 'yellow' : 'green');
    }

    /** DD/MM/YYYY (formato Marangatú) -> YYYY-MM-DD (formato MySQL). */
    private function aFechaMysql(?string $ddmmyyyy): ?string
    {
        if (! $ddmmyyyy) {
            return null;
        }

        $partes = explode('/', $ddmmyyyy);
        if (count($partes) !== 3) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', (int) $partes[2], (int) $partes[1], (int) $partes[0]);
    }
}
