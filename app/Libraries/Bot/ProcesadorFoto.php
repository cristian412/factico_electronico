<?php

namespace App\Libraries\Bot;

use App\Libraries\Ocr\ExtractorFacturaInterface;
use App\Libraries\Ocr\OpenAiExtractor;
use App\Libraries\Set\ValidadorTimbrado;
use App\Libraries\Telegram\TelegramApi;
use App\Models\BotSesion;
use App\Models\Cliente;
use App\Models\TipoComprobante;

/**
 * La parte lenta del bot (M11): descargar la foto de Telegram, GPT-4o,
 * validar SET, guardar el borrador. Antes vivía inline en el webhook;
 * ahora la llama exclusivamente App\Commands\BotProcesarCola, después
 * de que el webhook encoló el trabajo y ya respondió 200 a Telegram —
 * así una foto lenta no arriesga que Telegram reintente el webhook
 * (el problema que el propio bot legacy resolvía a medias con
 * fastcgi_finish_request, atado a PHP-FPM y al mismo request).
 *
 * Asume que quien la llama ya hizo TenantContext::set() con el
 * contador correcto — no resuelve tenant acá.
 */
class ProcesadorFoto
{
    private TelegramApi $telegram;
    private ExtractorFacturaInterface $extractor;
    private ValidadorTimbrado $validadorSet;

    public function __construct(
        ?TelegramApi $telegram = null,
        ?ExtractorFacturaInterface $extractor = null,
        ?ValidadorTimbrado $validadorSet = null
    ) {
        $this->telegram     = $telegram ?? new TelegramApi();
        $this->extractor    = $extractor ?? new OpenAiExtractor();
        $this->validadorSet = $validadorSet ?? new ValidadorTimbrado();
    }

    public function procesar(string $chatId, string $fileId): void
    {
        $sesion = model(BotSesion::class)->paraChat($chatId);

        if (empty($sesion['cliente_id']) || empty($sesion['libro'])) {
            // no debería pasar: el webhook ya valida esto antes de encolar,
            // pero si la sesión cambió entre medio, no reventamos el worker.
            $this->telegram->enviarMensaje($chatId, '⚠️ La sesión cambió antes de procesar la foto — mandala de nuevo.');

            return;
        }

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

        $resultadoSet = $this->validadorSet->validar(ResumenComprobante::paraSet($borrador));
        $this->telegram->enviarMensaje($chatId, ResumenComprobante::mensajeResultadoSet($resultadoSet));

        model(BotSesion::class)->guardarBorrador($chatId, $borrador);
        $this->telegram->enviarMensaje($chatId, ResumenComprobante::mensajeResumen($borrador), ResumenComprobante::tecladoResumen());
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
}
