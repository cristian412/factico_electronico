<?php

namespace App\Controllers;

use App\Libraries\Bot\ResumenComprobante;
use App\Libraries\Contabilidad\AsientoGenerador;
use App\Libraries\Set\ValidadorTimbrado;
use App\Libraries\Telegram\TelegramApi;
use App\Libraries\TenantContext;
use App\Models\BotSesion;
use App\Models\BotTrabajo;
use App\Models\BotVinculacion;
use App\Models\Empresa;
use App\Models\Comprobante;
use App\Models\Contador;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Webhook del bot de captura (Fase 4 / M09-M11). Reemplaza a
 * legacy/ci3-app/controllers/Bot_telegram.php con cuatro cambios de fondo:
 *
 *  1. Multi-tenant: un chat de Telegram se vincula a un contador via
 *     /start CODIGO (bot_vinculaciones), en vez de asumir un solo RUC
 *     global. Una vez resuelto el contador, se activa TenantContext
 *     como en cualquier request autenticado — Comprobante/Empresa se
 *     scopean solos.
 *  2. Estado en base (bot_sesiones/bot_updates_procesados) en vez de
 *     archivos sueltos por chat_id.
 *  3. La extracción por IA vive detrás de ExtractorFacturaInterface —
 *     hoy OpenAiExtractor (GPT-4o), reemplazable sin tocar este
 *     controller.
 *  4. (M11) Recibir una foto solo la ENCOLA (bot_trabajos) y responde
 *     al toque — el trabajo lento (descarga + GPT-4o + SET) lo hace
 *     App\Libraries\Bot\ProcesadorFoto desde un worker aparte
 *     (spark bot:procesar-cola, pensado para cron), no este request.
 *     El propio bot legacy resolvía esto a medias con
 *     fastcgi_finish_request(), atado a PHP-FPM y al mismo proceso.
 *
 * Ruta pública, sin filtro 'auth' ni CSRF (Telegram no manda token).
 */
