<?php

namespace App\Libraries\Integraciones;

use CodeIgniter\HTTP\CURLRequest;
use Config\Integraciones;
use Throwable;

/**
 * Cliente del microservicio externo "ekuatia-emisor" (fuera de este repo,
 * ver ~/Sites/ekuatia-emisor) que automatiza el portal e-Kuatia'i de la
 * DNIT (login + formulario + firma remota) y devuelve el CDC de la
 * Factura Electrónica emitida.
 */
class EkuatiaEmisorClient
{
    private CURLRequest $http;
    private string $apiUrl;
    private string $apiKey;

    public function __construct(?CURLRequest $http = null)
    {
        $this->http = $http ?? service('curlrequest');

        $config       = config(Integraciones::class);
        $this->apiUrl = rtrim($config->ekuatiaEmisorApiUrl, '/');
        $this->apiKey = $config->ekuatiaEmisorApiKey;
    }

    /**
     * Emite una Factura Electrónica de "Prestación de servicios" (honorarios
     * contables) a nombre del receptor dado. El servicio tarda bastante
     * (login + firma remota de la DNIT), por eso el timeout es alto.
     *
     * @param array{ruc:string, dv:string, razonSocial:string, descripcion:string, monto:int, tipoPago?:string} $datos
     * @return array{ok:bool, cdc?:string, aprobado?:bool, mensaje?:string, error?:string}
     */
    public function emitirFactura(array $datos): array
    {
        try {
            $response = $this->http->request('POST', $this->apiUrl . '/emitir', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'X-API-Key'    => $this->apiKey,
                ],
                'json' => [
                    'ruc_receptor'          => $datos['ruc'],
                    'dv_receptor'           => $datos['dv'],
                    'razon_social_receptor' => $datos['razonSocial'],
                    'descripcion'           => $datos['descripcion'],
                    'monto'                 => $datos['monto'],
                    'tipo_pago'             => $datos['tipoPago'] ?? 'Transferencia',
                ],
                // El servicio reintenta el login hasta 3 veces (60s c/u) antes
                // de rendirse, asi que puede tardar bastante mas que una sola
                // pasada -- el timeout tiene que cubrir ese peor caso.
                'timeout'     => 280,
                // El servicio devuelve 400/401/429/502 con un JSON {"ok":false,...}
                // bien formado en el cuerpo -- sin esto, CURLRequest tira una
                // excepción genérica en esos casos y se pierde el detalle real.
                'http_errors' => false,
            ]);

            $decodificado = json_decode((string) $response->getBody(), true);

            if (! is_array($decodificado)) {
                return ['ok' => false, 'error' => 'Respuesta inválida de ekuatia-emisor'];
            }

            return $decodificado;
        } catch (Throwable $e) {
            log_message('error', 'EkuatiaEmisorClient::emitirFactura: ' . $e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Paso actual de la emision en curso (si hay una), para mostrar una
     * ventana de progreso mientras se espera emitirFactura(). Timeout corto
     * a proposito: esto se llama repetidas veces mientras el usuario mira
     * la pantalla, nunca debe quedar colgado.
     *
     * @return array{paso:string, actualizado?:float}
     */
    public function consultarEstado(): array
    {
        try {
            $response = $this->http->request('GET', $this->apiUrl . '/estado', [
                'headers'     => ['X-API-Key' => $this->apiKey],
                'timeout'     => 5,
                'http_errors' => false,
            ]);

            $decodificado = json_decode((string) $response->getBody(), true);

            return is_array($decodificado) ? $decodificado : ['paso' => 'desconocido'];
        } catch (Throwable $e) {
            return ['paso' => 'desconocido'];
        }
    }
}
