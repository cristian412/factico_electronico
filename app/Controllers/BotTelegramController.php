<?php

namespace App\Controllers;

use App\Libraries\Ocr\ExtractorFacturaInterface;
use App\Libraries\Ocr\OpenAiExtractor;
use App\Libraries\Set\ValidadorTimbrado;
use App\Libraries\Telegram\TelegramApi;
use App\Libraries\TenantContext;
use App\Models\BotSesion;
use App\Models\BotVinculacion;
use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\Contador;
use App\Models\TipoComprobante;

/**
 * Webhook del bot de captura (Fase 4 / M09-M11). Reemplaza a
 * legacy/ci3-app/controllers/Bot_telegram.php con tres cambios de fondo:
 *
 *  1. Multi-tenant: un chat de Telegram se vincula a un contador via
 *     /start CODIGO (bot_vinculaciones), en vez de asumir un solo RUC
 *     global. Una vez resuelto el contador, se activa TenantContext
 *     como en cualquier request autenticado — Comprobante/Cliente se
 *     scopean solos.
 *  2. Estado en base (bot_sesiones/bot_updates_procesados) en vez de
 *     archivos sueltos por chat_id.
 *  3. La extracción por IA vive detrás de ExtractorFacturaInterface —
 *     hoy OpenAiExtractor (GPT-4o), reemplazable sin tocar este
 *     controller.
 *
 * Ruta pública, sin filtro 'auth' ni CSRF (Telegram no manda token).
 */
class BotTelegramController extends BaseController
{
    private TelegramApi $telegram;
    private ExtractorFacturaInterface $extractor;
    private ValidadorTimbrado $validadorSet;

    /** Campos del borrador editables por texto libre en el chat. */
    private array $camposEditables = [
        'identificador', 'razon_social', 'fecha_emision', 'timbrado',
        'numero_comprobante', 'gravado_10', 'gravado_5', 'exento',
        'condicion_venta', 'medio_generacion',
    ];

