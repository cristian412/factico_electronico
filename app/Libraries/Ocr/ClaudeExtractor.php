<?php

namespace App\Libraries\Ocr;

use CodeIgniter\HTTP\CURLRequest;
use Config\Integraciones;
use Throwable;

/**
 * Extrae los campos de una factura con Claude (visión) — adaptador
 * gemelo de OpenAiExtractor, pensado como fallback cuando GPT-4o falla
 * (rate limit, sin crédito, caído), no como reemplazo: ver
 * ExtractorFacturaConFallback, que es quien decide cuándo usar éste.
 */
class ClaudeExtractor implements ExtractorFacturaInterface
{
    private CURLRequest $http;
    private string $apiKey;
    private string $modelo;

    public function __construct(?CURLRequest $http = null, ?string $apiKey = null, string $modelo = 'claude-sonnet-5-5')
    {
        $this->http   = $http ?? service('curlrequest');
        $this->apiKey = $apiKey ?? config(Integraciones::class)->anthropicApiKey;
        $this->modelo = $modelo;
    }

    public function extraer(string $rutaImagenLocal, array $contexto = []): array
    {
        if (! is_file($rutaImagenLocal)) {
            return ['error' => 'archivo_no_encontrado'];
        }

        $payload = [
            'model'      => $this->modelo,
            'max_tokens' => 1024,
            // con imagen, este modelo activa "extended thinking" por
            // default y se come TODO max_tokens pensando (confirmado
            // probando contra una factura real: stop_reason "max_tokens",
            // 1024/1024 de thinking_tokens, cero texto de salida — por eso
            // fallaban 7/13 páginas con respuesta_claude_invalida). No
            // necesitamos razonamiento encadenado para extraer campos de un
            // JSON, así que lo apagamos — la propia API indica este valor
            // exacto cuando se manda {"type":"disabled"} a secas.
            'thinking'   => ['type' => 'between_tools'],
            'messages'   => [[
                'role'    => 'user',
                'content' => [
                    // el resto del sistema siempre llega acá con un .jpg ya
                    // convertido (DivisorPdf/guardarComoJpeg en LoteImportador,
                    // foto de Telegram en ProcesadorFoto) — mismo supuesto que
                    // OpenAiExtractor, que hardcodea image/jpeg por la misma razón.
                    ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => 'image/jpeg', 'data' => base64_encode(file_get_contents($rutaImagenLocal))]],
                    ['type' => 'text', 'text' => $this->armarPrompt($contexto)],
                ],
            ]],
        ];

        try {
            $response = $this->http->request('POST', 'https://api.anthropic.com/v1/messages', [
                'headers' => [
                    'Content-Type'      => 'application/json',
                    'x-api-key'         => $this->apiKey,
                    'anthropic-version' => '2023-06-01',
                ],
                'body'        => json_encode($payload),
                'timeout'     => 45,
                // mismo motivo que en OpenAiExtractor: sin esto se pierde el
                // cuerpo del error (el que trae el motivo real) en cuanto la
                // API devuelve un 4xx/5xx.
                'http_errors' => false,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'ClaudeExtractor: ' . $e->getMessage());

            return ['error' => 'No se pudo conectar con Claude: ' . $e->getMessage()];
        }

        $status = $response->getStatusCode();
        $cuerpo = (string) $response->getBody();

        if ($status >= 400) {
            $json    = json_decode($cuerpo, true);
            $mensaje = $json['error']['message'] ?? $json['error']['type'] ?? "HTTP {$status}";
            log_message('error', "ClaudeExtractor: HTTP {$status} — {$mensaje}");

            return ['error' => $mensaje];
        }

        return $this->parsearRespuesta($cuerpo);
    }

    /** Separado de extraer() para poder probarlo sin llamar a la red. */
    public function armarPrompt(array $contexto): string
    {
        return PromptFactura::armar($contexto);
    }

    /** Separado de extraer() para poder probarlo con una respuesta fija, sin red. */
    public function parsearRespuesta(string $cuerpoRespuesta): array
    {
        $json = json_decode($cuerpoRespuesta, true);

        if (! is_array($json)) {
            // mismo motivo que el log de más abajo: sin esto, un body que ni
            // siquiera es JSON válido (respuesta cortada por el timeout,
            // body vacío, etc.) queda indistinguible de cualquier otro
            // "respuesta_claude_invalida" en el modal.
            log_message('error', 'ClaudeExtractor: el body de la respuesta no es JSON válido: ' . mb_substr($cuerpoRespuesta, 0, 1000));

            return ['error' => 'respuesta_claude_invalida'];
        }

        // NO asumir que el texto está en content[0]: con thinking:between_tools
        // a veces igual antepone un bloque "thinking" (vacío o no) antes del
        // bloque de texto real — un caso real en producción vino así y
        // content[0]['text'] (que no existe en un bloque thinking) daba
        // "respuesta_claude_invalida" pese a que el texto SÍ estaba, un
        // poco más adelante en el array.
        $texto = null;

        foreach ($json['content'] ?? [] as $bloque) {
            if (($bloque['type'] ?? null) === 'text') {
                $texto = $bloque['text'];

                break;
            }
        }

        if ($texto === null) {
            // acá el JSON sí es válido pero ningún bloque es de tipo "text"
            // (ej. stop_reason distinto de "end_turn", content vacío) —
            // logueamos la respuesta completa para entender qué devolvió
            // realmente la API.
            log_message('error', 'ClaudeExtractor: la respuesta no trae ningún bloque de texto: ' . mb_substr($cuerpoRespuesta, 0, 1000));

            return ['error' => 'respuesta_claude_invalida'];
        }

        $parsed = json_decode($this->extraerJson((string) $texto), true);

        if (! is_array($parsed)) {
            // a diferencia de OpenAI (response_format: json_object, forzado
            // por la API), acá no hay garantía de que la respuesta sea SOLO
            // el JSON pese a la instrucción del prompt — logueamos el texto
            // crudo (acotado) para poder ver qué mandó Claude en vez de
            // quedarnos solo con "no se pudo parsear".
            log_message('error', 'ClaudeExtractor: no se pudo parsear como JSON: ' . mb_substr((string) $texto, 0, 1000));

            return ['error' => 'respuesta_claude_invalida'];
        }

        return $parsed;
    }

    /**
     * Claude puede anteponer o envolver el JSON con texto/markdown
     * (```json ... ```, una aclaración antes) pese a la instrucción del
     * prompt de devolver "SOLO" el JSON — nos quedamos con lo que hay
     * entre la primera "{" y la última "}", más tolerante que sacar solo
     * un bloque de código.
     */
    private function extraerJson(string $texto): string
    {
        $texto  = trim($texto);
        $inicio = strpos($texto, '{');
        $fin    = strrpos($texto, '}');

        if ($inicio === false || $fin === false || $fin < $inicio) {
            return $texto;
        }

        return substr($texto, $inicio, $fin - $inicio + 1);
    }
}