class BotTelegramController extends BaseController
{
    private TelegramApi $telegram;
    private ValidadorTimbrado $validadorSet;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->telegram     = new TelegramApi();
        $this->validadorSet = new ValidadorTimbrado();
    }

    public function webhook()
    {
        $update = $this->request->getJSON(true) ?? [];

        if (! $this->marcarProcesado($update['update_id'] ?? null)) {
            return $this->ok(); // ya lo vimos, Telegram está reintentando
        }

        try {
            if (isset($update['callback_query'])) {
                $this->procesarCallback($update['callback_query']);
            } elseif (isset($update['message'])) {
                $this->procesarMensaje($update['message']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'BotTelegramController::webhook: ' . $e->getMessage());
        } finally {
            TenantContext::clear();
        }

        return $this->ok();
    }

    private function ok()
    {
        return $this->response->setStatusCode(200)->setBody('OK');
    }

    /** true si hay que procesarlo (primera vez que se ve este update_id). */
    private function marcarProcesado(?int $updateId): bool
    {
        if ($updateId === null) {
            return true;
        }

        $db = db_connect();
        $db->query('DELETE FROM bot_updates_procesados WHERE procesado_en < ?', [date('Y-m-d H:i:s', time() - 86400)]);

        $existe = $db->table('bot_updates_procesados')->where('update_id', $updateId)->get()->getRow();

        if ($existe) {
            return false;
        }

        $db->table('bot_updates_procesados')->insert(['update_id' => $updateId, 'procesado_en' => date('Y-m-d H:i:s')]);

        return true;
    }

    // ------------------------------------------------------------------
    // Mensajes de texto / foto
    // ------------------------------------------------------------------

    private function procesarMensaje(array $message): void
    {
        if (! empty($message['from']['is_bot'])) {
            return;
        }

        $chatId = (string) $message['chat']['id'];
        $texto  = trim((string) ($message['text'] ?? ''));

        if (str_starts_with($texto, '/start')) {
            $this->vincular($chatId, trim(substr($texto, 6)), $message['from'] ?? []);

            return;
        }

        $contadorId = model(BotVinculacion::class)->contadorPara($chatId);

        if ($contadorId === null) {
            $this->telegram->enviarMensaje($chatId, "⚠️ Este chat todavía no está vinculado a ningún estudio.\nPedile a tu contador el código y mandá /start CODIGO.");

            return;
        }

        TenantContext::set($contadorId);

        if (isset($message['photo'])) {
            $this->encolarFoto($chatId, end($message['photo'])['file_id']);

            return;
        }

        if ($texto === '') {
            return;
        }

        if ($texto === '/start') {
            $this->telegram->enviarMensaje($chatId, 'Hola 👋 Enviame una foto de tu factura.');

            return;
        }

        if (str_starts_with($texto, '/ruc')) {
            $this->registrarRuc($chatId, $contadorId, trim(substr($texto, 4)));

            return;
        }

        if (str_starts_with($texto, '/libro')) {
            $this->registrarLibroTexto($chatId, trim(substr($texto, 6)));

            return;
        }

        $sesion = model(BotSesion::class)->paraChat($chatId);

        if (! empty($sesion['editando'])) {
            $this->aplicarEdicionLibre($chatId, $texto);

            return;
        }

        $this->telegram->enviarMensaje($chatId, 'Enviame una foto de factura 📸');
    }

    private function vincular(string $chatId, string $codigo, array $from): void
    {
        if ($codigo === '') {
            $this->telegram->enviarMensaje($chatId, 'Hola 👋 Pedile a tu contador el código de vinculación y mandá:\n/start CODIGO');

            return;
        }

        $contador = model(Contador::class)->where('codigo_vinculacion', $codigo)->first();

        if (! $contador) {
            $this->telegram->enviarMensaje($chatId, '❌ Código inválido.');

            return;
        }

        $vinculaciones = model(BotVinculacion::class);
        $nombre        = trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? ''));
        $existente     = $vinculaciones->where('chat_id', $chatId)->first();

        if ($existente) {
            $vinculaciones->update($existente['id'], ['contador_id' => $contador['id'], 'telegram_nombre' => $nombre]);
        } else {
            $vinculaciones->insert(['contador_id' => $contador['id'], 'chat_id' => $chatId, 'telegram_nombre' => $nombre]);
        }

        $this->telegram->enviarMensaje($chatId, "✅ Vinculado a {$contador['razon_social']}.\n\nAhora registrá la empresa con /ruc 1234567-8");
    }

    private function registrarRuc(string $chatId, int $contadorId, string $ruc): void
    {
        if (! preg_match('/^\d{5,8}-\d$/', $ruc)) {
            $this->telegram->enviarMensaje($chatId, "❌ Formato inválido.\nEjemplo: /ruc 1841145-2");

            return;
        }

        [$rucNumero] = explode('-', $ruc);
        $empresa     = model(Empresa::class)->where('ruc', $rucNumero)->first();

        if (! $empresa) {
            $this->telegram->enviarMensaje($chatId, "⚠️ No encontré ninguna empresa con RUC {$ruc} en tu estudio.\nRegistrala primero en FACTICO y volvé a intentar.");

            return;
        }

        model(BotSesion::class)->paraChat($chatId);
        model(BotSesion::class)->where('chat_id', $chatId)->set([
            'ruc_base'   => $ruc,
            'empresa_id' => $empresa['id'],
        ])->update();

        $teclado = ['inline_keyboard' => [
            [['text' => '📘 Compras', 'callback_data' => 'libro_compras']],
            [['text' => '📗 Ventas', 'callback_data' => 'libro_ventas']],
            [['text' => '📥 Ingresos', 'callback_data' => 'libro_ingresos']],
            [['text' => '📤 Egresos', 'callback_data' => 'libro_egresos']],
        ]];

        $this->telegram->enviarMensaje($chatId, "✅ Empresa: {$empresa['razon_social']}\n\nSeleccioná el libro:", $teclado);
    }

    private function registrarLibroTexto(string $chatId, string $libro): void
    {
        $libro = strtolower($libro);

        if (! in_array($libro, ['compras', 'ventas', 'ingresos', 'egresos'], true)) {
            $this->telegram->enviarMensaje($chatId, '❌ Libro inválido. Usá: /libro compras|ventas|ingresos|egresos');

            return;
        }

        $this->guardarLibro($chatId, $libro);
        $this->telegram->enviarMensaje($chatId, '✅ Libro actualizado: ' . strtoupper($libro));
    }

    private function guardarLibro(string $chatId, string $libro): void
    {
        model(BotSesion::class)->paraChat($chatId);
        model(BotSesion::class)->where('chat_id', $chatId)->set(['libro' => $libro])->update();
    }

    /**
     * M11: no procesa la foto acá — la encola y responde al toque.
     * El trabajo pesado (descarga + IA + SET) lo hace el worker.
     */
    private function encolarFoto(string $chatId, string $fileId): void
    {
        $sesion = model(BotSesion::class)->paraChat($chatId);

        if (empty($sesion['empresa_id'])) {
            $this->telegram->enviarMensaje($chatId, "⚠️ Primero registrá la empresa.\nUsá /ruc 1234567-8");

            return;
        }

        if (empty($sesion['libro'])) {
            $this->telegram->enviarMensaje($chatId, '⚠️ Primero seleccioná el libro con /libro.');

            return;
        }

        model(BotTrabajo::class)->encolar($chatId, 'procesar_foto', ['file_id' => $fileId]);

        $this->telegram->enviarMensaje($chatId, '📥 Foto recibida, la estamos procesando — te aviso apenas esté.');
    }

    // ------------------------------------------------------------------
    // Botones inline (confirmar / editar / cancelar / selección de libro)
    // ------------------------------------------------------------------

    private function procesarCallback(array $callback): void
    {
        $chatId = (string) $callback['message']['chat']['id'];
        $data   = $callback['data'];

        $this->telegram->responderCallback($callback['id']);

        if (str_starts_with($data, 'libro_')) {
            $libro = str_replace('libro_', '', $data);
            $this->guardarLibro($chatId, $libro);
            $this->telegram->enviarMensaje($chatId, '✅ Libro seleccionado: ' . strtoupper($libro) . "\nAhora enviame la foto de la factura 📸");

            return;
        }

        $contadorId = model(BotVinculacion::class)->contadorPara($chatId);
        if ($contadorId === null) {
            return;
        }
        TenantContext::set($contadorId);

        $borrador = model(BotSesion::class)->borrador($chatId);
        if ($borrador === null) {
            return;
        }

        if ($data === 'confirmar') {
            $this->confirmar($chatId, $borrador);

            return;
        }

        if ($data === 'cancelar') {
            model(BotSesion::class)->limpiarBorrador($chatId);
            $this->telegram->enviarMensaje($chatId, '❌ Cancelado.');

            return;
        }

        if ($data === 'editar') {
            model(BotSesion::class)->where('chat_id', $chatId)->set(['editando' => 1])->update();
            $this->telegram->enviarMensaje($chatId, "✏️ Editá las líneas que necesites y reenviá todo el bloque:\n\n" . ResumenComprobante::plantillaEdicion($borrador));

            return;
        }
    }

    private function confirmar(string $chatId, array $borrador): void
    {
        $resultadoSet = $this->validadorSet->validar(ResumenComprobante::paraSet($borrador));

        if (($resultadoSet['estado'] ?? '') !== 'VALIDO') {
            $this->telegram->enviarMensaje($chatId, '🔴 No se puede guardar: el timbrado no es válido en SET.');

            return;
        }

        $comprobanteId = model(Comprobante::class)->insert($borrador, true);
        model(BotSesion::class)->limpiarBorrador($chatId);

        $comprobante      = model(Comprobante::class)->find($comprobanteId);
        $resultadoAsiento = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $mensaje = $resultadoAsiento['ok']
            ? '✅ Comprobante guardado y asiento generado.'
            : "✅ Comprobante guardado.\n⚠️ Sin asiento contable: {$resultadoAsiento['motivo']}";

        $this->telegram->enviarMensaje($chatId, $mensaje);
    }

    private function aplicarEdicionLibre(string $chatId, string $texto): void
    {
        $borrador = model(BotSesion::class)->borrador($chatId);

        if ($borrador === null) {
            model(BotSesion::class)->where('chat_id', $chatId)->set(['editando' => 0])->update();
            $this->telegram->enviarMensaje($chatId, '❌ Los datos se perdieron. Enviá una nueva foto.');

            return;
        }

        foreach (preg_split('/\r\n|\r|\n/', trim($texto)) as $linea) {
            if (! str_contains($linea, ':')) {
                continue;
            }

            [$campo, $valor] = explode(':', $linea, 2);
            $campo           = trim($campo);
            $valor           = trim($valor);

            if (! in_array($campo, ResumenComprobante::CAMPOS_EDITABLES, true)) {
                continue;
            }

            if (in_array($campo, ['gravado_10', 'gravado_5', 'exento'], true)) {
                $valor = (int) preg_replace('/[^0-9]/', '', $valor);
            }

            $borrador[$campo] = $valor;
        }

        model(BotSesion::class)->guardarBorrador($chatId, $borrador);
        model(BotSesion::class)->where('chat_id', $chatId)->set(['editando' => 0])->update();

        $resultadoSet = $this->validadorSet->validar(ResumenComprobante::paraSet($borrador));
        $this->telegram->enviarMensaje($chatId, ResumenComprobante::mensajeResultadoSet($resultadoSet));
        $this->telegram->enviarMensaje($chatId, ResumenComprobante::mensajeResumen($borrador), ResumenComprobante::tecladoResumen());
    }
}
