<?php

namespace App\Libraries\Set;

use CodeIgniter\HTTP\CURLRequest;
use Config\Integraciones;
use Throwable;

/**
 * Consulta un RUC contra el servicio real de la SET (consultaRuc) —
 * hermano de validezDocumentoTimbrado bajo el mismo EsetApiWS/ApiWS,
 * misma apiKey (ver ValidadorTimbrado). Confirmado en vivo el
 * 2026-09-21: devuelve razón social, estado, categoría, etc. del RUC
 * consultado.
 */
class ConsultaRuc
{
    private CURLRequest $http;
    private string $apiKey;

    public function __construct(?CURLRequest $http = null, ?string $apiKey = null)
    {
        $this->http   = $http ?? service('curlrequest');
        $this->apiKey = $apiKey ?? config(Integraciones::class)->setApiKey;
    }

    /** @return string|null razón social si el RUC existe en la SET; null si no existe o si falló la consulta */
    public function razonSocial(string $identificadorCompleto): ?string
    {
        if (! str_contains($identificadorCompleto, '-')) {
            return null;
        }

        [$ruc, $dv] = explode('-', $identificadorCompleto, 2);

        try {
            $response = $this->http->request('GET', 'https://servicios.set.gov.py/EsetApiWS/ApiWS/consultaRuc', [
                'query'   => ['apiKey' => $this->apiKey, 'ruc' => $ruc, 'dv' => $dv],
                'timeout' => 15,
            ]);
        } catch (Throwable $e) {
            log_message('warning', 'ConsultaRuc: ' . $e->getMessage());

            return null;
        }

        $data = json_decode((string) $response->getBody(), true);

        if (! is_array($data) || ($data['codigo'] ?? null) !== 'VALIDO') {
            return null;
        }

        $razonSocial = trim((string) ($data['contribuyente']['razonSocial'] ?? ''));

        return $razonSocial !== '' ? $razonSocial : null;
    }
}
