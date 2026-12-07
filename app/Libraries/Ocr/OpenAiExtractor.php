<?php

namespace App\Libraries\Ocr;

use CodeIgniter\HTTP\CURLRequest;
use Config\Integraciones;
use Throwable;

/**
 * Extrae los campos de una factura con GPT-4o (visión). Portado del
 * bot legacy con un cambio de fondo: la lista de "empresas conocidas"
 * para ayudar a la IA a corregir el RUC detectado ya no es un
 * if-chain hardcodeado con los RUC de Cristian — viene de
 * `$contexto['empresas_conocidas']`, que el controller arma leyendo
 * las empresas reales del contador vinculado a ese chat.
 */
class OpenAiExtractor implements ExtractorFacturaInterface
{
    private CURLRequest $http;
    private string $apiKey;

    public function __construct(?CURLRequest $http = null, ?string $apiKey = null)
    {
        $this->http   = $http ?? service('curlrequest');
        $this->apiKey = $apiKey ?? config(Integraciones::class)->openaiApiKey;
    }

    public function extraer(string $rutaImagenLocal, array $contexto = []): array
    {
        if (! is_file($rutaImagenLocal)) {
            return ['error' => 'archivo_no_encontrado'];
        }

        $payload = [
            'model'           => 'gpt-4o',
            'temperature'     => 0,
            'response_format' => ['type' => 'json_object'],
            'messages'        => [[
                'role'    => 'user',
                'content' => [
                    ['type' => 'text', 'text' => $this->armarPrompt($contexto)],
                    ['type' => 'image_url', 'image_url' => ['url' => 'data:image/jpeg;base64,' . base64_encode(file_get_contents($rutaImagenLocal))]],
                ],
            ]],
        ];

        try {
            $response = $this->http->request('POST', 'https://api.openai.com/v1/chat/completions', [
                'headers' => [
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . $this->apiKey,
                ],
                'body'        => json_encode($payload),
                'timeout'     => 45,
                // sin esto, CURLRequest tira una HTTPException en cuanto ve un
                // 4xx/5xx y nos quedamos solo con "returned error: 429" — el
                // cuerpo (el que trae el motivo real, ej. "insufficient_quota")
                // se pierde. Lo leemos nosotros mismos más abajo.
                'http_errors' => false,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'OpenAiExtractor: ' . $e->getMessage());

            return ['error' => 'No se pudo conectar con OpenAI: ' . $e->getMessage()];
        }

        $status = $response->getStatusCode();
        $cuerpo = (string) $response->getBody();

        if ($status >= 400) {
            $json    = json_decode($cuerpo, true);
            $mensaje = $json['error']['message'] ?? $json['error']['code'] ?? "HTTP {$status}";
            log_message('error', "OpenAiExtractor: HTTP {$status} — {$mensaje}");

            return ['error' => $mensaje];
        }

        return $this->parsearRespuesta($cuerpo);
    }

    /** Separado de extraer() para poder probarlo sin llamar a la red. El prompt en sí vive en PromptFactura (compartido con ClaudeExtractor). */
    public function armarPrompt(array $contexto): string
    {
        return PromptFactura::armar($contexto);
    }

    /** Separado de extraer() para poder probarlo con una respuesta fija, sin red. */
    public function parsearRespuesta(string $cuerpoRespuesta): array
    {
        $json = json_decode($cuerpoRespuesta, true);

        if (! is_array($json)) {
            return ['error' => 'respuesta_openai_invalida'];
        }

        $content = $json['choices'][0]['message']['content'] ?? null;

        if ($content === null) {
            return ['error' => 'respuesta_openai_invalida'];
        }

        $parsed = json_decode((string) $content, true);

        return is_array($parsed) ? $parsed : ['error' => 'respuesta_openai_invalida'];
    }
}
