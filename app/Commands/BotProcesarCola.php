<?php

namespace App\Commands;

use App\Libraries\Bot\ProcesadorFoto;
use App\Libraries\Telegram\TelegramApi;
use App\Libraries\TenantContext;
use App\Models\BotTrabajo;
use App\Models\BotVinculacion;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * Worker de la cola del bot (M11). Pensado para correr por cron cada
 * 1-2 minutos:
 *
 *   * * * * * php /ruta/a/factico/spark bot:procesar-cola >> writable/logs/bot-cola.log 2>&1
 *
 * Procesa todo lo pendiente en una pasada y termina — no queda
 * corriendo en loop (eso necesitaría un daemon/supervisor, que la
 * mayoría del hosting compartido paraguayo no ofrece; cron sí).
 */
class BotProcesarCola extends BaseCommand
{
    protected $group       = 'Factico';
    protected $name        = 'bot:procesar-cola';
    protected $description = 'Procesa la cola de trabajos pesados del bot de Telegram (fotos). Pensado para cron.';

    public function run(array $params)
    {
        $trabajos   = model(BotTrabajo::class);
        $procesados = 0;

        // foto fija de lo pendiente AHORA — un trabajo que falla y vuelve
        // a 'pendiente' espera a la próxima pasada, no se reintenta en esta.
        foreach ($trabajos->idsPendientes() as $id) {
            $trabajo = $trabajos->tomar($id);

            if (! $trabajo) {
                continue; // otro worker lo tomó primero
            }

            $procesados++;
            CLI::write("Trabajo #{$trabajo['id']} ({$trabajo['tipo']}) — chat {$trabajo['chat_id']}");

            try {
                $contadorId = model(BotVinculacion::class)->contadorPara($trabajo['chat_id']);

                if ($contadorId === null) {
                    throw new \RuntimeException('El chat ya no está vinculado a ningún contador.');
                }

                TenantContext::set($contadorId);

                if ($trabajo['tipo'] === 'procesar_foto') {
                    (new ProcesadorFoto())->procesar($trabajo['chat_id'], $trabajo['payload']['file_id'] ?? '');
                }

                $trabajos->marcarCompletado($trabajo['id']);
                CLI::write('  OK', 'green');
            } catch (Throwable $e) {
                log_message('error', 'BotProcesarCola #' . $trabajo['id'] . ': ' . $e->getMessage());
                $vaAReintentar = $trabajos->marcarError($trabajo['id'], $e->getMessage());

                CLI::write('  ERROR: ' . $e->getMessage() . ($vaAReintentar ? ' (reintenta en la próxima pasada)' : ' (agotó los intentos)'), 'red');

                if (! $vaAReintentar) {
                    (new TelegramApi())->enviarMensaje($trabajo['chat_id'], '❌ No pudimos procesar esa foto después de varios intentos. Probá mandarla de nuevo.');
                }
            } finally {
                TenantContext::clear();
            }
        }

        CLI::write($procesados === 0 ? 'Sin trabajos pendientes.' : "Listo: {$procesados} trabajo(s) procesado(s).", $procesados === 0 ? 'yellow' : 'green');
    }
}
