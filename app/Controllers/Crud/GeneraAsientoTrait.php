<?php

namespace App\Controllers\Crud;

use App\Libraries\Contabilidad\AsientoGenerador;
use App\Models\Comprobante;

/**
 * Intentar generar el asiento contable de un comprobante recién
 * guardado y armar el mensaje flash correspondiente, con o sin éxito
 * (M17 falla soft — ver AsientoGenerador). Lo usan ComprobantesController
 * (CRUD genérico) y CargaComprobantesController (pantalla con foto/OCR) —
 * ambos terminan en el mismo Comprobante::insert()/update(), así que
 * comparten este paso final en vez de duplicarlo.
 */
trait GeneraAsientoTrait
{
    private function generarAsientoYMensaje(int $comprobanteId, string $prefijo = 'Comprobante guardado'): string
    {
        $comprobante = model(Comprobante::class)->find($comprobanteId);
        $resultado   = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        return $resultado['ok']
            ? $prefijo . '. Asiento contable generado.'
            : $prefijo . '. Sin asiento contable: ' . $resultado['motivo'];
    }
}
