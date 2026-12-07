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

    /** Separado de extraer() para poder probarlo sin llamar a la red. */
    public function armarPrompt(array $contexto): string
    {
        $instruccionEmpresas = '';

        if (! empty($contexto['empresas_conocidas'])) {
            $lineas = [];
            foreach ($contexto['empresas_conocidas'] as $c) {
                $lineas[] = "- RUC {$c['ruc']} → {$c['razon_social']}";
            }
            $instruccionEmpresas = "\nREGLA ESPECIAL: estas son las empresas conocidas de este estudio. "
                . "Si el RUC/nombre detectado en la imagen se parece mucho a uno de estos, "
                . "corregilo al valor exacto de la lista. No inventes uno que no esté acá si no hay parecido real.\n"
                . implode("\n", $lineas) . "\n";
        }

        $anio = date('Y');

        return <<<PROMPT
            Extraé los siguientes campos de esta factura paraguaya.
            Devolvé SOLO un JSON válido. No expliques nada. Usá null si un dato no existe. No inventes datos.

            Reglas:
            - fecha_emision en formato dd/mm/yyyy (las facturas cargadas son del {$anio} salvo que la imagen diga otra cosa).
            - periodo: derivado de fecha_emision, formato YYYY-MM.
            - timbrado: 8 dígitos.
            - condicion_venta: "contado" o "credito".
            - numero_comprobante: formato completo, ej. 001-001-0001234.
            - medio_generacion: "autoimpresor" si la factura fue impresa digitalmente de punta a punta (tipografía
              uniforme, sin manuscrito); "preimpreso" si es un formulario preimpreso completado a mano o con otra
              impresión distinta (letra manuscrita, tinta o tipografía distinta en partes del documento).
            - identificador: RUC del proveedor CON dígito verificador, formato numero-dv.
            - montos (gravado_10, gravado_5, exento, total): enteros sin puntos ni comas.
            - calidad_lectura: tu propia evaluación de qué tan clara estaba la imagen y cuánto pudiste leer con
              certeza. "alta" si pudiste leer todos los campos con confianza, "media" si hay dudas en algún campo
              secundario, "baja" si la imagen está borrosa, cortada, o no pudiste leer campos clave (identificador,
              fecha_emision, montos) con confianza.
            {$instruccionEmpresas}
            Campos a extraer: identificador, razon_social, fecha_emision, periodo, timbrado, numero_comprobante,
            cliente_ruc, cliente_razon_social, gravado_10, gravado_5, exento, total, condicion_venta, medio_generacion,
            calidad_lectura.
            PROMPT;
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
