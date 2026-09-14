<?php

namespace App\Libraries\Set;

use CodeIgniter\HTTP\CURLRequest;
use Config\Integraciones;
use Throwable;

/**
 * Valida un timbrado contra el servicio real de la SET
 * (validezDocumentoTimbrado). Portado del bot legacy tal cual —
 * es un servicio del Estado, no hay "adaptador alternativo" posible acá.
 */
class ValidadorTimbrado
{
    private CURLRequest $http;
    private string $apiKey;

    public function __construct(?CURLRequest $http = null, ?string $apiKey = null)
    {
        $this->http   = $http ?? service('curlrequest');
        $this->apiKey = $apiKey ?? config(Integraciones::class)->setApiKey;
    }

    /**
     * @param array{identificador?: string, timbrado?: string, numero_comprobante?: string,
     *              fecha_emision?: string, medio_generacion_codigo?: int|string} $datos
     *
     * @return array{estado: string, mensaje: string}
     */
    public function validar(array $datos): array
    {
        $rucCompleto = $datos['identificador'] ?? '';

        if (! str_contains($rucCompleto, '-')) {
            return ['estado' => 'ERROR', 'mensaje' => 'RUC inválido'];
        }

        [$ruc, $dv] = explode('-', $rucCompleto, 2);

        $query = http_build_query([
            'apiKey'           => $this->apiKey,
            'ruc'              => $ruc,
            'dv'               => $dv,
            'numero_timbrado'  => $datos['timbrado'] ?? '',
            'tipo_documento'   => 1,
            'numero_documento' => $datos['numero_comprobante'] ?? '',
            'fecha_expedicion' => $this->aFechaSet($datos['fecha_emision'] ?? ''),
            'medio_generacion' => $datos['medio_generacion_codigo'] ?? '',
        ]);

        try {
            $response = $this->http->request(
                'GET',
                'https://servicios.set.gov.py/EsetApiWS/ApiWS/validezDocumentoTimbrado?' . $query,
                ['timeout' => 15]
            );
        } catch (Throwable $e) {
            log_message('error', 'ValidadorTimbrado: ' . $e->getMessage());

            return ['estado' => 'ERROR', 'mensaje' => 'Error de conexión con SET'];
        }

        $data = json_decode((string) $response->getBody(), true);

        return is_array($data) ? $data : ['estado' => 'ERROR', 'mensaje' => 'Respuesta SET inválida'];
    }

    /**
     * La SET espera dd/mm/yyyy; todo el resto del sistema (Comprobante,
     * el borrador del bot, el <input type=date> del form web) maneja
     * Y-m-d. Bug real encontrado probando esta pantalla: antes se
     * reenviaba Y-m-d tal cual y la SET respondía un error Oracle de
     * formato ("ORA-01861") en vez de VALIDO/INVALIDO — pasaba
     * desapercibido porque las pruebas de Fase 4 usaban datos
     * fabricados que ya esperaban un rechazo.
     */
    private function aFechaSet(string $fechaMysql): string
    {
        $partes = explode('-', $fechaMysql);

        return count($partes) === 3 ? "{$partes[2]}/{$partes[1]}/{$partes[0]}" : $fechaMysql;
    }
}