    /** Código SET de medio_generacion (distinto del ENUM de nuestro Comprobante). */
    private array $medioGeneracionSet = [
        'autoimpresor' => 1,
        'preimpreso'   => 3,
        'virtual'      => 6,
        'electronico'  => 7,
    ];

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);

        $this->telegram     = new TelegramApi();
        $this->extractor    = new OpenAiExtractor();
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
            $this->procesarFoto($chatId, end($message['photo'])['file_id']);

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

        $this->telegram->enviarMensaje($chatId, "✅ Vinculado a {$contador['razon_social']}.\n\nAhora registrá el cliente con /ruc 1234567-8");
    }

    private function registrarRuc(string $chatId, int $contadorId, string $ruc): void
    {
        if (! preg_match('/^\d{5,8}-\d$/', $ruc)) {
            $this->telegram->enviarMensaje($chatId, "❌ Formato inválido.\nEjemplo: /ruc 1841145-2");

            return;
        }

        [$rucNumero] = explode('-', $ruc);
        $cliente     = model(Cliente::class)->where('ruc', $rucNumero)->first();

        if (! $cliente) {
            $this->telegram->enviarMensaje($chatId, "⚠️ No encontré ningún cliente con RUC {$ruc} en tu estudio.\nRegistralo primero en FACTICO y volvé a intentar.");

            return;
        }

        model(BotSesion::class)->paraChat($chatId);
        model(BotSesion::class)->where('chat_id', $chatId)->set([
            'ruc_base'   => $ruc,
            'cliente_id' => $cliente['id'],
        ])->update();

        $teclado = ['inline_keyboard' => [
            [['text' => '📘 Compras', 'callback_data' => 'libro_compras']],
            [['text' => '📗 Ventas', 'callback_data' => 'libro_ventas']],
            [['text' => '📥 Ingresos', 'callback_data' => 'libro_ingresos']],
            [['text' => '📤 Egresos', 'callback_data' => 'libro_egresos']],
        ]];

        $this->telegram->enviarMensaje($chatId, "✅ Cliente: {$cliente['razon_social']}\n\nSeleccioná el libro:", $teclado);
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

    private function procesarFoto(string $chatId, string $fileId): void
    {
        $sesion = model(BotSesion::class)->paraChat($chatId);

        if (empty($sesion['cliente_id'])) {
            $this->telegram->enviarMensaje($chatId, "⚠️ Primero registrá el cliente.\nUsá /ruc 1234567-8");

            return;
        }

        if (empty($sesion['libro'])) {
            $this->telegram->enviarMensaje($chatId, '⚠️ Primero seleccioná el libro con /libro.');

            return;
        }

        $this->telegram->enviarMensaje($chatId, '📥 Descargando imagen...');

        $filePath = $this->telegram->rutaDeArchivo($fileId);

        if (! $filePath) {
            $this->telegram->enviarMensaje($chatId, '❌ Error obteniendo la imagen de Telegram.');

            return;
        }

        $bytes = $this->telegram->descargarArchivo($filePath);

        if (! $bytes) {
            $this->telegram->enviarMensaje($chatId, '❌ Error descargando la imagen.');

            return;
        }

        $carpeta = WRITEPATH . 'uploads/bot_telegram/tmp';
        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }
        $rutaLocal = $carpeta . '/' . $chatId . '_' . time() . '.jpg';
        file_put_contents($rutaLocal, $bytes);

        $this->telegram->enviarMensaje($chatId, '🤖 Analizando con IA...');

        $clientesConocidos = array_map(
            static fn (array $c) => ['ruc' => $c['ruc'] . '-' . $c['dv'], 'razon_social' => $c['razon_social']],
            model(Cliente::class)->findAll()
        );

        $datosIA = $this->extractor->extraer($rutaLocal, ['clientes_conocidos' => $clientesConocidos]);
        @unlink($rutaLocal);

        if (empty($datosIA) || isset($datosIA['error'])) {
            $this->telegram->enviarMensaje($chatId, '❌ No pude leer la factura. Probá con otra foto (más luz, sin recortes).');

            return;
        }

        $borrador = $this->armarBorrador($datosIA, $sesion);

        $resultadoSet = $this->validadorSet->validar($this->paraSet($borrador));
        $this->enviarResultadoSet($chatId, $resultadoSet);

        model(BotSesion::class)->guardarBorrador($chatId, $borrador);
        $this->mostrarResumen($chatId, $borrador);
    }

    /** Arma el array con la misma forma que espera Comprobante::insert(). */
    private function armarBorrador(array $datosIA, array $sesion): array
    {
        $esVenta = in_array($sesion['libro'], ['ventas', 'ingresos'], true);

        // en compras/egresos la contraparte es el proveedor (identificador/razon_social de la IA);
        // en ventas/ingresos es el comprador (cliente_ruc/cliente_razon_social de la IA)
        $identificador = $esVenta ? ($datosIA['cliente_ruc'] ?? '') : ($datosIA['identificador'] ?? '');
        $razonSocial   = $esVenta ? ($datosIA['cliente_razon_social'] ?? '') : ($datosIA['razon_social'] ?? '');

        return [
            'cliente_id'          => $sesion['cliente_id'],
            'tipo_comprobante_id' => $this->idTipoComprobanteFactura(),
            'tipo_registro'       => $sesion['libro'],
            'identificador_tipo'  => 'ruc',
            'identificador'       => $identificador,
            'razon_social'        => $razonSocial,
            'fecha_emision'       => $this->aFechaMysql($datosIA['fecha_emision'] ?? ''),
            'timbrado'            => $datosIA['timbrado'] ?? '',
            'numero_comprobante'  => $datosIA['numero_comprobante'] ?? '',
            'condicion_venta'     => $datosIA['condicion_venta'] ?? 'contado',
            'medio_generacion'    => $datosIA['medio_generacion'] ?? 'preimpreso',
            'gravado_10'          => (int) ($datosIA['gravado_10'] ?? 0),
            'gravado_5'           => (int) ($datosIA['gravado_5'] ?? 0),
            'exento'              => (int) ($datosIA['exento'] ?? 0),
            'afecta_iva'          => 1,
            'estado'              => 'cargado',
        ];
    }

    private function idTipoComprobanteFactura(): int
    {
        $tipo = model(TipoComprobante::class)->where('nombre', 'FACTURA')->first();

        return $tipo['id'] ?? 1;
    }

    private function aFechaMysql(string $ddmmyyyy): string
    {
        $partes = explode('/', $ddmmyyyy);

        if (count($partes) !== 3) {
            return date('Y-m-d');
        }

        return sprintf('%04d-%02d-%02d', (int) $partes[2], (int) $partes[1], (int) $partes[0]);
    }

    private function paraSet(array $borrador): array
    {
        return $borrador + ['medio_generacion_codigo' => $this->medioGeneracionSet[$borrador['medio_generacion']] ?? ''];
    }

    private function enviarResultadoSet(string $chatId, array $resultado): void
    {
        $estado  = $resultado['estado'] ?? 'ERROR';
        $mensaje = $resultado['mensaje'] ?? 'Sin mensaje';
        $icono   = $estado === 'VALIDO' ? '🟢' : ($estado === 'INVALIDO' ? '🔴' : '🟡');

        $this->telegram->enviarMensaje($chatId, "{$icono} Resultado SET: {$estado} — {$mensaje}");
    }

    private function mostrarResumen(string $chatId, array $borrador): void
    {
        $texto = "🧾 *Factura detectada*\n\n";

        foreach ($borrador as $campo => $valor) {
            if ($campo === 'cliente_id' || $campo === 'tipo_comprobante_id') {
                continue;
            }
            $texto .= "*{$campo}:* " . ($valor !== '' && $valor !== null ? $valor : 'null') . "\n";
        }

        $teclado = ['inline_keyboard' => [
            [['text' => '✏️ Editar', 'callback_data' => 'editar']],
            [['text' => '✅ Confirmar', 'callback_data' => 'confirmar'], ['text' => '❌ Cancelar', 'callback_data' => 'cancelar']],
        ]];

        $this->telegram->enviarMensaje($chatId, $texto, $teclado);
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
            $plantilla = '';
            foreach ($this->camposEditables as $campo) {
                $plantilla .= "{$campo}: " . ($borrador[$campo] ?? '') . "\n";
            }
            model(BotSesion::class)->where('chat_id', $chatId)->set(['editando' => 1])->update();
            $this->telegram->enviarMensaje($chatId, "✏️ Editá las líneas que necesites y reenviá todo el bloque:\n\n" . trim($plantilla));

            return;
        }
    }

    private function confirmar(string $chatId, array $borrador): void
    {
        $resultadoSet = $this->validadorSet->validar($this->paraSet($borrador));

        if (($resultadoSet['estado'] ?? '') !== 'VALIDO') {
            $this->telegram->enviarMensaje($chatId, '🔴 No se puede guardar: el timbrado no es válido en SET.');

            return;
        }

        $comprobanteId = model(Comprobante::class)->insert($borrador, true);
        model(BotSesion::class)->limpiarBorrador($chatId);

        $comprobante = model(Comprobante::class)->find($comprobanteId);
        $resultadoAsiento = (new \App\Libraries\Contabilidad\AsientoGenerador())->generarDesdeComprobante($comprobante);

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

            if (! in_array($campo, $this->camposEditables, true)) {
                continue;
            }

            if (in_array($campo, ['gravado_10', 'gravado_5', 'exento'], true)) {
                $valor = (int) preg_replace('/[^0-9]/', '', $valor);
            }

            $borrador[$campo] = $valor;
        }

        model(BotSesion::class)->guardarBorrador($chatId, $borrador);
        model(BotSesion::class)->where('chat_id', $chatId)->set(['editando' => 0])->update();

        $resultadoSet = $this->validadorSet->validar($this->paraSet($borrador));
        $this->enviarResultadoSet($chatId, $resultadoSet);
        $this->mostrarResumen($chatId, $borrador);
    }
}
