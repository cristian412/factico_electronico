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
            // 1024/1024 de thinking_tokens, cero texto de salida). La propia
            // API indica este valor exacto cuando se manda {"type":
            // "disabled"} a secas — "tool_choice: type tool" (forzar la
            // herramienta) tampoco lo soporta este modelo, probado contra
            // la API real.
            'thinking'   => ['type' => 'between_tools'],
            // el equivalente de Anthropic al response_format:json_object de
            // OpenAI: en vez de pedir un JSON en texto libre (que Claude
            // podía envolver en markdown, anteponerle una explicación, o
            // cortar a mitad de camino) y tener que parsearlo a mano, se le
            // da UNA sola herramienta con el schema exacto — en las pruebas
            // reales (4/4 facturas) siempre la llamó sola, sin necesidad de
            // forzarla con tool_choice. Ver parsearRespuesta().
            'tools'      => [$this->herramientaExtraccion()],
            'messages'   => [[
                'role'    => 'user',
                'content' => [
                    // el resto del sistema siempre llega acá con un .jpg ya
                    // convertido (DivisorPdf/guardarComoJpeg en LoteImportador,
                    // foto de Telegram en ProcesadorFoto) — mismo supuesto que
                    // OpenAiExtractor, que hardcodea image/jpeg por la misma razón.
                    ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => 'image/jpeg', 'data' => base64_encode(file_get_contents($rutaImagenLocal))]],
                    ['type' => 'text', 'text' => "Analizá la imagen y llamá a la herramienta extraer_factura con los datos.\n\n" . $this->armarPrompt($contexto)],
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

    /**
     * Schema de la "herramienta" que Claude llama con los datos ya
     * estructurados — nos ahorra depender de que el modelo devuelva texto
     * libre bien formado (ver el comentario en extraer()).
     */
    private function herramientaExtraccion(): array
    {
        $tipoONulo = static fn (string $tipo) => ['type' => [$tipo, 'null']];

        return [
            'name'         => 'extraer_factura',
            'description'  => 'Registra los campos extraídos de una factura paraguaya.',
            'input_schema' => [
                'type'       => 'object',
                'properties' => [
                    'identificador'         => $tipoONulo('string'),
                    'razon_social'          => $tipoONulo('string'),
                    'fecha_emision'         => $tipoONulo('string'),
                    'periodo'               => $tipoONulo('string'),
                    'timbrado'              => $tipoONulo('string'),
                    'numero_comprobante'    => $tipoONulo('string'),
                    'cliente_ruc'           => $tipoONulo('string'),
                    'cliente_razon_social'  => $tipoONulo('string'),
                    'gravado_10'            => $tipoONulo('integer'),
                    'gravado_5'             => $tipoONulo('integer'),
                    'exento'                => $tipoONulo('integer'),
                    'total'                 => $tipoONulo('integer'),
                    'condicion_venta'       => ['type' => 'string', 'enum' => ['contado', 'credito']],
                    'medio_generacion'      => ['type' => 'string', 'enum' => ['autoimpresor', 'preimpreso']],
                    'calidad_lectura'       => ['type' => 'string', 'enum' => ['alta', 'media', 'baja']],
                ],
                'required' => [
                    'identificador', 'fecha_emision', 'gravado_10', 'gravado_5', 'exento',
                    'condicion_venta', 'medio_generacion', 'calidad_lectura',
                ],
            ],
        ];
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

        $bloques = $json['content'] ?? [];

        // camino principal: el bloque tool_use de extraer_factura ya viene
        // como array asociativo (lo arma el propio json_decode de más
        // arriba) — no hay texto libre que parsear, así que no hay forma de
        // que venga envuelto en markdown, con una explicación antes, o
        // cortado a mitad de camino.
        foreach ($bloques as $bloque) {
            if (($bloque['type'] ?? null) === 'tool_use' && ($bloque['name'] ?? null) === 'extraer_factura') {
                return is_array($bloque['input'] ?? null) ? $bloque['input'] : ['error' => 'respuesta_claude_invalida'];
            }
        }

        // camino de respaldo, por si alguna vez Claude ignora la
        // herramienta y responde en texto plano: mismo parseo tolerante que
        // se usaba antes de sumar la herramienta.
        foreach ($bloques as $bloque) {
            if (($bloque['type'] ?? null) === 'text') {
                $parsed = json_decode($this->extraerJson((string) $bloque['text']), true);

                if (is_array($parsed)) {
                    return $parsed;
                }

                log_message('error', 'ClaudeExtractor: no se pudo parsear el texto de respaldo como JSON: ' . mb_substr((string) $bloque['text'], 0, 1000));

                return ['error' => 'respuesta_claude_invalida'];
            }
        }

        // ni tool_use de extraer_factura ni texto: logueamos la respuesta
        // completa para entender qué devolvió realmente la API.
        log_message('error', 'ClaudeExtractor: la respuesta no trae ni tool_use ni texto: ' . mb_substr($cuerpoRespuesta, 0, 1000));

        return ['error' => 'respuesta_claude_invalida'];
    }

    /**
     * Solo para el camino de respaldo (ver parsearRespuesta): Claude puede
     * anteponer o envolver el JSON con texto/markdown (```json ... ```, una
     * aclaración antes) pese a la instrucción del prompt de devolver "SOLO"
     * el JSON — nos quedamos con lo que hay entre la primera "{" y la
     * última "}", más tolerante que sacar solo un bloque de código.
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
